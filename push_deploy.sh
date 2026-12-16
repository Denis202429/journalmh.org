#!/usr/bin/env bash
#
# push_deploy.sh — коммит + push локальных изменений и деплой на хостинг ОДНОЙ командой,
# без SSH к 127.0.0.1 (поэтому не требует запущенного sshd в WSL/Windows).
#
# Когда использовать: если `envoy run full_deploy` падает на шаге push_to_github,
# потому что на 127.0.0.1 нет SSH-сервера. Здесь git-операции выполняются напрямую
# в текущей оболочке (git и доступ к GitHub из WSL уже настроены), а на хостинг
# уходит только задача `deploy` (она подключается к beget, а не к 127.0.0.1).
#
# Использование (из WSL, в каталоге проекта):
#   ./push_deploy.sh "сообщение коммита"
#
set -e

MSG="${1:?Укажите сообщение коммита: ./push_deploy.sh \"текст коммита\"}"

cd "$(dirname "$0")"

echo "=== 1/3 git add + commit ==="
git add .
if git commit -m "$MSG"; then
    :
else
    echo "--- нечего коммитить, продолжаю с уже имеющимися коммитами ---"
fi

echo "=== 2/3 git push origin main ==="
git push origin main

echo "=== 3/3 envoy run deploy ==="
envoy run deploy --message="$MSG"

echo "Готово."
