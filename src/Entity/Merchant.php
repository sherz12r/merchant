<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MerchantRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: MerchantRepository::class)]
#[ORM\Table(name: 'merchant')]
class Merchant implements UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column(name: 'api_key_hash', length: 64, unique: true)]
    private string $apiKeyHash;

    public function __construct(string $name, string $apiKey)
    {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('API key cannot be empty.');
        }

        $this->name = $name;
        $this->apiKeyHash = hash('sha256', $apiKey);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getApiKeyHash(): string
    {
        return $this->apiKeyHash;
    }

    public function getUserIdentifier(): string
    {
        return $this->apiKeyHash;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return ['ROLE_MERCHANT'];
    }

    public function eraseCredentials(): void
    {
    }
}
