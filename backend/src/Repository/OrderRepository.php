<?php

declare(strict_types=1);

namespace Backend\src\Repository;

use InvalidArgumentException;
use PDO;
use Throwable;

final class OrderRepository
{
    public function __construct(private PDO $pdo, private GpuRepository $gpuRepository)
    {
    }

    public function create(array $customer, array $items): array
    {
        $this->pdo->beginTransaction();

        try {
            $preparedItems = [];
            $totalPrice = 0.0;

            foreach ($items as $item) {
                $gpuId = $item['gpu_id'];
                $quantity = $item['quantity'];

                $price = $this->gpuRepository->findPriceById($gpuId);
                if ($price === null) {
                    throw new InvalidArgumentException("Товар із ID {$gpuId} не знайдено.");
                }

                $preparedItems[] = [
                    'gpu_id' => $gpuId,
                    'quantity' => $quantity,
                    'price' => $price,
                ];
                $totalPrice += $price * $quantity;
            }

            $orderStmt = $this->pdo->prepare(
                'INSERT INTO orders (
                    customer_name,
                    customer_phone,
                    customer_email,
                    total_price
                ) VALUES (
                    :customer_name,
                    :customer_phone,
                    :customer_email,
                    :total_price
                )'
            );
            $orderStmt->execute([
                ':customer_name' => $customer['customer_name'],
                ':customer_phone' => $customer['customer_phone'],
                ':customer_email' => $customer['customer_email'],
                ':total_price' => $totalPrice,
            ]);

            $orderId = (int) $this->pdo->lastInsertId();

            $itemStmt = $this->pdo->prepare(
                'INSERT INTO order_items (
                    order_id,
                    gpu_id,
                    quantity,
                    price_at_order
                ) VALUES (
                    :order_id,
                    :gpu_id,
                    :quantity,
                    :price_at_order
                )'
            );

            foreach ($preparedItems as $item) {
                $itemStmt->execute([
                    ':order_id' => $orderId,
                    ':gpu_id' => $item['gpu_id'],
                    ':quantity' => $item['quantity'],
                    ':price_at_order' => $item['price'],
                ]);
            }

            $createdAtStmt = $this->pdo->prepare(
                'SELECT id, customer_name, customer_phone, customer_email, total_price, created_at
                 FROM orders
                 WHERE id = :id'
            );
            $createdAtStmt->execute([':id' => $orderId]);
            $order = $createdAtStmt->fetch();

            $this->pdo->commit();

            $order['total_price'] = number_format((float) $order['total_price'], 2, '.', '');
            $order['items'] = array_map(
                static fn (array $item): array => [
                    'gpu_id' => $item['gpu_id'],
                    'quantity' => $item['quantity'],
                    'price_at_order' => number_format($item['price'], 2, '.', ''),
                ],
                $preparedItems
            );

            return $order;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
