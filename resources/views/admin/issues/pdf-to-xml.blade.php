@extends('layouts.base')
@section('page.title', 'PDF &rarr; XML (РИНЦ)')
@section('content')
<div class="container mt-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <h2 class="mb-0">{{ $stage === 'upload' ? 'Конвертация PDF в RINC-XML' : 'Проверка перед скачиванием XML' }}</h2>
        <a href="{{ route('admin.issues.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Назад</a>
    </div>
    @if ($errors->any())<div class="alert alert-danger mb-3">{{ $errors->first() }}</div>@endif
    @if ($stage === 'upload')
    <div class="card"><div class="card-body">
        <div class="alert alert-info mb-3"><i class="bi bi-info-circle"></i> Загрузите PDF-статью. Из текста извлечётся заготовка метаданных. Далее исправьте авторов и список литературы, затем скачайте готовый XML для eLibrary (РИНЦ).</div>
        <form action="{{ route('admin.issues.pdf-to-xml.extract') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-9"><label class="form-label">PDF-файл статьи <span class="text-danger">*</span></label><input type="file" name="pdf" class="form-control" accept=".pdf" required><small class="text-muted">Текстовый слой PDF (best-effort без GROBID).</small></div>
                <div class="col-md-3 d-flex align-items-end"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-file-earmark-text"></i> Извлечь</button></div>
            </div>
        </form>
    </div></div>
    @else
    @php
        $j = old('journal') ?? ($data['journal'] ?? []);
        $a = ((old('articles') ?? ($data['articles'] ?? [[]]))[0] ?? []);
        $auth = old('articles.0.authors') ?? ($a['authors'] ?? [[]]);
        $refs = is_array(old('articles.0.references_ru')) ? old('articles.0.references_ru') : ($a['references_ru'] ?? []);
    @endphp
    <form action="{{ route('admin.issues.pdf-to-xml.convert') }}" method="POST">
        @csrf
        <div class="card mb-3"><div class="card-body">
            <h6 class="text-primary mb-2">Журнал / выпуск</h6>
            <div class="row g-2">
                <div class="col-md-3"><label class="form-label small">titleid (ID в elibrary)</label><input name="journal[titleid]" class="form-control" value="{{ old('journal.titleid') ?? ($j['titleid'] ?? \App\Services\PdfToRincConverter::TITLE_ID) }}" required></div>
                <div class="col-md-3"><label class="form-label small">Название журнала</label><input name="journal[title]" class="form-control" value="{{ old('journal.title') ?? ($j['title'] ?? 'Современная гуманитаристика') }}" required></div>
                <div class="col-md-2"><label class="form-label small">Том</label><input name="journal[volume]" class="form-control" value="{{ old('journal.volume') ?? ($j['volume'] ?? '') }}"></div>
                <div class="col-md-2"><label class="form-label small">Номер</label><input name="journal[number]" class="form-control" value="{{ old('journal.number') ?? ($j['number'] ?? '') }}"></div>
                <div class="col-md-2"><label class="form-label small">Год <span class="text-danger">*</span></label><input type="number" name="journal[year]" class="form-control" value="{{ old('journal.year') ?? ($j['year'] ?? date('Y')) }}" required></div>
                <div class="col-md-4"><label class="form-label small">Тема выпуска</label><input name="journal[iss_title_ru]" class="form-control" value="{{ old('journal.iss_title_ru') ?? ($j['iss_title_ru'] ?? '') }}"></div>
                <div class="col-md-4"><label class="form-label small">ЭДН выпуска</label><input name="journal[edn]" class="form-control" value="{{ old('journal.edn') ?? ($j['edn'] ?? '') }}"></div>
            </div>
            <hr class="my-3">
            <h6 class="text-primary mb-2">Статья</h6>
            <div class="row g-2">
                <div class="col-md-3"><label class="form-label small">Страницы <span class="text-danger">*</span></label><input name="articles[0][pages]" class="form-control" value="{{ old('articles.0.pages') ?? ($a['pages'] ?? '') }}" required></div>
                <div class="col-md-3"><label class="form-label small">artType</label><input name="articles[0][art_type]" class="form-control" value="{{ old('articles.0.art_type') ?? ($a['art_type'] ?? 'RAR') }}"></div>
                <div class="col-md-3"><label class="form-label small">langPubl</label><input name="articles[0][lang_publ]" class="form-control" value="{{ old('articles.0.lang_publ') ?? ($a['lang_publ'] ?? 'RUS') }}"></div>
                <div class="col-md-4"><label class="form-label small">Название RU <span class="text-danger">*</span></label><input name="articles[0][title_ru]" class="form-control" value="{{ old('articles.0.title_ru') ?? ($a['title_ru'] ?? '') }}" required></div>
                <div class="col-md-3"><label class="form-label small">Название EN</label><input name="articles[0][title_en]" class="form-control" value="{{ old('articles.0.title_en') ?? ($a['title_en'] ?? '') }}"></div>
                <div class="col-md-3"><label class="form-label small">Аннотация RU</label><textarea name="articles[0][abstract_ru]" class="form-control" rows="2">{{ old('articles.0.abstract_ru') ?? ($a['abstract_ru'] ?? '') }}</textarea></div>
                <div class="col-md-3"><label class="form-label small">Ключевые слова RU (через запятую)</label><input name="articles[0][keywords_ru]" class="form-control" value="{{ old('articles.0.keywords_ru') ?? ($a['keywords_ru'] ?? '') }}"></div>
                <div class="col-md-3"><label class="form-label small">УДК</label><input name="articles[0][udk][]" class="form-control" value="{{ old('articles.0.udk.0') ?? '' }}"></div>
                <div class="col-md-3"><label class="form-label small">ББК</label><input name="articles[0][bbk][]" class="form-control" value="{{ old('articles.0.bbk.0') ?? '' }}"></div>
            </div>
        </div></div>

        <div class="card"><div class="card-body">
            <h6 class="text-primary mb-2">Авторы</h6>
            <div id="authors">
                @foreach ($auth as $k => $au)
                <div class="row g-2 mb-2 author-row" data-num="{{ $k + 1 }}">
                    <input type="hidden" name="articles[0][authors][{{ $k }}][num]" value="{{ old('articles.0.authors.' . $k . '.num') ?? ($au['num'] ?? ($k + 1)) }}">
                    <div class="col-md-2"><input name="articles[0][authors][{{ $k }}][individ][ru][surname]" class="form-control" placeholder="Фамилия" value="{{ old('articles.0.authors.' . $k . '.individ.ru.surname') ?? ($au['individ']['ru']['surname'] ?? '') }}"></div>
                    <div class="col-md-2"><input name="articles[0][authors][{{ $k }}][individ][ru][name]" class="form-control" placeholder="Имя" value="{{ old('articles.0.authors.' . $k . '.individ.ru.name') ?? ($au['individ']['ru']['name'] ?? '') }}"></div>
                    <div class="col-md-2"><input name="articles[0][authors][{{ $k }}][individ][ru][patronymic]" class="form-control" placeholder="Отчество" value="{{ old('articles.0.authors.' . $k . '.individ.ru.patronymic') ?? ($au['individ']['ru']['patronymic'] ?? '') }}"></div>
                    <div class="col-md-2"><input name="articles[0][authors][{{ $k }}][individ][ru][orgName]" class="form-control" placeholder="Организация" value="{{ old('articles.0.authors.' . $k . '.individ.ru.orgName') ?? ($au['individ']['ru']['orgName'] ?? '') }}"></div>
                    <div class="col-md-2"><input name="articles[0][authors][{{ $k }}][individ][ru][email]" class="form-control" placeholder="E-mail" value="{{ old('articles.0.authors.' . $k . '.individ.ru.email') ?? ($au['individ']['ru']['email'] ?? '') }}"></div>
                    <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-outline-danger btn-sm w-100 rem">×</button></div>
                </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm mb-2" id="addAuthor"><i class="bi bi-plus"></i> Добавить автора</button>
        </div></div>

        <div class="card mb-3"><div class="card-body">
            <h6 class="text-primary mb-2">Список литературы (каждая ссылка с новой строки)</h6>
            <textarea name="articles[0][references_ru][]" class="form-control" rows="4">{{ implode("\n", array_filter(array_map('trim', $refs))) }}</textarea>
            <small class="text-muted">Каждая строка станет отдельным элементу &lt;reference&gt; в XML.</small>
        </div></div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success"><i class="bi bi-download"></i> Скачать готовый XML для eLibrary</button>
            <a href="{{ route('admin.issues.pdf-to-xml') }}" class="btn btn-outline-secondary">Начать заново</a>
        </div>
    </form>
    @endif
