<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Merchant;
use App\Service\MerchantCatalogue;
use JsonException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{
    #[Route('/api/products', name: 'api_products_list', methods: ['GET'])]
    public function list(MerchantCatalogue $catalogue): JsonResponse
    {
        return $this->json(['products' => $catalogue->productsFor($this->merchant())]);
    }

    #[Route('/api/products/{sku}/stock', name: 'api_products_stock_update', methods: ['PATCH'])]
    public function updateStock(string $sku, Request $request, MerchantCatalogue $catalogue): JsonResponse
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->json(['error' => 'Request body must be valid JSON.'], Response::HTTP_BAD_REQUEST);
        }

        if (!is_array($payload) || !array_key_exists('quantity', $payload) || !is_int($payload['quantity']) || $payload['quantity'] < 0) {
            return $this->json(['error' => 'quantity must be a non-negative integer.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (!$catalogue->setStock($this->merchant(), $sku, $payload['quantity'])) {
            return $this->json(['error' => 'Product not found.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(['sku' => $sku, 'totalStock' => $payload['quantity']]);
    }

    private function merchant(): Merchant
    {
        $user = $this->getUser();
        if (!$user instanceof Merchant) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
