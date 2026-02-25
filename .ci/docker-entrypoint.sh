#!/bin/bash
set -eo pipefail

YC_BIN="/usr/local/yandex-cloud/bin/yc"
SECRET_ID="e6q25fnj96udk6gbucmr"

RAW_PAYLOAD=$(${YC_BIN} lockbox payload get --id "$SECRET_ID" 2>&1)

if echo "$RAW_PAYLOAD" | grep -q "error"; then
    echo "Ошибка: YC CLI вернул ошибку!" >&2
    echo "$RAW_PAYLOAD"
    exit 1
fi

PAYLOAD=$(echo "$RAW_PAYLOAD" | awk '
    BEGIN { FS=": " }
    /key:/ {
        key = $2
        sub(/^[ \t]+/, "", key)
    }
    /text_value:/ {
        value = substr($0, index($0, $2))
        sub(/^[ \t]+/, "", value)
        gsub(/^"|"$/, "", value)
        print key "=" value
        key = ""
    }
')

echo "$PAYLOAD" > .env

# Устанавливаем правильные права на папки
chown -R www-data:www-data /var/www/html/var
chmod -R 755 /var/www/html/var
chmod -R 777 /tmp

# Если переменная RUN_MIGRATIONS установлена в true, запускаем миграции
if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "Запускаем миграции Doctrine..."
    php bin/console doctrine:migrations:migrate --no-interaction
fi

# Запуск Symfony сервера в фоне
# symfony server:start --no-tls --port=8002 --allow-http --allow-all-ip &

# Запуск supervisord как главного процесса
# exec supervisord -c /etc/supervisor/supervisord.conf
# exec "$@"
exec supervisord -n -c /etc/supervisor/supervisord.conf
