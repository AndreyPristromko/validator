<?php

declare(strict_types=1);

namespace App\Bitrix\Entities;

use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'integration_integrations')]
class Integration
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private string $id;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'string')]
    private string $organization_id;

    #[ORM\Column(type: 'string')]
    private string $access_token;

    #[ORM\Column(type: 'string')]
    private string $refresh_token;

    #[ORM\Column(type: 'string')]
    private string $endpoint;

    #[ORM\Column(type: 'string')]
    private string $access_token_expires_at;

    #[ORM\Column(type: 'string')]
    private string $type;
    
    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getOrganizationId(): string
    {
        return $this->organization_id;
    }

    public function getAuthToken(): string
    {
        return $this->access_token;
    }

    public function getRefreshToken(): string
    {
        return $this->refresh_token;
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getExpirationDate(): int
    {
        $date = DateTime::createFromFormat('Y-m-d H:i:s', $this->access_token_expires_at);
        return $date->getTimestamp();
    }
}
