<?php

declare(strict_types=1);

namespace App\TextAnalysis\Domain\Entity;

use App\TextAnalysis\Domain\Enum\AnalysisStatus;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'text_analysis_results')]
class TextAnalysisResult
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'json', options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private array $rawData;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $originalCode = null;

    #[ORM\Column(type: 'json', nullable: true, options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private ?array $beforeRetryData = null;

    #[ORM\Column(type: 'json', nullable: true, options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private ?array $originalInvalidAnswers = null;

    #[ORM\Column(type: 'json', nullable: true, options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private ?array $originThread = null;

    #[ORM\Column(type: 'json', nullable: true, options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private ?array $threadRetryPayload = null;

    #[ORM\Column(type: 'json', nullable: true, options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private ?array $threadRetryAnswer = null;

    #[ORM\Column(type: 'json', nullable: true, options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private ?array $afterRetryData = null;

    #[ORM\Column(type: 'json', nullable: true, options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private ?array $validationProcess = null;

    #[ORM\Column(type: 'json', nullable: true, options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private ?array $retryValidationProcess = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $validationRules = null;

    #[ORM\Column(type: 'string', enumType: AnalysisStatus::class)]
    private AnalysisStatus $status = AnalysisStatus::VALIDATING;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $qolioOrganizationId = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $qolioCommunicationId = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $qolioJobId = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $messageId = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $qolioAfterValidationUrl = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $qolioThreadsMetaKey = null;

    #[ORM\Column(type: 'json', nullable: true, options: ['json_encode_options' => JSON_UNESCAPED_UNICODE])]
    private ?array $outputCurl = null;

    public function __construct(array $rawData)
    {
        $this->id = Uuid::v4()->toRfc4122();
        $this->rawData = $rawData;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }

    public function getOriginalCode(): ?int
    {
        return $this->originalCode;
    }

    public function setOriginalCode(?int $originalCode): void
    {
        $this->originalCode = $originalCode;
    }

    public function getBeforeRetryData(): ?array
    {
        return $this->beforeRetryData;
    }

    public function setBeforeRetryData(array $beforeRetryData): void
    {
        $this->beforeRetryData = $beforeRetryData;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getOriginalInvalidAnswers(): ?array
    {
        return $this->originalInvalidAnswers;
    }

    public function setOriginalInvalidAnswers(?array $originalInvalidAnswers): void
    {
        $this->originalInvalidAnswers = $originalInvalidAnswers;
    }

    public function getOriginThread(): ?array
    {
        return $this->originThread;
    }

    public function setOriginThread(?array $originThread): void
    {
        $this->originThread = $originThread;
    }

    public function getThreadRetryPayload(): ?array
    {
        return $this->threadRetryPayload;
    }

    public function setThreadRetryPayload(?array $threadRetryPayload): void
    {
        $this->threadRetryPayload = $threadRetryPayload;
    }

    public function getThreadRetryAnswer(): ?array
    {
        return $this->threadRetryAnswer;
    }

    public function setThreadRetryAnswer(?array $threadRetryAnswer): void
    {
        $this->threadRetryAnswer = $threadRetryAnswer;
    }

    public function getAfterRetryData(): ?array
    {
        return $this->afterRetryData;
    }

    public function setAfterRetryData(?array $afterRetryData): void
    {
        $this->afterRetryData = $afterRetryData;
    }

    public function getValidationProcess(): ?array
    {
        return $this->validationProcess;
    }

    public function setValidationProcess(?array $validationProcess): void
    {
        $this->validationProcess = $validationProcess;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getRetryValidationProcess(): ?array
    {
        return $this->retryValidationProcess;
    }

    public function setRetryValidationProcess(?array $retryValidationProcess): void
    {
        $this->retryValidationProcess = $retryValidationProcess;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getValidationRules(): ?array
    {
        return $this->validationRules;
    }

    public function setValidationRules(?array $validationRules): self
    {
        $this->validationRules = $validationRules;
        return $this;
    }

    public function getStatus(): AnalysisStatus
    {
        return $this->status;
    }

    public function markAsValid(): void
    {
        $this->status = AnalysisStatus::VALID;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function markAsInvalid(): void
    {
        $this->status = AnalysisStatus::INVALID;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getQolioOrganizationId(): ?string
    {
        return $this->qolioOrganizationId;
    }

    public function setQolioOrganizationId(?string $qolioOrganizationId): void
    {
        $this->qolioOrganizationId = $qolioOrganizationId;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getQolioCommunicationId(): ?string
    {
        return $this->qolioCommunicationId;
    }

    public function setQolioCommunicationId(?string $qolioCommunicationId): void
    {
        $this->qolioCommunicationId = $qolioCommunicationId;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getQolioJobId(): ?string
    {
        return $this->qolioJobId;
    }

    public function setQolioJobId(?string $qolioJobId): void
    {
        $this->qolioJobId = $qolioJobId;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getMessageId(): ?string
    {
        return $this->messageId;
    }

    public function setMessageId(?string $messageId): void
    {
        $this->messageId = $messageId;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getQolioAfterValidationUrl(): ?string
    {
        return $this->qolioAfterValidationUrl;
    }

    public function setQolioAfterValidationUrl(?string $qolioAfterValidationUrl): void
    {
        $this->qolioAfterValidationUrl = $qolioAfterValidationUrl;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getQolioThreadsMetaKey(): ?string
    {
        return $this->qolioThreadsMetaKey;
    }

    public function setQolioThreadsMetaKey(?string $qolioThreadsMetaKey): void
    {
        $this->qolioThreadsMetaKey = $qolioThreadsMetaKey;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getOutputCurl(): ?array
    {
        return $this->outputCurl;
    }

    public function setOutputCurl(?array $outputCurl): void
    {
        $this->outputCurl = $outputCurl;
        $this->updatedAt = new \DateTimeImmutable();
    }
}