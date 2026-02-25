<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging\Middleware;

use App\Infrastructure\Logging\RequestIdService;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\StampInterface;

class RequestIdStamp implements StampInterface
{
    public function __construct(
        public readonly string $requestId
    ) {
    }
}

class RequestIdMessengerMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly RequestIdService $requestIdService
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        // При отправке сообщения добавляем текущий request_id
        if (!$envelope->last(RequestIdStamp::class)) {
            $envelope = $envelope->with(new RequestIdStamp($this->requestIdService->getRequestId()));
        }

        // При обработке сообщения устанавливаем request_id из штампа
        $requestIdStamp = $envelope->last(RequestIdStamp::class);
        if ($requestIdStamp) {
            $this->requestIdService->setRequestId($requestIdStamp->requestId);
        }

        return $stack->next()->handle($envelope, $stack);
    }
}
