<?php declare(strict_types=1);

namespace AgentRs\Llm;

use AgentRs\Core\CompletionRequest;
use AgentRs\Core\CompletionResponse;
use AgentRs\Core\LlmProviderInterface;
use AgentRs\Core\Message;
use AgentRs\Core\Role;
use AgentRs\Core\StopReason;
use AgentRs\Core\StreamChunk;
use AgentRs\Core\ToolCall;
use AgentRs\Core\Usage;
use AgentRs\Core\Streaming;
use AgentRs\Core\Error\ProviderException;
use AgentRs\Support\HttpClient;

final class AnthropicProvider implements LlmProviderInterface
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly string $model,
    ) {
    }

    public static function fromEnv(): AnthropicBuilder
    {
        return new AnthropicBuilder(getenv('ANTHROPIC_API_KEY') ?: null, 'https://api.anthropic.com/v1', 'claude-3-5-sonnet-latest', new HttpClient());
    }

    public static function builder(): AnthropicBuilder
    {
        return new AnthropicBuilder(null, 'https://api.anthropic.com/v1', 'claude-3-5-sonnet-latest', new HttpClient());
    }

    public function complete(CompletionRequest $request): CompletionResponse
    {
        $messages = [];
        $system = $request->system ?? '';

        foreach ($request->messages as $message) {
            if ($message->role === Role::System) {
                $system .= ($system !== '' ? "\n" : '') . $message->textContent();
                continue;
            }

            $messages[] = [
                'role' => $message->role === Role::Assistant ? 'assistant' : 'user',
                'content' => [['type' => 'text', 'text' => $message->textContent()]],
            ];
        }

        $tools = null;
        if ($request->tools !== null) {
            $tools = array_map(static fn ($tool): array => [
                'name' => $tool->name,
                'description' => $tool->description,
                'input_schema' => $tool->schema,
            ], $request->tools);
        }

        $response = $this->http->postJson(
            rtrim($this->baseUrl, '/') . '/messages',
            [
                'model' => $request->model !== '' ? $request->model : $this->model,
                'messages' => $messages,
                'system' => $system,
                'max_tokens' => $request->maxTokens ?? 2048,
                'temperature' => $request->temperature,
                'tools' => $tools,
            ],
            [
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
            ],
        );

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw new ProviderException(sprintf('API error %d: %s', $response->statusCode, $response->body));
        }

        $payload = $response->json();
        $text = '';
        $toolCalls = [];

        if (is_array($payload['content'] ?? null)) {
            foreach ($payload['content'] as $item) {
                if (!is_array($item) || !is_string($item['type'] ?? null)) {
                    continue;
                }

                if ($item['type'] === 'text') {
                    $text .= (string) ($item['text'] ?? '');
                }

                if ($item['type'] === 'tool_use') {
                    $toolCalls[] = new ToolCall(
                        id: (string) ($item['id'] ?? ''),
                        name: (string) ($item['name'] ?? ''),
                        arguments: is_array($item['input'] ?? null) ? $item['input'] : [],
                    );
                }
            }
        }

        $message = new Message(
            role: Role::Assistant,
            content: \AgentRs\Core\MessageContent::text($text),
            toolCalls: $toolCalls === [] ? null : $toolCalls,
        );

        $usage = is_array($payload['usage'] ?? null) ? $payload['usage'] : [];
        $inputTokens = (int) ($usage['input_tokens'] ?? 0);
        $outputTokens = (int) ($usage['output_tokens'] ?? 0);

        return new CompletionResponse(
            message: $message,
            stopReason: isset($payload['stop_reason']) && is_string($payload['stop_reason'])
                ? Streaming::mapStopReason($payload['stop_reason'])
                : StopReason::stop(),
            usage: new Usage($inputTokens, $outputTokens, $inputTokens + $outputTokens),
            model: (string) ($payload['model'] ?? ''),
            raw: $payload,
        );
    }

    public function stream(CompletionRequest $request): iterable
    {
        throw new ProviderException('Unsupported provider feature: Anthropic streaming is not yet implemented in this SDK scaffold');
    }

    public function name(): string
    {
        return 'anthropic';
    }
}
