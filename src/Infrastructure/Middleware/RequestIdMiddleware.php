<?php

declare(strict_types=1);

namespace App\Infrastructure\Middleware;

use App\Infrastructure\Logging\RequestIdService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class RequestIdMiddleware
{
    public function __construct(
        private readonly RequestIdService $requestIdService
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        
        // Проверяем наличие X-Request-ID в заголовках
        if ($request->headers->has('X-Request-ID')) {
            $requestId = $request->headers->get('X-Request-ID');
            $this->requestIdService->setRequestId($requestId);
        } else {
            // Если заголовка нет, генерируем новый request_id
            $requestId = $this->requestIdService->getRequestId();
        }

        // Добавляем request_id в атрибуты запроса для дальнейшего использования
        $request->attributes->set('request_id', $requestId);
    }
}
