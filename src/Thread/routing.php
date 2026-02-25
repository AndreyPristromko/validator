<?php

declare(strict_types=1);

namespace App\Thread;

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('check', '/check')
        ->controller([Application\Controller\AIEvaluationController::class, 'check'])
        ->methods(['GET']);

    $routes->add('set_validation_job', '/validation-jobs')
        ->controller([Application\Controller\AIEvaluationController::class, 'initValidationJob'])
        ->methods(['POST']);

    $routes->add('handle_ai_callback', '/ai-callback')
        ->controller([Application\Controller\AIEvaluationController::class, 'handleAICallback'])
        ->methods(['POST']);
};
