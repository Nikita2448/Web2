<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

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