<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Конвертер PDF-статьи в RINC-XML (схема eLibrary / journal.xsd).
 *
 * Генерация ведётся по той же структуре, что и настоящая RINC-выгрузка журнала
 * (см. issue_15_rinc.xml и pdf_to_xml/journal.xsd):
 * journal → titleid, issn, eissn, journalInfo, issue → volume, number, pages,
 * dateUni, articles → article → pages, artType, langPubl, authors, artTitles,
 * abstracts, text, codes, keywords, references, dates.
 *
 * Извлечение текста из PDF выполнено на чистом PHP (без внешних библиотек):
 * распаковываются потоки FlateDecode и выбираются строки операторов Tj / TJ.
 * Это даёт базовую распознавку для редактора, который затем может исправить
 * авторов и ссылки мышкой перед скачиванием готового XML.
 *
 * Для полной автоматизации (GROBID + NLP + CrossRef/РИНЦ) см.
 * pdf_to_xml/convert_grobid.py — требует запущенного GROBID-сервера.
 */
class PdfToRincConverter
{
    /** Идентификатор журнала в elibrary (РИНЦ). */
    public const TITLE_ID = '91713817';

    /**
     * Извлекает текст из PDF-файла (best-effort).
     *
     * @throws InvalidArgumentException
     */
    public static function extractText(string $pdfPath): string
    {
        if (!file_exists($pdfPath)) {
            throw new InvalidArgumentException("PDF файл не найден: {$pdfPath}");
        }

        $content = file_get_contents($pdfPath);
        if ($content === false) {
            throw new InvalidArgumentException('Не удалось прочитать PDF файл');
        }

        $text = '';
        // Находим все объекты stream ... endstream
        if (preg_match_all('/stream\r?\n(.*?)endstream/s', $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $raw = $match[1];
                // Обрезаем начальный/конечный перенос строки после ключевого слова stream
                $raw = preg_replace('/^\r?\n/', '', $raw);
                $raw = preg_replace('/\r?\n\s*$/', '', $raw);

                $decompressed = @gzuncompress($raw);
                if ($decompressed === false) {
                    $decompressed = $raw; // уже не сжат или другой фильтр
                }

                $text .= self::extractTextFromStream($decompressed) . "\n";
            }
        }

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Выбирает текстовые фрагменты из содержимого одного потока PDF.
     */
    private static function extractTextFromStream(string $s): string
    {
        $out = '';

        // Одиночные операторы показа текста: (строка) Tj
        preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)\s*Tj/', $s, $m, PREG_SET_ORDER);
        foreach ($m as $t) {
            $out .= self::unescapePdfString($t[1]) . ' ';
        }

        // Массивы строк: [ (s1) (s2) ... ] TJ
        preg_match_all('/\[\s*((?:\((?:[^()\\\\]|\\\\.)*\)\s*)+)\]\s*TJ/s', $s, $m2, PREG_SET_ORDER);
        foreach ($m2 as $t) {
            preg_match_all('/\((?:[^()\\\\]|\\\\.)*\)/', $t[1], $strings);
            foreach ($strings[0] ?? [] as $str) {
                $out .= self::unescapePdfString(substr($str, 1, -1)) . ' ';
            }
        }

        return $out;
    }

