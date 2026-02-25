<?php

declare(strict_types=1);

namespace App\Thread;

use App\Thread\Application\Service\AI\AICallbackService;
use App\Thread\Application\Service\AI\AIResultValidationService;
use App\Thread\Application\Service\AI\AISubmissionService;
use App\Thread\Application\Service\SummarizeContextService;
use App\Thread\Application\Service\JobInitializationService;
use App\Thread\Application\Service\JobInitializeRequestBuilder;
use App\Thread\Application\Service\SystemPromptParser;
use App\Thread\Application\Service\EntityApplication\CommunicationApplicationService;
use App\Thread\Application\Service\EntityApplication\CriterionApplicationService;
use App\Thread\Application\Service\EntityApplication\ValidationJobApplicationService;
use App\Infrastructure\Logging\ContextualLoggerService;
use App\Infrastructure\Logging\RequestIdService;
use App\Thread\Application\Service\Messaging\ProcessCommunicationMessageService;
use App\Thread\Application\Service\Messaging\InitValidationJobMessageService;
use App\Thread\Application\Service\QolioBackendNotifierService;
use App\Thread\Application\Service\Validation\DtoValidatorService;
use App\Thread\Application\Service\ValidationJobRequestProcessor;
use App\Thread\Domain\Repository\CommunicationRepository;
use App\Thread\Domain\Repository\CriterionRepository;
use App\Thread\Domain\Repository\ValidationJobRepository;
use App\Thread\Domain\Service\CommunicationService;
use App\Thread\Domain\Service\CriterionService;
use App\Thread\Domain\Service\ValidationJobService;
use App\Thread\Domain\Service\DatabaseService;
use App\Thread\Infrastructure\Http\QolioBackendHttpClient;
use App\Thread\Infrastructure\Http\SymfonyExternalHttpClient;
use App\Thread\Infrastructure\Messaging\Handler\AICallbackMessageHandler;
use App\Thread\Infrastructure\Messaging\Handler\ProcessCommunicationHandler;
use App\Thread\Infrastructure\Messaging\Handler\InitValidationJobHandler;
use Symfony\Component\DependencyInjection\Reference;
use App\Thread\Infrastructure\Messaging\EventListener\AISubmissionEventListener;
use App\Thread\Infrastructure\Messaging\EventListener\NotifyQolioEventListener;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $di): void {
    $services = $di->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    // Контроллеры
    $services->set(Application\Controller\AIEvaluationController::class)
        ->public()
        ->tag('controller.service_arguments');

    // Слушатели событий (Event Listeners)
    $services->set(AISubmissionEventListener::class)
        ->args([
            new Reference(AISubmissionService::class),
            new Reference(ContextualLoggerService::class)
        ])
        ->tag('kernel.event_listener', [
            'event' => 'workflow.communication_processing.completed.start_ai_submission_process',
            'method' => 'onStartAiSubmissionProcess'
        ]);

    $services->set(NotifyQolioEventListener::class)
        ->args([
            new Reference(QolioBackendNotifierService::class),
            new Reference(ContextualLoggerService::class),
            new Reference(RequestIdService::class)
        ])
        ->tag('kernel.event_listener', [
            'event' => 'workflow.communication_processing.completed.prepare_for_qolio_notification',
            'method' => 'onNotifyQolioProcess'
        ]);

    // Listener для обработки критических ошибок в AI callback
    $services->set('ai_callback_error_listener', NotifyQolioEventListener::class)
        ->args([
            new Reference(QolioBackendNotifierService::class),
            new Reference(ContextualLoggerService::class),
            new Reference(RequestIdService::class)
        ])
        ->tag('kernel.event_listener', [
            'event' => 'workflow.communication_processing.completed.ai_callback_processing_failed',
            'method' => 'onNotifyQolioProcess'
        ]);

    // Обработчики сообщений (Message Handlers)
    $services->set(ProcessCommunicationHandler::class)
        ->tag('messenger.message_handler')
        ->args([
            new Reference('state_machine.communication_processing'),
            new Reference('state_machine.criterion_validation'),
            new Reference(CommunicationRepository::class),
            new Reference(CriterionRepository::class),
            new Reference(AIResultValidationService::class),
            new Reference(ContextualLoggerService::class),
            new Reference(RequestIdService::class),
            new Reference(SummarizeContextService::class),
        ]);
    $services->set(InitValidationJobHandler::class)
        ->tag('messenger.message_handler')
        ->args([
            new Reference(ValidationJobRequestProcessor::class),
            new Reference(ContextualLoggerService::class),
            new Reference(RequestIdService::class),
        ]);

    $services->set(AICallbackMessageHandler::class)
        ->tag('messenger.message_handler')
        ->args([
            new Reference(AICallbackService::class),
        ]);

    // HTTP клиент для внешних API
    $services->set(SymfonyExternalHttpClient::class)
        ->bind('$baseUrl', '%env(AI_SERVICE_BASE_URL)%')
        ->bind('$defaultHeaders', [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json'
        ]);

    // Отдельный HTTP клиент для Qolio Backend (используем новый класс)
    $services->set('qolio_backend.http_client', QolioBackendHttpClient::class)
        ->args([
            new Reference('http_client'),
            '%env(QOLIO_BACKEND_BASE_URL)%',
            [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ]
        ]);

    // Cервисы
    $services->set(DatabaseService::class);

    $services->set(SystemPromptParser::class);

    $services->set(JobInitializeRequestBuilder::class)
        ->args([
            new Reference(SystemPromptParser::class)
        ]);

    $services->set(CriterionService::class)
        ->args([
            '%env(DEFAULT_CALLBACK_URL)%'
        ]);

    $services->set(ValidationJobApplicationService::class)
        ->args([
            new Reference(ValidationJobService::class),
            new Reference(DatabaseService::class),
        ]);
    
    $services->set(CommunicationApplicationService::class)
        ->args([
            new Reference(CommunicationService::class),
            new Reference(DatabaseService::class),
        ]);
    
    $services->set(CriterionApplicationService::class)
        ->args([
            new Reference(CriterionService::class),
            new Reference(DatabaseService::class),
        ]);

    $services->set(JobInitializationService::class)
        ->args([
            new Reference('state_machine.communication_processing'),
            new Reference(ValidationJobApplicationService::class),
            new Reference(CommunicationApplicationService::class),
            new Reference(CriterionApplicationService::class),
            new Reference(ProcessCommunicationMessageService::class),
            new Reference(ContextualLoggerService::class),
            new Reference(RequestIdService::class),
            new Reference(DatabaseService::class),
        ]);

    $services->set(ValidationJobRequestProcessor::class)
        ->args([
            new Reference(DtoValidatorService::class),
            new Reference(JobInitializationService::class),
            new Reference(JobInitializeRequestBuilder::class),
            new Reference(ContextualLoggerService::class),
            '%env(DEFAULT_CALLBACK_URL)%',
        ]);

    $services->set(AICallbackService::class)
        ->args([
            new Reference('state_machine.criterion_validation'),
            new Reference('state_machine.communication_processing'),
            new Reference(CommunicationRepository::class),
            new Reference(CriterionRepository::class),
            new Reference(ProcessCommunicationMessageService::class),
            new Reference('validator'),
            new Reference(ContextualLoggerService::class),
            new Reference(DatabaseService::class),
        ]);

    $services->set(SummarizeContextService::class);

    $services->set(AISubmissionService::class)
        ->args([
            new Reference(SymfonyExternalHttpClient::class),
            new Reference('state_machine.criterion_validation'),
            new Reference(CriterionRepository::class),
            new Reference(ContextualLoggerService::class),
            new Reference(RequestIdService::class),
            new Reference(DatabaseService::class),
            new Reference(SummarizeContextService::class),
        ]);

    $services->set(QolioBackendNotifierService::class)
        ->args([
            new Reference('qolio_backend.http_client'),
            new Reference('state_machine.communication_processing'),
            new Reference('state_machine.criterion_validation'),
            new Reference(ValidationJobRepository::class),
            new Reference(CommunicationRepository::class),
            new Reference(CriterionRepository::class),
            new Reference(ContextualLoggerService::class),
            new Reference(DatabaseService::class),
            '%env(WORKER_CALLBACK_URL)%',
        ]);

    $services->set(DtoValidatorService::class)
        ->args([
            new Reference('validator'),
            new Reference('logger'),
        ]);

    $services->set(AIResultValidationService::class)
        ->args([
            new Reference('state_machine.criterion_validation'),
            new Reference(CriterionRepository::class),
            new Reference(CommunicationRepository::class),
            new Reference(ValidationJobRepository::class),
            new Reference(ContextualLoggerService::class),
            new Reference('validator'),
            new Reference(DatabaseService::class),
        ]);

    $services->set(ValidationJobService::class);

    $services->set(CommunicationService::class)
        ->args([
            '%env(DEFAULT_CALLBACK_URL)%'
        ]);

    $services->set(ProcessCommunicationMessageService::class)
        ->args([
            new Reference('messenger.default_bus'),
            new Reference(ContextualLoggerService::class),
            new Reference(RequestIdService::class),
            new Reference('request_stack'),
        ]);

    $services->set(InitValidationJobMessageService::class)
        ->args([
            new Reference('messenger.default_bus'),
            new Reference(ContextualLoggerService::class),
            new Reference(RequestIdService::class),
        ]);

    // Репозитории
    $services->set(CommunicationRepository::class)
        ->args([
            new Reference('doctrine')
        ]);

    $services->set(CriterionRepository::class)
        ->args([
            new Reference('doctrine')
        ]);

    $services->set(ValidationJobRepository::class)
        ->args([
            new Reference('doctrine')
        ]);

    // Stress Test Commands
    $services->set(\App\Command\PopulateTestDataCommand::class)
        ->args([
            new Reference('doctrine.orm.entity_manager')
        ])
        ->tag('console.command');

    $services->set(\App\Command\ClearTestDataCommand::class)
        ->args([
            new Reference('doctrine.orm.entity_manager')
        ])
        ->tag('console.command');

    $services->set(\App\Command\StressTestCommand::class)
        ->args([
            new Reference('doctrine')
        ])
        ->tag('console.command');
};