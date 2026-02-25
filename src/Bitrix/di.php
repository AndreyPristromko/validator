<?php

declare(strict_types=1);

namespace App\Bitrix;

use App\Bitrix\Service\BitrixService;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use App\Bitrix\Controller\BitrixController;
use App\Command\BitrixCustomFieldsCommand;

return static function (ContainerConfigurator $di): void {
    $di->services()
        ->defaults()
        ->autowire()
        ->autoconfigure()

        // Репозиторий
        // ->set(IntegrationRepositoryInterface::class)
        // ->args([new Reference('doctrine.orm.entity_manager')])
        // ->alias(IntegrationRepositoryInterface::class, BitrixRepository::class)

        // Сервисный слой
        ->set(BitrixService::class)
        // ->args([new Reference(IntegrationRepositoryInterface::class)])

        // Контроллер (если автоконфигурация отключена)
        ->set(BitrixController::class)
        ->args([new Reference(BitrixService::class)])
        ->tag('controller.service_arguments')

        // Команда
        ->set(BitrixCustomFieldsCommand::class);
};