    private static function unescapePdfString(string $s): string
    {
        $s = str_replace(['\n', '\r', '\t', '\b', '\f'], ["\n", "\r", "\t", "\b", "\f"], $s);
        $s = str_replace(['\\)', '\\(', '\\\\'], [')', '(', '\\'], $s);
        // восьмеричные экранирования \ddd
        $s = preg_replace_callback('/\\([0-7]{1,3})/', fn (array $m): string => chr(octdec($m[1])), $s);

        return $s;
    }
    /**
     * Собирает RINC-XML по упрощённой схеме eLibrary.
     *
     * @throws InvalidArgumentException
     */
    public static function buildXml(array $data): string
    {
        $journal = $data['journal'] ?? [];
        $articles = $data['articles'] ?? [];

        if (!is_array($articles)) {
            throw new InvalidArgumentException('Список статей должен быть массивом');
        }

        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->setIndent(true);
        $xml->setIndentString('  ');

        // Корневой элемент journal
        $xml->startElement('journal');

        // titleid — идентификатор журнала в elibrary (обязательный)
        $xml->writeElement('titleid', (string) ($journal['titleid'] ?? self::TITLE_ID));

        // issn / eissn (опциональные)
        if (!empty($journal['issn'])) {
            $xml->writeElement('issn', $journal['issn']);
        }
        if (!empty($journal['eissn'])) {
            $xml->writeElement('eissn', $journal['eissn']);
        }

        // journalInfo (обязательный) — сведения о журнале
        $xml->startElement('journalInfo');
        if (!empty($journal['lang'])) {
            $xml->writeAttribute('lang', $journal['lang']);
        }
        $xml->writeElement('title', $journal['title'] ?? 'Журнал');
        $xml->endElement(); // journalInfo

        // issue (обязательный) — данные о выпуске
        $xml->startElement('issue');
        if (!empty($journal['volume'])) {
            $xml->writeElement('volume', (string) $journal['volume']);
        }
        if (!empty($journal['number'])) {
            $xml->writeElement('number', (string) $journal['number']);
        }
        if (!empty($journal['alt_number'])) {
            $xml->writeElement('altNumber', (string) $journal['alt_number']);
        }
        if (!empty($journal['part'])) {
            $xml->writeElement('part', (string) $journal['part']);
        }
        if (!empty($journal['issue_pages'])) {
            $xml->writeElement('pages', $journal['issue_pages']);
        }
        if (!empty($journal['year'])) {
            $xml->writeElement('dateUni', (string) $journal['year']);
        }
        if (!empty($journal['iss_title_ru'])) {
            $xml->startElement('issTitle');
            $xml->writeAttribute('lang', 'RUS');
            $xml->text($journal['iss_title_ru']);
            $xml->endElement(); // issTitle
        }

        // codes (опциональный) — коды выпуска
        if (!empty($journal['issue_doi']) || !empty($journal['edn'])) {
            $xml->startElement('codes');
            if (!empty($journal['issue_doi'])) {
                $xml->writeElement('doi', $journal['issue_doi']);
            }
            if (!empty($journal['edn'])) {
                $xml->writeElement('edn', $journal['edn']);
            }
            $xml->endElement(); // codes
        }

        // articles (обязательный) — список статей
        $xml->startElement('articles');

        foreach ($articles as $index => $article) {
            self::writeArticle($xml, $article, $index + 1);
        }

        $xml->endElement(); // articles
        $xml->endElement(); // issue
        $xml->endElement(); // journal

        return $xml->outputMemory();
    }

