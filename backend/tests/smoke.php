<?php

declare(strict_types=1);

$baseUrl = rtrim(getenv('SMOKE_API_BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$createdOrderId = null;
$testName = 'API smoke tests';

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function requestApi(string $method, string $path, ?array $payload = null): array
{
    global $baseUrl;

    $headers = [];
    $curl = curl_init($baseUrl . $path);
    if ($curl === false) {
        throw new RuntimeException('Не вдалося створити HTTP-запит.');
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers): int {
            $length = strlen($line);
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return $length;
        },
        CURLOPT_TIMEOUT => 15,
    ];

    if ($payload !== null) {
        $options[CURLOPT_HTTPHEADER] = ['Content-Type: application/json'];
        $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR);
    }

    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    if ($body === false) {
        $error = curl_error($curl);
        curl_close($curl);
        throw new RuntimeException("HTTP-запит {$method} {$path} завершився помилкою: {$error}");
    }

    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    return [
        'status' => $status,
        'headers' => $headers,
        'body' => $body,
        'json' => $body === '' ? null : json_decode($body, true),
    ];
}

function expectStatus(array $response, int $expected, string $test): void
{
    assertTrue(
        $response['status'] === $expected,
        "{$test}: очікувався HTTP {$expected}, отримано {$response['status']}. Тіло: {$response['body']}"
    );
}

function cleanupTestOrder(int $orderId): void
{
    require_once __DIR__ . '/../config/db.php';
    $stmt = getDbConnection()->prepare('DELETE FROM orders WHERE id = :id');
    $stmt->execute([':id' => $orderId]);
}

try {
    $response = requestApi('GET', '/api/gpus.php');
    expectStatus($response, 200, 'Список товарів');
    assertTrue(is_array($response['json']) && isset($response['json'][0]), 'Список товарів має бути непорожнім JSON-масивом.');
    $firstGpu = $response['json'][0];
    assertTrue(isset($firstGpu['id'], $firstGpu['category'], $firstGpu['price']), 'У товару мають бути id, category та price.');
    echo "PASS: список товарів\n";

    $category = (string) $firstGpu['category'];
    $response = requestApi('GET', '/api/gpus.php?series=' . rawurlencode($category));
    expectStatus($response, 200, 'Фільтр серії');
    assertTrue(
        is_array($response['json'])
            && count($response['json']) > 0
            && count(array_filter(
                $response['json'],
                static fn (array $gpu): bool => ($gpu['category'] ?? null) !== $category
            )) === 0,
        'Фільтр серії має повертати лише товари вибраної категорії.'
    );
    echo "PASS: фільтр категорії/серії\n";

    $response = requestApi('GET', '/api/gpus.php?category=' . rawurlencode($category));
    expectStatus($response, 200, 'Фільтр категорії');
    assertTrue(
        is_array($response['json'])
            && count($response['json']) > 0
            && count(array_filter(
                $response['json'],
                static fn (array $gpu): bool => ($gpu['category'] ?? null) !== $category
            )) === 0,
        'Фільтр категорії має повертати лише товари вибраної категорії.'
    );

    $injection = $category . "' OR '1'='1";
    $response = requestApi('GET', '/api/gpus.php?category=' . rawurlencode($injection));
    expectStatus($response, 200, 'Захист від SQL-ін’єкції');
    assertTrue($response['json'] === [], 'SQL-ін’єкційний рядок не повинен повертати записи.');
    echo "PASS: захист від SQL-ін’єкції\n";

    $response = requestApi('GET', '/api/gpus.php?id=2147483647');
    expectStatus($response, 404, 'Невідомий товар');
    echo "PASS: 404 для невідомого товару\n";

    $quantity = 2;
    $expectedTotal = (float) $firstGpu['price'] * $quantity;
    $email = 'smoke-' . bin2hex(random_bytes(8)) . '@example.invalid';
    $response = requestApi('POST', '/api/orders.php', [
        'customer_name' => 'Smoke Test',
        'customer_phone' => '+380501234567',
        'customer_email' => $email,
        'items' => [[
            'gpu_id' => (int) $firstGpu['id'],
            'quantity' => $quantity,
            'price' => 1,
        ]],
    ]);
    expectStatus($response, 201, 'Створення замовлення');
    $order = $response['json']['order'] ?? null;
    assertTrue(is_array($order) && isset($order['id'], $order['total_price']), 'Відповідь має містити створене замовлення та його суму.');
    $createdOrderId = (int) $order['id'];
    assertTrue(
        abs((float) $order['total_price'] - $expectedTotal) < 0.001,
        'Сума замовлення має обчислюватися за ціною з БД, а не за клієнтським price.'
    );
    echo "PASS: створення замовлення та серверний розрахунок суми\n";

    $response = requestApi('POST', '/api/orders.php', [
        'customer_name' => '',
        'customer_phone' => '',
        'customer_email' => '',
        'items' => [],
    ]);
    expectStatus($response, 422, 'Валідація порожнього замовлення');
    assertTrue(isset($response['json']['errors']), 'Відповідь 422 має містити опис помилок.');
    echo "PASS: 422 для порожніх полів замовлення\n";

    $response = requestApi('DELETE', '/api/orders.php');
    expectStatus($response, 405, 'Непідтримуваний метод');
    echo "PASS: 405 для DELETE\n";

    foreach (['/api/gpus.php', '/api/orders.php'] as $path) {
        $response = requestApi('OPTIONS', $path);
        expectStatus($response, 204, "CORS preflight {$path}");
        assertTrue(
            isset($response['headers']['access-control-allow-origin'])
                && isset($response['headers']['access-control-allow-methods']),
            "OPTIONS {$path} має повертати CORS-заголовки."
        );
    }
    echo "PASS: OPTIONS 204 із CORS-заголовками для обох ендпоінтів\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: {$e->getMessage()}\n");
    $exitCode = 1;
} finally {
    if ($createdOrderId !== null) {
        try {
            cleanupTestOrder($createdOrderId);
            echo "CLEANUP: тестове замовлення видалено\n";
        } catch (Throwable $e) {
            fwrite(STDERR, "CLEANUP ERROR: не вдалося видалити тестове замовлення: {$e->getMessage()}\n");
            $exitCode = 1;
        }
    }
}

if (isset($exitCode) && $exitCode !== 0) {
    exit($exitCode);
}

echo "{$testName}: усі перевірки пройшли.\n";
