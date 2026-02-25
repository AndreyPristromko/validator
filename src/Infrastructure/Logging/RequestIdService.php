<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use Symfony\Component\HttpFoundation\RequestStack;

class RequestIdService
{
    private string $currentRequestId = '';

    public function __construct(
        private readonly RequestStack $requestStack
    ) {
        $this->initializeRequestId();
    }

    public function getRequestId(): string
    {
        if (empty($this->currentRequestId)) {
            $this->initializeRequestId();
        }

        return $this->currentRequestId;
    }

    public function setRequestId(string $requestId): void
    {
        $this->currentRequestId = $requestId;
    }

    public function generateRequestId(): string
    {
        $requestId = bin2hex(random_bytes(16));
        $this->setRequestId($requestId);
        return $requestId;
    }

    public function getLoggingContext(): array
    {
        return [
            'request_id' => $this->getRequestId(),
            'timestamp' => date('c'),
        ];
    }

    private function initializeRequestId(): void
    {
        $request = $this->requestStack->getCurrentRequest();
        
        if ($request) {
            $requestId = $request->headers->get('X-Request-ID') 
                ?? $request->headers->get('X-REQUEST-ID')
                ?? $request->headers->get('HTTP_X_REQUEST_ID');
                
            if ($requestId) {
                $this->setRequestId($requestId);
                return;
            }
        }

        $this->generateRequestId();
    }
}
