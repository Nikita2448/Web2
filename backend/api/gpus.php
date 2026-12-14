<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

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
    echo json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getDbConnection();

    $sql = <<<SQL
    SELECT
        id,
        name,
        brand,
        category,
        vram,
        architecture,
        cuda_cores AS cudaCores,
        price,
        badge,
        image,
        description,
        tdp,
        recommended_psu AS recommendedPsu,
        recommended_cpu AS recommendedCpu,
        power_connector AS powerConnector,
        dimensions
    FROM gpus
    ORDER BY id ASC
    SQL;

    $stmt = $pdo->query($sql);
    $gpus = $stmt->fetchAll();

    echo json_encode($gpus, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Не вдалося отримати каталог відеокарт із бази даних.',
    ], JSON_UNESCAPED_UNICODE);
}