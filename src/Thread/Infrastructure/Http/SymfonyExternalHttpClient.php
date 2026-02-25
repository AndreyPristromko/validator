<?php

declare(strict_types=1);

namespace App\Thread\Infrastructure\Http;

use App\TextAnalysis\Application\Http\ExternalHttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class SymfonyExternalHttpClient implements ExternalHttpClientInterface
{
    private array $defaultOptions = [];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl = '',
        array $defaultHeaders = [],
        array $defaultOptions = []
    ) {
        $this->defaultOptions = array_merge([
            'headers' => $defaultHeaders,
            'timeout' => 30,
        ], $defaultOptions);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     *
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function request(
        string $method,
        string $endpoint,
        array $options = [],
        bool $waitForResponse = true
    ): array|ResponseInterface {
        // Если endpoint начинается с http:// или https://, используем как есть
        $url = preg_match('#^https?://#', $endpoint) ? $endpoint : rtrim($this->baseUrl, '/') . '/' . ltrim($endpoint, '/');
        $mergedOptions = array_merge_recursive($this->defaultOptions, $options);

        $response = $this->httpClient->request($method, $url, $mergedOptions);

        if (!$waitForResponse) {
            return $response;
        }

        try {
            return $response->toArray();
        } catch (DecodingExceptionInterface $e) {
            // Если ответ не JSON, возвращаем как массив с контентом и статусом
            return [
                'status_code' => $response->getStatusCode(),
                'content' => $response->getContent(),
                'headers' => $response->getHeaders()
            ];
        }
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     *
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function get(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface
    {
        return $this->request('GET', $endpoint, $options, $waitForResponse);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     *
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function post(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface
    {
        return $this->request('POST', $endpoint, $options, $waitForResponse);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     *
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function put(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface
    {
        return $this->request('PUT', $endpoint, $options, $waitForResponse);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     *
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function delete(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface
    {
        return $this->request('DELETE', $endpoint, $options, $waitForResponse);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     *
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ClientExceptionInterface
     * @throws DecodingExceptionInterface
     */
    public function patch(string $endpoint, array $options = [], bool $waitForResponse = true): array|ResponseInterface
    {
        return $this->request('PATCH', $endpoint, $options, $waitForResponse);
    }
} 