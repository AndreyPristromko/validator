<?php

declare(strict_types=1);

namespace App\Thread\Domain\Entity;

use App\Thread\Domain\Constant\CommunicationStatus;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidGenerator;
use Ramsey\Uuid\UuidInterface;
use Ramsey\Uuid\Uuid;
use DateTimeImmutable;

#[ORM\Entity]
#[ORM\Table(name: 'communications')]
#[ORM\HasLifecycleCallbacks]
class Communication
{
    #[ORM\Id]
    #[ORM\Column(type: "uuid", unique: true)]
    #[ORM\GeneratedValue(strategy: "CUSTOM")]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    private UuidInterface $id;

    #[ORM\Column(type: 'uuid')]
    private UuidInterface $validation_job_id;

    #[ORM\Column(type: 'string', length: 36)]
    private string $status;

    #[ORM\Column(type: 'uuid')]
    private UuidInterface $analyze_job_id;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $assistant_id;

    #[ORM\Column(type: 'text')]
    private string $conversation;

    #[ORM\Column(type: 'string', length: 255)]
    private string $speech_id;

    #[ORM\Column(type: 'string', length: 255)]
    private string $call_back_url;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $qolio_interaction_url = null;

    #[ORM\Column(type: 'text')]
    private string $system_prompt;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $reason = null;

    #[ORM\Column(type: 'datetime_microseconds', nullable: true)]
    private ?DateTimeImmutable $created_at = null;

    #[ORM\Column(type: 'datetime_microseconds', nullable: true)]
    private ?DateTimeImmutable $updated_at = null;

    public function __construct()
    {
        $this->id = Uuid::uuid4();
    }

    public function getId(): UuidInterface
    {
        return $this->id;
    }

    public function getValidationJobId(): UuidInterface
    {
        return $this->validation_job_id;
    }

    public function setValidationJobId(UuidInterface $validation_job_id): void
    {
        $this->validation_job_id = $validation_job_id;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(CommunicationStatus|string $status): void
    {
        $this->status = $status instanceof CommunicationStatus ? $status->value : $status;
    }

    public function getAnalyzeJobId(): UuidInterface
    {
        return $this->analyze_job_id;
    }

    public function setAnalyzeJobId(UuidInterface $analyze_job_id): void
    {
        $this->analyze_job_id = $analyze_job_id;
    }

    public function getAssistantId(): ?string
    {
        return $this->assistant_id;
    }

    public function setAssistantId(?string $assistant_id): void
    {
        $this->assistant_id = $assistant_id;
    }

    public function getConversation(): string
    {
        return $this->conversation;
    }

    public function setConversation(string $conversation): void
    {
        $this->conversation = $conversation;
    }

    public function getSpeechId(): string
    {
        return $this->speech_id;
    }

    public function setSpeechId(string $speech_id): void
    {
        $this->speech_id = $speech_id;
    }

    public function getCallBackUrl(): string
    {
        return $this->call_back_url;
    }

    public function setCallBackUrl(string $call_back_url): void
    {
        $this->call_back_url = $call_back_url;
    }

    public function getQolioInteractionUrl(): ?string
    {
        return $this->qolio_interaction_url;
    }

    public function setQolioInteractionUrl(?string $qolio_interaction_url): void
    {
        $this->qolio_interaction_url = $qolio_interaction_url;
    }

    public function getSystemPrompt(): string
    {
        return $this->system_prompt;
    }

    public function setSystemPrompt(string $system_prompt): void
    {
        $this->system_prompt = $system_prompt;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): void
    {
        $this->reason = $reason;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->created_at;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updated_at;
    }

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
}