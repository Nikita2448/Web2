# NV HUB API

Базова адреса локального API: `http://127.0.0.1:8080`. Усі відповіді з тілом мають формат JSON і кодування UTF-8. Для обох ендпоінтів дозволені CORS-запити з будь-якого origin (`Access-Control-Allow-Origin: *`).

## Каталог відеокарт — `/api/gpus.php`

### `GET /api/gpus.php`

Повертає каталог, отриманий із таблиці `gpus`.

**Успіх — `200 OK`:** JSON-масив товарів. Поля товару: `id`, `name`, `brand`, `category`, `vram`, `architecture`, `cudaCores`, `price`, `badge`, `image`, `description`, `tdp`, `recommendedPsu`, `recommendedCpu`, `powerConnector`, `dimensions`.

```json
[
  {
    "id": 1,
    "name": "NVIDIA GeForce RTX 5090 Founders Edition",
    "brand": "NVIDIA",
    "category": "RTX 50",
    "vram": "32 GB GDDR7",
    "architecture": "Blackwell",
    "cudaCores": 21760,
    "price": 1999,
    "badge": "Flagship",
    "image": "/img/rtx5090.jpg",
    "description": "Опис відеокарти",
    "tdp": "575 Вт",
    "recommendedPsu": "1000 Вт",
    "recommendedCpu": "Ryzen 7 9800X3D",
    "powerConnector": "1× 16-pin",
    "dimensions": "304 мм"
  }
]
```

### Фільтр за серією

`GET /api/gpus.php?category=RTX%2050` або `GET /api/gpus.php?series=RTX%2050`. Обидва параметри фільтрують за точним значенням поля `category`; параметри використовуються як підготовлені SQL-параметри.

**Успіх — `200 OK`:** масив товарів відповідної категорії; якщо збігів немає, повертається порожній масив `[]`.

### Отримання одного товару

`GET /api/gpus.php?id=1`.

- `200 OK` — JSON-об’єкт товару з тією ж структурою, що й елемент каталогу.
- `404 Not Found` — товар із таким ID відсутній:

```json
{"error":"Товар не знайдено."}
```

- `400 Bad Request` — ID не є додатним цілим числом.

Якщо одночасно передані `id` та фільтр категорії, обробляється `id`.

### Інші методи

- `OPTIONS` — `204 No Content`; CORS-заголовки та `Access-Control-Allow-Methods: GET, OPTIONS`.
- Непідтримуваний метод — `405 Method Not Allowed` із JSON-помилкою та `Allow: GET, OPTIONS`.
- Помилка сервера/БД — `500 Internal Server Error` із JSON-помилкою.

## Створення замовлення — `/api/orders.php`

### `POST /api/orders.php`

Надсилайте `Content-Type: application/json`. Обов’язкові дані клієнта: `customer_name`, `customer_phone`, `customer_email`. Для сумісності також приймаються короткі назви `name`, `phone`, `email`. Масив `items` має містити щонайменше одну позицію з додатними цілими `gpu_id` та `quantity`.

```json
{
  "customer_name": "Олександр Коваленко",
  "customer_phone": "+380501234567",
  "customer_email": "name@example.com",
  "items": [
    {"gpu_id": 1, "quantity": 2}
  ]
}
```

Ціни від клієнта не використовуються. API читає актуальні ціни з таблиці `gpus`, фіксує ціну на момент замовлення в `order_items.price_at_order` і обчислює `total_price` на сервері.

**Успіх — `201 Created`:**

```json
{
  "order": {
    "id": 42,
    "customer_name": "Олександр Коваленко",
    "customer_phone": "+380501234567",
    "customer_email": "name@example.com",
    "total_price": "3998.00",
    "created_at": "2026-12-14 08:00:00",
    "items": [
      {"gpu_id": 1, "quantity": 2, "price_at_order": "1999.00"}
    ]
  }
}
```

### Помилки та інші методи

- `422 Unprocessable Content` — порожні/некоректні обов’язкові поля, порожній або некоректний список товарів, некоректний JSON чи ID товару, якого немає. Відповідь містить об’єкт `errors` з повідомленнями за полями:

```json
{
  "error": "Помилка валідації.",
  "errors": {
    "customer_name": "Ім’я клієнта обов’язкове.",
    "items": "Масив товарів порожній або некоректний."
  }
}
```

- `OPTIONS` — `204 No Content`; CORS-заголовки та `Access-Control-Allow-Methods: POST, OPTIONS`.
- Непідтримуваний метод (`GET`, `DELETE` тощо) — `405 Method Not Allowed` із JSON-помилкою та `Allow: POST, OPTIONS`.
- Помилка сервера/БД — `500 Internal Server Error` із JSON-помилкою.
