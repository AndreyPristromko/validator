<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('my_entity_create', '/api/my-entity/create')
        ->controller([\App\Bitrix\Controller\BitrixController::class, 'create'])
        ->methods(['POST']);

    $routes->add('test', '/api/test')
        ->controller([\App\Bitrix\Controller\BitrixController::class, 'test'])
        ->methods(['GET']);
};
