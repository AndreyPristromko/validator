<?php

declare(strict_types=1);

namespace App\Thread\Domain\Entity;

use App\Thread\Domain\Constant\CriterionStatus;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use DateTimeImmutable;

#[ORM\Entity]
#[ORM\Table(name: 'criteria')]
#[ORM\HasLifecycleCallbacks]
class Criterion
{
    #[ORM\Id]
    #[ORM\Column(type: "uuid", unique: true)]
    #[ORM\GeneratedValue(strategy: "CUSTOM")]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    private UuidInterface $id;

    #[ORM\Column(type: 'uuid')]
    private UuidInterface $communication_id;

    #[ORM\Column(type: 'string', length: 36)]
    private string $status;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $error_details = null;

    #[ORM\Column(type: 'text')]
    private string $system_prompt;

    #[ORM\Column(type: 'jsonb', nullable: true)]
    private ?array $ai_response = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $result = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $prompt_id = null;

    #[ORM\Column(type: 'datetime_microseconds', nullable: true)]
    private ?DateTimeImmutable $created_at = null;

    #[ORM\Column(type: 'datetime_microseconds', nullable: true)]
    private ?DateTimeImmutable $updated_at = null;

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        if ($this->created_at === null) {
            $this->created_at = new DateTimeImmutable();
        }
        $this->updated_at = new DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updated_at = new DateTimeImmutable();
    }

    public function __construct()
    {
    }

    public function getId(): UuidInterface
    {
        return $this->id;
    }

    public function getCommunicationId(): UuidInterface
    {
        return $this->communication_id;
    }

    public function setCommunicationId(UuidInterface $communication_id): void
    {
        $this->communication_id = $communication_id;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(CriterionStatus|string $status): void
    {
        $this->status = $status instanceof CriterionStatus ? $status->value : $status;
    }

    public function getErrorDetails(): ?array
    {
        return $this->error_details;
    }

    public function setErrorDetails(?array $error_details): void
    {
        $this->error_details = $error_details;
    }

    public function getSystemPrompt(): string
    {
        return $this->system_prompt;
    }

    public function setSystemPrompt(string $system_prompt): void
    {
        $this->system_prompt = $system_prompt;
    }

    public function getAiResponse(): ?array
    {
        return $this->ai_response;
    }

    public function setAiResponse(?array $ai_response): void
    {
        $this->ai_response = $ai_response;
    }

    public function getResult(): ?string
    {
        return $this->result;
    }

    public function setResult(?string $result): void
    {
        $this->result = $result;
    }

    public function getPromptId(): ?string
    {
        return $this->prompt_id;
    }

    public function setPromptId(?string $prompt_id): void
    {
        $this->prompt_id = $prompt_id;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->created_at;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updated_at;
    }
}