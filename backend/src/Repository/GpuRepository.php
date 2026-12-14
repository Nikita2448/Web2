<?php

declare(strict_types=1);

namespace Backend\src\Repository;

use PDO;

final class GpuRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findAll(?string $category = null): array
    {
        $columns = <<<'SQL'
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
        SQL;

        if ($category !== null && $category !== '') {
            $sql = "SELECT {$columns} FROM gpus WHERE category = :category ORDER BY id ASC";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':category' => $category]);
            return $stmt->fetchAll();
        }

        $sql = "SELECT {$columns} FROM gpus ORDER BY id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = <<<'SQL'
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
        WHERE id = :id
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $gpu = $stmt->fetch();

        return $gpu === false ? null : $gpu;
    }

    public function findPriceById(int $id): ?float
    {
        $stmt = $this->pdo->prepare('SELECT price FROM gpus WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $gpu = $stmt->fetch();

        return $gpu === false ? null : (float) $gpu['price'];
    }
}
