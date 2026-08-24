# AtlasPOS WhatsApp Gateway

Отдельный Laravel-сервис между AtlasPOS и официальным Meta WhatsApp Cloud API. Не использует WhatsApp Web, QR, браузерную автоматизацию или неофициальный протокол.

## Возможности

- несколько клиентов и официальных WhatsApp-номеров;
- API keys в формате `atlas_*`, в БД хранится только SHA-256 hash;
- text, template, image, document, audio и video;
- асинхронная отправка, retry/backoff и failed jobs;
- `Idempotency-Key`, rate limiting и история статусов;
- проверка подписи Meta `X-Hub-Signature-256`;
- HMAC SHA-256 события для AtlasPOS;
- зашифрованные Meta tokens, App Secret, verify token и webhook secret.

## Установка в OSPanel

```powershell
cd C:\OSPanel\home\AtlasPOS\atlas\services\whatsapp-gateway
copy .env.example .env
C:\OSPanel\modules\PHP-8.4\php.exe artisan key:generate
```

Создайте отдельную БД и настройте `.env`, либо оставьте SQLite для локальной разработки. Для MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=whatsapp_gateway
DB_USERNAME=root
DB_PASSWORD=
QUEUE_CONNECTION=database
```

Не помещайте реальные credentials в `.env.example`.

```powershell
C:\OSPanel\modules\PHP-8.4\php.exe artisan migrate
C:\OSPanel\modules\PHP-8.4\php.exe artisan serve --port=8100
C:\OSPanel\modules\PHP-8.4\php.exe artisan queue:work --tries=4 --timeout=30
```

## Создание клиента и API Key

```powershell
php artisan gateway:client:create "AtlasPOS #1" --webhook-url="https://atlas.example/api/webhooks/whatsapp/1" --webhook-secret="LONG_RANDOM_SECRET"
php artisan gateway:key:create 1 --name="AtlasPOS production"
```

Ключ показывается один раз. Отзыв:

```powershell
php artisan gateway:key:revoke 1
```

## Добавление WhatsApp-номера

```powershell
php artisan gateway:number:add 1 "Основной" 77770380019 PHONE_NUMBER_ID WABA_ID --business-id=BUSINESS_ID
```

Команда безопасно запросит постоянный Meta Access Token, App Secret и Verify Token интерактивно. Проверка:

```powershell
php artisan gateway:number:test 1
```

### Провайдер wa.atlas-ai.kz через QR

Этот режим использует неофициальную WhatsApp Web-сессию и несёт риск блокировки номера. Создайте инстанс и привяжите отдельный номер в консоли провайдера, затем выполните:

```powershell
php artisan gateway:number:add-atlas-api CLIENT_ID "QR номер" 77000000000 ID_INSTANCE
```

Команда скрыто запросит `apiTokenInstance` и webhook authorization token, проверит `getStateInstance` и покажет webhook URL. Этот URL и тот же token укажите в настройках инстанса; включите входящие сообщения, API-сообщения и статусы отправки.

```env
WHATSAPP_ATLAS_API_URL=https://wa.atlas-ai.kz
```

## Meta webhook

В Meta укажите публичный HTTPS URL Gateway:

```text
https://gateway.example/webhooks/whatsapp
```

Подпишите приложение на поле `messages`. GET обрабатывает verification challenge, POST проверяет `X-Hub-Signature-256`, сохраняет входящие сообщения и статусы идемпотентно.

## REST API

Полная схема: `openapi.yaml`.

```bash
curl -X POST https://gateway.example/api/v1/messages \
  -H "Authorization: Bearer atlas_xxx" \
  -H "Idempotency-Key: order-123-ready" \
  -H "Content-Type: application/json" \
  -d '{"phone":"77770380019","type":"text","text":{"body":"Ваш заказ готов"}}'
```

Template:

```bash
curl -X POST https://gateway.example/api/v1/messages/template \
  -H "Authorization: Bearer atlas_xxx" \
  -H "Idempotency-Key: order-123-template" \
  -H "Content-Type: application/json" \
  -d '{"phone":"77770380019","template":"order_ready","language":"ru","parameters":["12345"]}'
```

История и сообщение:

```text
GET /api/v1/messages?phone=&status=&type=&from=&to=
GET /api/v1/messages/{client_message_id_or_provider_message_id}
```

Ошибки возвращаются стандартным JSON Laravel: `401` неверный ключ, `404` ресурс/активный номер не найден, `422` validation, `429` rate limit, `5xx` временная ошибка.

## События для AtlasPOS

Gateway отправляет `message.received`, `message.accepted`, `message.sent`, `message.delivered`, `message.read`, `message.failed`. Заголовки:

```text
X-Atlas-Event-Id: UUID
X-Atlas-Timestamp: UNIX timestamp
X-Atlas-Signature-256: sha256=HMAC(timestamp + "." + raw_body)
```

AtlasPOS отклоняет подпись с неверным secret, события старше пяти минут и повторный Event ID.

## Подключение AtlasPOS

В AtlasPOS `.env`:

```env
WHATSAPP_GATEWAY_URL=http://127.0.0.1:8100
```

В настройках каждой организации сохраните созданный `atlas_*` API key и тот же webhook secret, который указан у клиента Gateway.

## Проверка

```powershell
php artisan migrate:fresh --env=testing
php artisan test
php artisan route:list
```

Для реального теста нужны выданные Meta значения: Phone Number ID, WABA ID, App Secret, постоянный Access Token, подтверждённый номер, одобренный template и публичный HTTPS URL.
