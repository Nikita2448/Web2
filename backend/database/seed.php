<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$jsonPath = __DIR__ . '/../../public/data/gpus.json';

if (!file_exists($jsonPath)) {
    fwrite(STDERR, "Помилка: файл {$jsonPath} не знайдено.\n");
    exit(1);
}

$rawJson = file_get_contents($jsonPath);
$gpus = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);

$pdo = getDbConnection();
$pdo->exec('TRUNCATE TABLE gpus');

$sql = <<<SQL
INSERT INTO gpus (
    id,
    name,
    brand,
    category,
    vram,
    architecture,
    cuda_cores,
    price,
    badge,
    image,
    description,
    tdp,
    recommended_psu,
    recommended_cpu,
    power_connector,
    dimensions
) VALUES (
    :id,
    :name,
    :brand,
    :category,
    :vram,
    :architecture,
    :cuda_cores,
    :price,
    :badge,
    :image,
    :description,
    :tdp,
    :recommended_psu,
    :recommended_cpu,
    :power_connector,
    :dimensions
)
SQL;

$stmt = $pdo->prepare($sql);

foreach ($gpus as $gpu) {
    $stmt->execute([
        ':id' => (int) $gpu['id'],
        ':name' => $gpu['name'],
        ':brand' => $gpu['brand'],
        ':category' => $gpu['category'],
        ':vram' => $gpu['vram'],
        ':architecture' => $gpu['architecture'],
        ':cuda_cores' => (int) $gpu['cudaCores'],
        ':price' => (int) $gpu['price'],
        ':badge' => $gpu['badge'] ?? null,
        ':image' => $gpu['image'],
        ':description' => $gpu['description'],
        ':tdp' => $gpu['tdp'],
        ':recommended_psu' => $gpu['recommendedPsu'],
        ':recommended_cpu' => $gpu['recommendedCpu'],
        ':power_connector' => $gpu['powerConnector'],
        ':dimensions' => $gpu['dimensions'],
    ]);
}

echo "Успішно імпортовано відеокарти у MySQL: " . count($gpus) . "\n";