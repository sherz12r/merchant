<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Merchant;
use Doctrine\DBAL\Connection;

final class MerchantCatalogue
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * @return list<array{sku: string, name: string, price: string, totalStock: int}>
     */
    public function productsFor(Merchant $merchant): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT p.sku, p.name, mp.price, s.quantity AS total_stock
                FROM merchant_product mp
                INNER JOIN product p ON p.id = mp.product_id
                INNER JOIN stock s ON s.product_id = p.id
                WHERE mp.merchant_id = :merchantId
                ORDER BY p.sku
                SQL,
            ['merchantId' => $merchant->getId()],
        );

        return array_map(static fn (array $row): array => [
            'sku' => (string) $row['sku'],
            'name' => (string) $row['name'],
            'price' => number_format((float) $row['price'], 2, '.', ''),
            'totalStock' => (int) $row['total_stock'],
        ], $rows);
    }

    public function setStock(Merchant $merchant, string $sku, int $quantity): bool
    {
        return $this->connection->transactional(function (Connection $connection) use ($merchant, $sku, $quantity): bool {
            $stockId = $connection->fetchOne(
                <<<'SQL'
                    SELECT s.id
                    FROM stock s
                    INNER JOIN product p ON p.id = s.product_id
                    INNER JOIN merchant_product mp ON mp.product_id = p.id
                    WHERE mp.merchant_id = :merchantId AND p.sku = :sku
                    FOR UPDATE OF s
                    SQL,
                ['merchantId' => $merchant->getId(), 'sku' => $sku],
            );

            if ($stockId === false) {
                return false;
            }

            $connection->update('stock', ['quantity' => $quantity], ['id' => $stockId]);

            return true;
        });
    }
}
