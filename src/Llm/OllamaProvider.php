<?php declare(strict_types=1);

namespace AgentRs\Llm;

use AgentRs\Core\CompletionRequest;
use AgentRs\Core\CompletionResponse;
use AgentRs\Core\LlmProviderInterface;

final class OllamaProvider implements LlmProviderInterface
{
    public function __construct(
        private readonly OpenAiProvider $inner,
    ) {
    }

    public static function builder(): OllamaBuilder
    {
        return new OllamaBuilder('llama3.2', 'http://localhost:11434/v1');
    }

    public static function new(string $model): self
    {
        return self::builder()->model($model)->build();
    }

    public function complete(CompletionRequest $request): CompletionResponse
    {
        return $this->inner->complete($request);
    }

    public function stream(CompletionRequest $request): iterable
    {
        return $this->inner->stream($request);
    }

    public function name(): string
    {
        return 'ollama';
    }
}
