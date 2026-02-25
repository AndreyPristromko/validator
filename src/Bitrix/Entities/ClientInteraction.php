<?php

declare(strict_types=1);

namespace App\Bitrix\Entities;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'client_interaction_client_interactions')]
class ClientInteraction
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private string $id;

    #[ORM\Column(type: 'string')]
    private string $organization_id;

    #[ORM\Column(type: 'string')]
    private string $origin_integration_id;

    #[ORM\Column(type: 'string')]
    private string $metacontent;

    #[ORM\Column(type: 'string')]
    private string $custom_fields;

    #[ORM\Column(type: 'string')]
    private string $deleted_at;

    #[ORM\Column(type: 'string')]
    private string $updated_at;

    #[ORM\Column(type: 'string')]
    private string $created_at;


    public function getId(): string
    {
        return $this->id;
    }

    public function getIntegrationId(): string
    {
        return $this->origin_integration_id;
    }

    public function getOrganizationId(): string
    {
        return $this->organization_id;
    }

    public function getMetacontent(): string
    {
        return $this->metacontent;
    }

    public function getCustomFields(): string
    {
        return $this->custom_fields;
    }
}