    private static function writeArticle(\XMLWriter $xml, array $article, int $num): void
    {
        $xml->startElement('article');

        // pages (обязательный) — диапазон страниц статьи
        if (!empty($article['pages'])) {
            $xml->writeElement('pages', $article['pages']);
        }

        // artType (тип статьи)
        if (!empty($article['art_type'])) {
            $xml->writeElement('artType', $article['art_type']);
        }

        // langPubl (язык публикации)
        if (!empty($article['lang_publ'])) {
            $xml->writeElement('langPubl', $article['lang_publ']);
        }

        // authors (авторы)
        $authors = $article['authors'] ?? [];
        if (!empty($authors)) {
            $xml->startElement('authors');
            foreach ($authors as $author) {
                self::writeAuthor($xml, $author);
            }
            $xml->endElement(); // authors
        }

        // artTitles (названия статьи по языкам)
        $xml->startElement('artTitles');
        foreach (['ru' => 'RUS', 'en' => 'ENG', 'cv' => 'CHV'] as $locale => $lang) {
            $field = "title_{$locale}";
            if (!empty($article[$field])) {
                $xml->startElement('artTitle');
                $xml->writeAttribute('lang', $lang);
                $xml->text($article[$field]);
                $xml->endElement(); // artTitle
            }
        }
        $xml->endElement(); // artTitles

        // abstracts (аннотации по языкам)
        $xml->startElement('abstracts');
        foreach (['ru' => 'RUS', 'en' => 'ENG', 'cv' => 'CHV'] as $locale => $lang) {
            $field = "abstract_{$locale}";
            if (!empty($article[$field])) {
                $xml->startElement('abstract');
                $xml->writeAttribute('lang', $lang);
                $xml->text($article[$field]);
                $xml->endElement(); // abstract
            }
        }
        $xml->endElement(); // abstracts

        // text (полный текст статьи)
        if (!empty($article['full_text_ru'])) {
            $xml->startElement('text');
            $xml->writeAttribute('lang', 'RUS');
            $xml->text($article['full_text_ru']);
            $xml->endElement(); // text
        }

        // codes (УДК, ББК и пр.)
        if (!empty($article['udk']) || !empty($article['bbk'])) {
            $xml->startElement('codes');
            if (is_array($article['udk'] ?? [])) {
                foreach ($article['udk'] as $code) {
                    if (trim($code) !== '') {
                        $xml->writeElement('udk', trim($code));
                    }
                }
            }
            if (is_array($article['bbk'] ?? [])) {
                foreach ($article['bbk'] as $code) {
                    if (trim($code) !== '') {
                        $xml->writeElement('bbk', trim($code));
                    }
                }
            }
            $xml->endElement(); // codes
        }

        // keywords (ключевые слова по языкам)
        $xml->startElement('keywords');
        foreach (['ru' => 'RUS', 'en' => 'ENG', 'cv' => 'CHV'] as $locale => $lang) {
            $field = "keywords_{$locale}";
            $words = $article[$field] ?? [];
            if (is_string($words)) {
                $words = array_filter(array_map('trim', explode(',', $words)));
            }
            if (!empty($words)) {
                $xml->startElement('kwdGroup');
                $xml->writeAttribute('lang', $lang);
                foreach ($words as $word) {
                    $xml->startElement('keyword');
                    $xml->text($word);
                    $xml->endElement(); // keyword
                }
                $xml->endElement(); // kwdGroup
            }
        }
        $xml->endElement(); // keywords

        // references (список литературы)
        $refs = $article['references_ru'] ?? [];
        if (!empty($refs)) {
            $xml->startElement('references');
            foreach ($refs as $refText) {
                if (trim($refText) === '') {
                    continue;
                }
                $xml->startElement('reference');
                $xml->startElement('refInfo');
                $xml->writeAttribute('lang', 'RUS');
                $xml->startElement('text');
                $xml->text(trim($refText));
                $xml->endElement(); // text
                $xml->endElement(); // refInfo
                $xml->endElement(); // reference
            }
            $xml->endElement(); // references
        }

        // dates (даты статьи)
        if (!empty($article['date_received']) || !empty($article['date_accepted'])
            || !empty($article['date_publication'])) {
            $xml->startElement('dates');
            if (!empty($article['date_received'])) {
                $xml->writeElement('dateReceived', $article['date_received']);
            }
            if (!empty($article['date_accepted'])) {
                $xml->writeElement('dateAccepted', $article['date_accepted']);
            }
            if (!empty($article['date_publication'])) {
                $xml->writeElement('datePublication', $article['date_publication']);
            }
            $xml->endElement(); // dates
        }

        $xml->endElement(); // article
    }
    private static function writeAuthor(\XMLWriter $xml, array $author): void
    {
        $xml->startElement('author');
        $xml->writeAttribute('num', (string) ($author['num'] ?? 1));

        if (!empty($author['author_id'])) {
            $xml->writeAttribute('id', $author['author_id']);
        }

        if (!empty($author['role'])) {
            $xml->writeElement('role', $author['role']);
        }
        if (!empty($author['is_correspondent'])) {
            $xml->writeElement('correspondent', '1');
        }

        // authorCodes (идентификационные коды)
        if (!empty($author['researcherid']) || !empty($author['spin'])
            || !empty($author['scopusid']) || !empty($author['orcid'])) {
            $xml->startElement('authorCodes');
            if (!empty($author['researcherid'])) {
                $xml->writeElement('researcherid', $author['researcherid']);
            }
            if (!empty($author['spin'])) {
                $xml->writeElement('spin', $author['spin']);
            }
            if (!empty($author['scopusid'])) {
                $xml->writeElement('scopusid', $author['scopusid']);
            }
            if (!empty($author['orcid'])) {
                $xml->writeElement('orcid', $author['orcid']);
            }
            $xml->endElement(); // authorCodes
        }

        // individInfo (1-3 раза) — индивидуальные сведения об авторе
        $locales = [['key' => 'ru', 'lang' => 'RUS'], ['key' => 'en', 'lang' => 'ENG'], ['key' => 'cv', 'lang' => 'CHV']];
        foreach ($locales as $loc) {
            $key = $loc['key'];
            $individ = $author['individ'][$key] ?? [];
            $surname = $individ['surname'] ?? '';
            $name = $individ['name'] ?? '';
            $patronymic = $individ['patronymic'] ?? '';

            if (!$surname && !$name && !$patronymic) {
                continue;
            }

            $xml->startElement('individInfo');
            $xml->writeAttribute('lang', $loc['lang']);

            if ($surname) {
                $xml->writeElement('surname', $surname);
            }
            if (!empty($individ['initials'])) {
                $xml->writeElement('initials', $individ['initials']);
            }
            if (!empty($individ['address'])) {
                $xml->writeElement('address', $individ['address']);
            }
            if (!empty($individ['town'])) {
                $xml->writeElement('town', $individ['town']);
            }
            if (!empty($individ['country'])) {
                $xml->writeElement('country', $individ['country']);
            }
            if (!empty($individ['otherInfo'])) {
                $xml->writeElement('otherInfo', $individ['otherInfo']);
            }
            if (!empty($individ['orgName'])) {
                $xml->writeElement('orgName', $individ['orgName']);
            }
            if (!empty($individ['email'])) {
                $xml->writeElement('email', $individ['email']);
            }

            $xml->endElement(); // individInfo
        }

        $xml->endElement(); // author
    }
}

