<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Repository/GpuRepository.php';

use Backend\src\Repository\GpuRepository;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET, OPTIONS');
    echo json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getDbConnection();
    $repository = new GpuRepository($pdo);

    if (array_key_exists('id', $_GET)) {
        $rawId = trim((string) $_GET['id']);
        if (!preg_match('/^[1-9]\d*$/', $rawId)) {
            http_response_code(400);
            echo json_encode(['error' => 'Некоректний ID товару.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $gpu = $repository->findById((int) $rawId);
        if ($gpu === null) {
            http_response_code(404);
            echo json_encode(['error' => 'Товар не знайдено.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode($gpu, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    $category = $_GET['category'] ?? $_GET['series'] ?? null;
    if ($category !== null) {
        $category = trim((string) $category);
        if ($category === '') {
            $category = null;
        }
    }

    $gpus = $repository->findAll($category);
    echo json_encode($gpus, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Не вдалося отримати каталог відеокарт із бази даних.',
    ], JSON_UNESCAPED_UNICODE);
}