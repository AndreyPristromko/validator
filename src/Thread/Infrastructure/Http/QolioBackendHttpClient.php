<?php

namespace App\Thread\Infrastructure\Http;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class QolioBackendHttpClient extends SymfonyExternalHttpClient
{
    private string $defaultBaseUrl;

    public function __construct(
        HttpClientInterface $httpClient,
        string $defaultBaseUrl,
        array $defaultHeaders = [],
        array $defaultOptions = []
    ) {
        $this->defaultBaseUrl = $defaultBaseUrl;
        parent::__construct($httpClient, $defaultBaseUrl, $defaultHeaders, $defaultOptions);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>|ResponseInterface
     */
    public function request(
        string $method,
        string $endpoint,
        array $options = [],
        bool $waitForResponse = true
    ): array|ResponseInterface {
        // Приоритет: сначала из source_metadata.backend_url, иначе дефолт
        $baseUrl = $this->defaultBaseUrl;
        if (isset($options['source_metadata']['backend_url']) && $options['source_metadata']['backend_url']) {
            $baseUrl = $options['source_metadata']['backend_url'];
        }
        $finalEndpoint = preg_match('#^https?://#', $endpoint)
            ? $endpoint
            : rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/');
        return parent::request($method, $finalEndpoint, $options, $waitForResponse);
    }
}
