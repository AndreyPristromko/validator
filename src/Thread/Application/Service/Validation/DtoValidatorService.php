<?php

namespace App\Thread\Application\Service\Validation;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Psr\Log\LoggerInterface;

class DtoValidatorService
{
    public function __construct(
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Validates a DTO and returns either validation errors as JsonResponse or null if validation passed
     *
     * @template T
     * @param class-string<T> $dtoClass Class name of the DTO
     * @param array $data Raw data to create DTO from
     * @return array{dto: ?T, response: ?JsonResponse} DTO instance and error response if any
     */
    public function validateDto(string $dtoClass, array $data): array
    {
        try {
            $dto = $dtoClass::fromArray($data);
            $violations = $this->validator->validate($dto);

            if (count($violations) === 0) {
                return ['dto' => $dto, 'response' => null];
            }

            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()] = $violation->getMessage();
            }

            $this->logger->error("Ошибка валидации для {$dtoClass}", [
                'errors' => $errors,
                'data' => $data,
                'dto_class' => $dtoClass
            ]);

            return [
                'dto' => null,
                'response' => new JsonResponse([
                    'status' => 'error',
                    'message' => 'Ошибка валидации',
                    'errors' => $errors
                ], 400)
            ];
        } catch (\Throwable $e) {
            $this->logger->error("Ошибка создания/валидации DTO для {$dtoClass}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $data,
                'dto_class' => $dtoClass
            ]);

            return [
                'dto' => null,
                'response' => new JsonResponse([
                    'status' => 'error',
                    'message' => 'Ошибка обработки данных запроса: ' . $e->getMessage()
                ], 400)
            ];
        }
    }
} 