#!/bin/bash

# Логирование
echo "[$(date)] Received request: $REQUEST_METHOD $REQUEST_URI" >> /var/log/nginx/api_gateway.log

# Получаем тело запроса
REQUEST_BODY=$(cat -)

# Генерируем уникальный ID для запроса
REQUEST_ID=$(uuidgen)

# Сохраняем запрос во временный файл
echo "$REQUEST_BODY" > "/tmp/requests/$REQUEST_ID.json"

# Подключаемся к базе данных и добавляем запрос в очередь
PGPASSWORD=$DB_PASSWORD psql -h $DB_HOST -U $DB_USER -d $DB_NAME -c "INSERT INTO message_queue (id, payload, created_at, status) VALUES ('$REQUEST_ID', '$REQUEST_BODY', NOW(), 'pending');"

# Возвращаем ответ клиенту
echo "Content-Type: application/json"
echo ""
echo "{\"status\":\"accepted\",\"request_id\":\"$REQUEST_ID\"}" 