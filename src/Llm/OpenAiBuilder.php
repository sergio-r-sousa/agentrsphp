<?php declare(strict_types=1);

namespace AgentRs\Llm;

use AgentRs\Core\Error\ProviderException;
use AgentRs\Support\HttpClient;
use Dotenv\Dotenv;


final class OpenAiBuilder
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

    public function build(): OpenAiProvider
    {
        $dotenv = Dotenv::createImmutable(__DIR__ . '/../../');
        $dotenv->load();
        $this->apiKey = $_ENV['OPENAI_API_KEY'] ?? null;
        $this->baseUrl = $_ENV['OPENAI_BASE_URL'] ?? null;
        $this->model = $_ENV['OPENAI_MODEL'] ?? null;

        if ($this->apiKey === null || $this->apiKey === '') {
            throw new ProviderException('Missing API key - set OPENAI_API_KEY');
        }

        return new OpenAiProvider($this->http, $this->apiKey, $this->baseUrl, $this->model);
    }
}
