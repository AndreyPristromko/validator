<?php

declare(strict_types=1);

namespace App\TextAnalysis\Infrastructure\Http;

interface ExternalHttpClientInterface
{
    /**
     * Send a POST request to the external API
     *
     * @param string $endpoint
     * @param array $options
     * @return array
     */
    public function post(string $endpoint, array $options = []): array;

    /**
     * Send a GET request to the external API
     *
     * @param string $endpoint
     * @param array $options
     * @return array
     */
    public function get(string $endpoint, array $options = []): array;
} 