</div>
<script>
document.getElementById('addAuthor')?.addEventListener('click', function () {
    var wrap = document.getElementById('authors');
    var n = wrap.querySelectorAll('.author-row').length;
    var row = document.createElement('div');
    row.className = 'row g-2 mb-2 author-row';
    row.dataset.num = n + 1;
    row.innerHTML = '\
<input type="hidden" name="articles[0][authors][' + n + '][num]" value="' + (n + 1) + '">\
<div class="col-md-2"><input name="articles[0][authors][' + n + '][individ][ru][surname]" class="form-control" placeholder="Фамилия"></div>\
<div class="col-md-2"><input name="articles[0][authors][' + n + '][individ][ru][name]" class="form-control" placeholder="Имя"></div>\
<div class="col-md-2"><input name="articles[0][authors][' + n + '][individ][ru][patronymic]" class="form-control" placeholder="Отчество"></div>\
<div class="col-md-2"><input name="articles[0][authors][' + n + '][individ][ru][orgName]" class="form-control" placeholder="Организация"></div>\
<div class="col-md-2"><input name="articles[0][authors][' + n + '][individ][ru][email]" class="form-control" placeholder="E-mail"></div>\
<div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-outline-danger btn-sm w-100 rem">&#215;</button></div>';
    wrap.appendChild(row);
});
document.getElementById('authors')?.addEventListener('click', function (e) {
    if (e.target.classList.contains('rem')) { e.target.closest('.author-row').remove(); }
});
</script>
@endsection
