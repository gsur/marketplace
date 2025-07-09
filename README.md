# Marketplace Integration Service

This project integrates an internal ERP system with external marketplaces. It receives orders, updates stocks and prices, and generates an XML feed for Megamarket.

## 🛠️ Технологический стек
- PHP 8 / Laravel 8
- RabbitMQ (php-amqplib)
- MySQL
- GuzzleHTTP

## 🧠 Бизнес-логика
### Основные сущности
- **Product** – минимальная модель для отслеживания статуса обнуления остатков.
- **Order** – данные заказа передаются в очередь без сохранения в БД.

### Ключевые процессы
1. **Обработка заказов** – эндпоинты принимают новые и отменённые заказы и кладут сообщение в RabbitMQ.
2. **Синхронизация товаров** – каждые 10 минут из ERP подтягиваются товары и обновляются запасы/цены на маркетплейсах (Ozon и Megamarket).
3. **Генерация XML** – по запросу выдаётся сформированный XML‑файл для Megamarket.

## 🏗️ Архитектура
- `app/Services` – сервисы для работы с ERP и маркетплейсами.
- `MarketplaceUploader` – точка входа для отправки данных на все драйверы.
- `OzonDriver` и `MegamarketDriver` – реализация обновления каждого маркетплейса.
- `AMPQueue` – отправка сообщений о заказах в RabbitMQ.

## 🔌 API Reference
### POST /order/new
Передаёт новый заказ в очередь.
```json
{
  "id": "123",
  "items": [...]
}
```
**Ответ**
```json
{
  "data": [],
  "meta": [],
  "success": 1
}
```

### POST /order/cancel
Аналогично `/order/new`, но помечает заказ как отменённый.

### GET /megamarket.xml
Возвращает сгенерированный прайс‑лист в формате XML.

## ⏰ Фоновые задачи
### Обновление остатков
- **Файл**: `app/Console/Commands/SetStocks.php`
- **Расписание**: каждые 10 минут (см. `app/Console/Kernel.php`)
- **Что делает**: загружает товары из ERP и отправляет данные на все драйверы маркетплейсов (`MarketplaceUploader`).

## 🚀 Локальный запуск
### Необходимые утилиты
- PHP 8 с расширением `dom`
- Composer
- MySQL и RabbitMQ

### Установка
```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
```

### Запуск приложения
```bash
php artisan serve
```

## 🧪 Тестирование
```bash
vendor/bin/phpunit
```

## 📂 Структура проекта
- `app/Http` – контроллеры и middleware.
- `app/Console` – консольные команды и расписание.
- `app/Services` – логика интеграций с ERP и маркетплейсами.
- `database` – миграции и сидеры.
- `routes` – определения HTTP/CLI маршрутов.
