<?php

declare(strict_types=1);

namespace App\TextAnalysis;

use App\Command\TestEncodingCommand;
use App\Infrastructure\Logging\UnicodeLineFormatter;
use App\TextAnalysis\Application\Command\TestMessageCommand;
use App\TextAnalysis\Application\Command\TestWebhookCommand;
use App\TextAnalysis\Application\Service\RetryServiceInterface;
use App\TextAnalysis\Domain\Service\RetryService;
use App\TextAnalysis\Domain\Service\TextValidationService;
use App\TextAnalysis\Domain\Service\ValidationResultSender;
use App\TextAnalysis\Domain\ValueObject\ValidationMessage;
use App\TextAnalysis\Infrastructure\Http\SymfonyExternalHttpClient;
use App\TextAnalysis\Infrastructure\Messaging\TextAnalysisMessageHandler;
use App\TextAnalysis\Infrastructure\Messaging\MessageFailureListener;
use App\Infrastructure\Messaging\CustomDoctrineTransport;
use App\Infrastructure\Messaging\CustomDoctrineTransportFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use App\TextAnalysis\Application\Messaging\AnalysisMessage;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\JsonSerializableNormalizer;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Messenger\Transport\Serialization\Serializer as MessengerSerializer;
use Symfony\Component\Serializer\SerializerInterface;
use App\TextAnalysis\Infrastructure\Serializer\AnalysisMessageNormalizer;

return static function (ContainerConfigurator $di): void {
    $services = $di->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    // Value Objects
    $services->set(ValidationMessage::class)
        ->public()
        ->autowire(false)
        ->autoconfigure(false);

    // Infrastructure Services
    $services->set(SymfonyExternalHttpClient::class)
        ->args([
            '$httpClient' => new Reference('http_client'),
            '$baseUrl' => '%env(EXTERNAL_API_BASE_URL)%',
            '$defaultHeaders' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ],
            '$defaultOptions' => [
                'timeout' => 180,
                'verify_peer' => true,
                'verify_host' => true
            ]
        ]);

    // Custom Transport Factory
    $services->set(CustomDoctrineTransportFactory::class)
        ->args([
            service('doctrine.dbal.default_connection'),
            new Reference('messenger.transport.symfony_serializer'),
        ])
        ->tag('messenger.transport_factory');

    // Domain Services
    $services->set(TextValidationService::class)
        ->args([
            '$logger' => new Reference('logger')
        ]);

    $services->set(ValidationResultSender::class)
        ->args([
            '$httpClient' => new Reference(SymfonyExternalHttpClient::class),
            '$logger' => new Reference('logger')
        ]);

    $services->set(\App\TextAnalysis\Domain\Service\ThreadService::class)
        ->args([
            '$httpClient' => new Reference(SymfonyExternalHttpClient::class),
            '$threadApiUrl' => '%env(THREAD_API_URL)%',
            '$logger' => new Reference('logger')
        ]);

    // Retry Service
    $services->set(RetryService::class)
        ->args([
            '$entityManager' => new Reference('doctrine.orm.entity_manager'),
            '$logger' => new Reference('logger'),
            '$threadService' => new Reference(\App\TextAnalysis\Domain\Service\ThreadService::class)
        ]);

    $services->alias(RetryServiceInterface::class, RetryService::class);

    // Application Services
    $services->set(TextAnalysisMessageHandler::class)
        ->args([
            '$validationService' => new Reference(TextValidationService::class),
            '$entityManager' => new Reference('doctrine.orm.entity_manager'),
            '$logger' => new Reference('logger'),
            '$validationResultSender' => new Reference(ValidationResultSender::class),
            '$retryService' => new Reference(RetryServiceInterface::class)
        ])
        ->tag('messenger.message_handler', ['handles' => 'App\TextAnalysis\Application\Messaging\AnalysisMessage'])
        ->tag('messenger.async_handler');

    $services->set(MessageFailureListener::class)
        ->args([
            '$logger' => new Reference('logger')
        ])
        ->tag('messenger.failure_listener');

    // Commands
    $services->set(TestMessageCommand::class)
        ->args([
            '$messageBus' => new Reference('messenger.default_bus')
        ])
        ->tag('console.command');

    $services->set(TestWebhookCommand::class)
        ->args([
            '$httpClient' => new Reference(SymfonyExternalHttpClient::class)
        ])
        ->tag('console.command');

    $services->set(TestEncodingCommand::class)
        ->args([
            '$logger' => new Reference('logger')
        ])
        ->tag('console.command');

    $services->set(\App\TextAnalysis\Application\Command\TestThreadServiceCommand::class)
        ->args([
            '$threadService' => new Reference(\App\TextAnalysis\Domain\Service\ThreadService::class)
        ])
        ->tag('console.command');

    $services->set(\App\TextAnalysis\Application\Command\TestThreadUpdateCommand::class)
        ->args([
            '$threadService' => new Reference(\App\TextAnalysis\Domain\Service\ThreadService::class)
        ])
        ->tag('console.command');

    // Serializer components
    $services->set(ObjectNormalizer::class)
        ->args([
            '$classMetadataFactory' => new Reference('serializer.mapping.class_metadata_factory'),
            '$propertyTypeExtractor' => new Reference('property_info.reflection_extractor'),
        ]);

    $services->set(ArrayDenormalizer::class);
    $services->set(DateTimeNormalizer::class);
    $services->set(JsonSerializableNormalizer::class);
    $services->set(JsonEncoder::class);
    $services->set(AnalysisMessageNormalizer::class)
        ->tag('serializer.normalizer');

    // Messenger serializer
    $services->set('messenger.transport.symfony_serializer', MessengerSerializer::class)
        ->factory([MessengerSerializer::class, 'create'])
        ->args([
            [
                new Reference(AnalysisMessageNormalizer::class),
                new Reference(ObjectNormalizer::class),
                new Reference(ArrayDenormalizer::class),
                new Reference(DateTimeNormalizer::class),
                new Reference(JsonSerializableNormalizer::class),
            ],
            [
                new Reference(JsonEncoder::class),
            ],
        ]);

    // Infrastructure
    $services->set('monolog.formatter.unicode_line', UnicodeLineFormatter::class)
        ->public();
};