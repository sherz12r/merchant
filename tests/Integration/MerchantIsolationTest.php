<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\Merchant;
use App\Entity\Product;
use App\Entity\Stock;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MerchantIsolationTest extends WebTestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $this->connection = $entityManager->getConnection();
        $this->connection->executeStatement('TRUNCATE merchant_product, stock, product, merchant RESTART IDENTITY CASCADE');

        $merchantA = new Merchant('Merchant A', 'key-a');
        $merchantB = new Merchant('Merchant B', 'key-b');
        $productA = new Product('A-ONLY', 'A product');
        $productB = new Product('B-ONLY', 'B product');

        foreach ([$merchantA, $merchantB, $productA, $productB] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->persist(new Stock($productA, 11));
        $entityManager->persist(new Stock($productB, 22));
        $entityManager->flush();

        $this->connection->insert('merchant_product', [
            'merchant_id' => $merchantA->getId(),
            'product_id' => $productA->getId(),
            'price' => '10.50',
        ]);
        $this->connection->insert('merchant_product', [
            'merchant_id' => $merchantB->getId(),
            'product_id' => $productB->getId(),
            'price' => '99.95',
        ]);

        self::ensureKernelShutdown();
    }

    public function testMerchantCannotSeeOrChangeAnotherMerchantsProduct(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/products', server: ['HTTP_X_MERCHANT_KEY' => 'key-a']);

        self::assertResponseIsSuccessful();
        self::assertSame([
            'products' => [[
                'sku' => 'A-ONLY',
                'name' => 'A product',
                'price' => '10.50',
                'totalStock' => 11,
            ]],
        ], json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR));

        $client->request(
            'PATCH',
            '/api/products/B-ONLY/stock',
            server: ['HTTP_X_MERCHANT_KEY' => 'key-a', 'CONTENT_TYPE' => 'application/json'],
            content: '{"quantity": 1}',
        );

        self::assertResponseStatusCodeSame(404);
        self::assertSame(22, (int) $this->connection->fetchOne(
            'SELECT s.quantity FROM stock s INNER JOIN product p ON p.id = s.product_id WHERE p.sku = :sku',
            ['sku' => 'B-ONLY'],
        ));

        $client->request(
            'PATCH',
            '/api/products/A-ONLY/stock',
            server: ['HTTP_X_MERCHANT_KEY' => 'key-a', 'CONTENT_TYPE' => 'application/json'],
            content: '{"quantity": 7}',
        );
        self::assertResponseIsSuccessful();

        $client->request('GET', '/api/products', server: ['HTTP_X_MERCHANT_KEY' => 'key-b']);
        self::assertResponseIsSuccessful();
        self::assertSame([
            'products' => [[
                'sku' => 'B-ONLY',
                'name' => 'B product',
                'price' => '99.95',
                'totalStock' => 22,
            ]],
        ], json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR));
    }
}
