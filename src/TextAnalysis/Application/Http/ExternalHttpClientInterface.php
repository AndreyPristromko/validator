<?php

declare(strict_types=1);

namespace App\TextAnalysis\Application\Http;

use Symfony\Contracts\HttpClient\ResponseInterface;

interface ExternalHttpClientInterface
{
    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     */
    public function request(
        string $method,
        string $endpoint,
        array $options = [],
        bool $waitForResponse = true
    ): array|ResponseInterface;

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     */
    public function get(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface;

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     */
    public function post(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface;

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     */
    public function put(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface;

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     */
    public function delete(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface;

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     */
    public function patch(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface;
} 