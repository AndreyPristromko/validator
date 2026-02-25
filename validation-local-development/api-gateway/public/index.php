<?php

declare(strict_types=1);

use DI\Container;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use Dotenv\Dotenv;

require __DIR__ . '/../vendor/autoload.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Load environment variables
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Create Container and configure dependencies
$container = new Container();
$container->set(PDO::class, function () {
    $pdo = new PDO(
        sprintf(
            "pgsql:host=%s;port=%s;dbname=%s",
            $_ENV['DB_HOST'],
            $_ENV['DB_PORT'],
            $_ENV['DB_NAME']
        ),
        $_ENV['DB_USER'],
        $_ENV['DB_PASSWORD'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Create messages table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS messages (
            id SERIAL PRIMARY KEY,
            data JSONB NOT NULL,
            created_at TIMESTAMP NOT NULL,
            is_validated BOOLEAN NOT NULL DEFAULT FALSE,
            validated_at TIMESTAMP NULL
        );

        -- Create function for notification
        CREATE OR REPLACE FUNCTION notify_messages() RETURNS trigger AS $$
        BEGIN
            PERFORM pg_notify('messages', NEW.id::text);
            RETURN NEW;
        END;
        $$ LANGUAGE plpgsql;

        -- Create trigger if not exists
        DROP TRIGGER IF EXISTS notify_trigger ON messages;
        CREATE TRIGGER notify_trigger
            AFTER INSERT ON messages
            FOR EACH ROW
            EXECUTE FUNCTION notify_messages();
    ");

    return $pdo;
});

AppFactory::setContainer($container);
$app = AppFactory::create();

// Add Error Middleware with custom error handler
$errorMiddleware = $app->addErrorMiddleware(true, true, true);
$errorHandler = $errorMiddleware->getDefaultErrorHandler();
$errorHandler->forceContentType('application/json');

// Add routes
$app->post('/send', function (Request $request, Response $response) use ($container): Response {
    try {
        $body = $request->getBody()->getContents();
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        
        /** @var PDO $pdo */
        $pdo = $container->get(PDO::class);
        
        $stmt = $pdo->prepare("
            INSERT INTO messages (data, created_at, is_validated, validated_at)
            VALUES (:data, NOW(), :is_validated, NULL)
        ");
        
        $stmt->bindValue(':data', json_encode($data, JSON_THROW_ON_ERROR), PDO::PARAM_STR);
        $stmt->bindValue(':is_validated', false, PDO::PARAM_BOOL);
        $stmt->execute();
        $id = $pdo->lastInsertId();
        
        $responseData = [
            'status' => 'success',
            'data' => [
                'id' => $id,
                'message' => 'Message successfully queued'
            ]
        ];
        
        $response->getBody()->write(json_encode($responseData, JSON_THROW_ON_ERROR));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(201);
            
    } catch (\JsonException $e) {
        return handleError($response, 'Invalid JSON format', 400);
    } catch (\PDOException $e) {
        return handleError($response, 'Database error occurred: ' . $e->getMessage(), 500);
    } catch (\Throwable $e) {
        return handleError($response, 'Internal server error', 500);
    }
});

/**
 * Helper function to handle errors consistently
 */
function handleError(Response $response, string $message, int $status): Response
{
    $response->getBody()->write(json_encode([
        'status' => 'error',
        'error' => [
            'message' => $message,
            'code' => $status
        ]
    ]));
    
    return $response
        ->withHeader('Content-Type', 'application/json')
        ->withStatus($status);
}

$app->run(); 