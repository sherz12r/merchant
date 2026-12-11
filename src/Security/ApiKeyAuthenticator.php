<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Merchant;
use App\Repository\MerchantRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

final class ApiKeyAuthenticator extends AbstractAuthenticator
{
    public function __construct(private readonly MerchantRepository $merchants)
    {
    }

    public function supports(Request $request): ?bool
    {
        return str_starts_with($request->getPathInfo(), '/api');
    }

    public function authenticate(Request $request): SelfValidatingPassport
    {
        $apiKey = trim((string) $request->headers->get('X-Merchant-Key'));
        if ($apiKey === '') {
            throw new CustomUserMessageAuthenticationException('Missing X-Merchant-Key header.');
        }

        $apiKeyHash = hash('sha256', $apiKey);

        return new SelfValidatingPassport(new UserBadge(
            $apiKeyHash,
            fn (string $identifier): ?Merchant => $this->merchants->findOneBy(['apiKeyHash' => $identifier]),
        ));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse(['error' => $exception->getMessageKey()], Response::HTTP_UNAUTHORIZED);
    }
}
