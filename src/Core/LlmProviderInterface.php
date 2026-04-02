<?php declare(strict_types=1);

namespace AgentRs\Core;

interface LlmProviderInterface
{
    public function complete(CompletionRequest $request): CompletionResponse;

    /**
     * // NOTE: comportamento adaptado - em Rust: BoxStream<Result<StreamChunk>>
     *
     * @return iterable<StreamChunk>
     */
    public function stream(CompletionRequest $request): iterable;

    public function name(): string;
}
