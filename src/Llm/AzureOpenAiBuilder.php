<?php declare(strict_types=1);

namespace AgentRs\Llm;

use AgentRs\Core\Error\ProviderException;
use AgentRs\Support\HttpClient;

final class AzureOpenAiBuilder
{
    public function __construct(
        private ?string $apiKey,
        private string $baseUrl,
        private string $model,
        private HttpClient $http,
    ) {
    }

    public function apiKey(string $apiKey): self
    {
        $this->apiKey = $apiKey;

        return $this;
    }

    public function baseUrl(string $baseUrl): self
    {
        $this->baseUrl = $baseUrl;

        return $this;
    }

    public function model(string $model): self
    {
        $this->model = $model;

        return $this;
    }

    public function client(HttpClient $http): self
    {
        $this->http = $http;

        return $this;
    }

    public function build(): AzureOpenAiProvider
    {
        if ($this->apiKey === null || $this->apiKey === '') {
            throw new ProviderException('Missing API key - set AZURE_OPENAI_KEY');
        }

        return new AzureOpenAiProvider($this->http, $this->apiKey, $this->baseUrl, $this->model);
    }
}
