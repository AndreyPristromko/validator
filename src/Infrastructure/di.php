<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use App\Infrastructure\Middleware\RequestIdMiddleware;
use App\Infrastructure\Messaging\Middleware\RequestIdMessengerMiddleware;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpFoundation\RequestStack;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    // RequestIdService - управление request_id
    $services->set(RequestIdService::class)
        ->args([
            new Reference(RequestStack::class)
        ]);

    // ContextualLoggerService - структурированное логирование  
    $services->set(ContextualLoggerService::class)
        ->args([
            new Reference(LoggerInterface::class),
            new Reference(RequestIdService::class)
        ]);

    // HTTP Middleware для request_id
    $services->set(RequestIdMiddleware::class)
        ->args([
            new Reference(RequestIdService::class)
        ])
        ->tag('kernel.event_listener', [
            'event' => 'kernel.request',
            'method' => 'onKernelRequest',
            'priority' => 1000
        ]);

    // Messenger Middleware для request_id  
    $services->set(RequestIdMessengerMiddleware::class)
        ->args([
            new Reference(RequestIdService::class)
        ])
        ->tag('messenger.middleware');
};
