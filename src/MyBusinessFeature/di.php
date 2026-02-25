<?php

declare(strict_types=1);

namespace App\MyBusinessFeature;

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use App\MyBusinessFeature\Application\Service\MyEntityService;
use App\MyBusinessFeature\Infrastructure\Repository\MyEntityRepository;
use App\MyBusinessFeature\Domain\Repository\MyEntityRepositoryInterface;
use App\MyBusinessFeature\Controller\MyEntityController;

return static function (ContainerConfigurator $di): void {
    $di->services()
        ->defaults()
        ->autowire()
        ->autoconfigure()

        // Репозиторий
        ->set(MyEntityRepository::class)
        ->args([new Reference('doctrine.orm.entity_manager')])
        ->alias(MyEntityRepositoryInterface::class, MyEntityRepository::class)

        // Сервисный слой
        ->set(MyEntityService::class)
        ->args([new Reference(MyEntityRepositoryInterface::class)])

        // Контроллер (если автоконфигурация отключена)
        ->set(MyEntityController::class)
        ->args([new Reference(MyEntityService::class)])
        ->tag('controller.service_arguments');
};
