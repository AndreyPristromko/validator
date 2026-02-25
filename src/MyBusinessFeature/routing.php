<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('my_entity_create', '/api/my-entity/create')
        ->controller([\App\MyBusinessFeature\Controller\MyEntityController::class, 'create'])
        ->methods(['POST']);

    $routes->add('my_entity_get', '/api/my-entity/{id}')
        ->controller([\App\MyBusinessFeature\Controller\MyEntityController::class, 'get'])
        ->methods(['GET']);
};
