<?php declare(strict_types=1);

namespace AgentRs\Core\Testing;

use AgentRs\Core\CompletionRequest;
use AgentRs\Core\CompletionResponse;
use AgentRs\Core\LlmProviderInterface;
use AgentRs\Core\StreamChunk;
use AgentRs\Core\Error\ProviderException;

final class MockLlmProvider implements LlmProviderInterface
{
    /**
     * @var list<CompletionResponse>
     */
    private array $responses;

    /**
     * @param list<CompletionResponse> $responses
     */
    public function __construct(
        private readonly string $providerName = 'mock',
        array $responses = [],
    ) {
        $this->responses = array_values($responses);
    }

    public static function new(): self
    {
        return new self();
    }

    /**
     * @param list<CompletionResponse> $responses
     */
    public static function withResponses(array $responses): self
    {
        return new self(responses: $responses);
    }

    /**
     * @param list<string> $texts
     */
    public static function withTextResponses(array $texts): self
    {
        return new self(
            responses: array_map(
                static fn (string $text): CompletionResponse => CompletionResponse::text($text),
                $texts,
            ),
        );
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public static function withToolCallSequence(string $toolName, array $arguments, string $finalText): self
    {
        return new self(responses: [
            CompletionResponse::toolCall($toolName, $arguments),
            CompletionResponse::text($finalText),
        ]);
    }

    public function pushResponse(CompletionResponse $response): void
    {
        $this->responses[] = $response;
    }

    public function complete(CompletionRequest $request): CompletionResponse
    {
        return $this->popResponse();
    }

    public function stream(CompletionRequest $request): iterable
    {
        $response = $this->popResponse();
        $text = $response->message->textContent();

        foreach (preg_split('/\s+/', trim($text)) ?: [] as $token) {
            if ($token === '') {
                continue;
            }

            yield new StreamChunk(delta: $token . ' ');
        }

        yield new StreamChunk(finishReason: $response->stopReason);
    }

    public function name(): string
    {
        return $this->providerName;
    }

    private function popResponse(): CompletionResponse
    {
        $response = array_shift($this->responses);

        if (!$response instanceof CompletionResponse) {
            throw new ProviderException('mock provider exhausted');
        }

        return $response;
    }
}
