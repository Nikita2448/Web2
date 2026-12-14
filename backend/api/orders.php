<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Repository/GpuRepository.php';
require_once __DIR__ . '/../src/Repository/OrderRepository.php';

use Backend\src\Repository\GpuRepository;
use Backend\src\Repository\OrderRepository;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST, OPTIONS');
    echo json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError(int $status, array $errors): void
{
    http_response_code($status);
    echo json_encode([
        'error' => 'Помилка валідації.',
        'errors' => $errors,
    ], JSON_UNESCAPED_UNICODE);
}

$rawBody = file_get_contents('php://input');

try {
    $input = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    jsonError(422, ['body' => ['Некоректний JSON.']]);
    exit;
}

if (!is_array($input)) {
    jsonError(422, ['body' => ['Очікується JSON-об’єкт.']]);
    exit;
}

$customerName = trim((string) ($input['customer_name'] ?? $input['name'] ?? ''));
$customerPhone = trim((string) ($input['customer_phone'] ?? $input['phone'] ?? ''));
$customerEmail = trim((string) ($input['customer_email'] ?? $input['email'] ?? ''));
$items = $input['items'] ?? null;

$errors = [];

if ($customerName === '') {
    $errors['customer_name'] = 'Ім’я клієнта обов’язкове.';
}
if ($customerPhone === '') {
    $errors['customer_phone'] = 'Телефон клієнта обов’язковий.';
}
if ($customerEmail === '') {
    $errors['customer_email'] = 'Email клієнта обов’язковий.';
} elseif (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
    $errors['customer_email'] = 'Email клієнта має некоректний формат.';
}

if (!is_array($items) || count($items) === 0) {
    $errors['items'] = 'Масив товарів порожній або некоректний.';
} else {
    $normalizedItems = [];

    foreach ($items as $index => $item) {
        $itemLabel = 'items[' . $index . ']';

        if (!is_array($item)) {
            $errors[$itemLabel] = 'Елемент товару має бути об’єктом.';
            continue;
        }

        $gpuId = filter_var($item['gpu_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);

        if ($gpuId === false || $gpuId <= 0) {
            $errors[$itemLabel . '.gpu_id'] = 'gpu_id має бути додатним цілим числом.';
        }
        if ($quantity === false || $quantity <= 0) {
            $errors[$itemLabel . '.quantity'] = 'quantity має бути додатним цілим числом.';
        }

        if ($gpuId !== false && $gpuId > 0 && $quantity !== false && $quantity > 0) {
            $normalizedItems[] = [
                'gpu_id' => $gpuId,
                'quantity' => $quantity,
            ];
        }
    }
}

if ($errors !== []) {
    jsonError(422, $errors);
    exit;
}

try {
    $pdo = getDbConnection();
    $gpuRepository = new GpuRepository($pdo);
    $repository = new OrderRepository($pdo, $gpuRepository);
    $order = $repository->create([
        'customer_name' => $customerName,
        'customer_phone' => $customerPhone,
        'customer_email' => $customerEmail,
    ], $normalizedItems);

    http_response_code(201);
    echo json_encode([
        'order' => $order,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (InvalidArgumentException $e) {
    jsonError(422, ['items' => [$e->getMessage()]]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Не вдалося створити замовлення.',
    ], JSON_UNESCAPED_UNICODE);
}
