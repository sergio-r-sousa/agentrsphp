<?php declare(strict_types=1);

namespace AgentRs\Llm;

final class OllamaBuilder
{
    public function __construct(
        private string $model,
        private string $baseUrl,
    ) {
    }

    public function model(string $model): self
    {
        $this->model = $model;
        return $this;
    }

    public function baseUrl(string $baseUrl): self
    {
        $this->baseUrl = $baseUrl;
        return $this;
    }

    public function build(): OllamaProvider
    {
        return new OllamaProvider(
            OpenAiProvider::builder()
                ->apiKey('ollama')
                ->baseUrl($this->baseUrl)
                ->model($this->model)
                ->build(),
        );
    }
}
