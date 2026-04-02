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
use AgentRs\Core\ToolDefinition;
use AgentRs\Core\Usage;
use AgentRs\Core\Streaming;
use AgentRs\Core\Error\ProviderException;
use AgentRs\Support\HttpClient;

final class OpenAiProvider implements LlmProviderInterface
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly string $model,
    ) {
    }

    public static function fromEnv(): OpenAiBuilder
    {
        return new OpenAiBuilder(
            apiKey: $_ENV["OPENAI_API_KEY"] ?? getenv('OPENAI_API_KEY') ?: '',
            baseUrl: $_ENV["OPENAI_BASE_URL"] ?? getenv('OPENAI_BASE_URL') ?: 'https://api.openai.com/v1',
            model: $_ENV["OPENAI_MODEL"] ?? getenv('OPENAI_MODEL') ?: 'gpt-4o-mini',
            http: new HttpClient(),
        );
    }

    public static function builder(): OpenAiBuilder
    {
        return new OpenAiBuilder(null, 'https://api.openai.com/v1', 'gpt-4o-mini', new HttpClient());
    }

    public function complete(CompletionRequest $request): CompletionResponse
    {
        $response = $this->send($request, false);

        return self::mapOpenAiResponse($response->json());
    }

    public function stream(CompletionRequest $request): iterable
    {
        $response = $this->send($request, true);

        foreach (preg_split("/(\r\n\r\n|\n\n)/", $response->body) ?: [] as $frame) {
            $frame = trim($frame);
            if ($frame === '') {
                continue;
            }

            $parsed = Streaming::parseSseChunk($frame);
            if ($parsed instanceof StreamChunk) {
                yield $parsed;
            }
        }
    }

    public function name(): string
    {
        return 'openai';
    }

    protected function requestBody(CompletionRequest $request, bool $stream): array
    {
        $messages = array_map([$this, 'mapOpenAiMessage'], $request->messages);
        if ($request->system !== null) {
            array_unshift($messages, ['role' => 'system', 'content' => $request->system]);
        }

        $body = [
            'model' => $request->model !== '' ? $request->model : $this->model,
            'messages' => $messages,
            'temperature' => $request->temperature,
            'max_tokens' => $request->maxTokens,
            'stream' => $stream,
        ];

        if ($request->tools !== null) {
            $body['tools'] = array_map([$this, 'mapOpenAiTool'], $request->tools);
        }

        foreach ($request->extra as $key => $value) {
            $body[$key] = $value;
        }

        return $body;
    }

    protected function send(CompletionRequest $request, bool $stream): \AgentRs\Support\HttpResponse
    {
        $response = $this->http->postJson(
            rtrim($this->baseUrl, '/') . '/chat/completions',
            $this->requestBody($request, $stream),
            [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Accept' => $stream ? 'text/event-stream' : 'application/json',
            ],
            120,
        );

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw new ProviderException(sprintf('API error %d: %s', $response->statusCode, $response->body));
        }

        return $response;
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected static function mapOpenAiResponse(array $payload): CompletionResponse
    {
        $choice = is_array($payload['choices'][0] ?? null) ? $payload['choices'][0] : null;
        if ($choice === null) {
            throw new ProviderException('Invalid provider response: missing choices');
        }

        $messageValue = is_array($choice['message'] ?? null) ? $choice['message'] : null;
        if ($messageValue === null) {
            throw new ProviderException('Invalid provider response: missing message');
        }

        $toolCalls = null;
        if (is_array($messageValue['tool_calls'] ?? null)) {
            $toolCalls = [];
            foreach ($messageValue['tool_calls'] as $call) {
                if (!is_array($call)) {
                    continue;
                }

                $function = is_array($call['function'] ?? null) ? $call['function'] : [];
                $arguments = $function['arguments'] ?? '{}';
                $decodedArguments = json_decode(is_string($arguments) ? $arguments : '{}', true);
                $toolCalls[] = new ToolCall(
                    id: (string) ($call['id'] ?? ''),
                    name: (string) ($function['name'] ?? ''),
                    arguments: is_array($decodedArguments) ? $decodedArguments : [],
                );
            }

            if ($toolCalls === []) {
                $toolCalls = null;
            }
        }

        $message = new Message(
            role: Role::Assistant,
            content: \AgentRs\Core\MessageContent::text((string) ($messageValue['content'] ?? '')),
            toolCalls: $toolCalls,
        );

        $usage = is_array($payload['usage'] ?? null) ? $payload['usage'] : [];

        return new CompletionResponse(
            message: $message,
            stopReason: isset($choice['finish_reason']) && is_string($choice['finish_reason'])
                ? Streaming::mapStopReason($choice['finish_reason'])
                : StopReason::stop(),
            usage: new Usage(
                inputTokens: (int) ($usage['prompt_tokens'] ?? 0),
                outputTokens: (int) ($usage['completion_tokens'] ?? 0),
                totalTokens: (int) ($usage['total_tokens'] ?? 0),
            ),
            model: (string) ($payload['model'] ?? ''),
            raw: $payload,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapOpenAiMessage(Message $message): array
    {
        $value = [
            'role' => $message->role->value,
            'content' => $message->textContent(),
        ];

        if ($message->toolCalls !== null) {
            $value['tool_calls'] = array_map([$this, 'mapOpenAiToolCall'], $message->toolCalls);
        }

        if ($message->toolCallId !== null) {
            $value['tool_call_id'] = $message->toolCallId;
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapOpenAiTool(ToolDefinition $tool): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $tool->name,
                'description' => $tool->description,
                'parameters' => $tool->schema,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapOpenAiToolCall(ToolCall $toolCall): array
    {
        return [
            'id' => $toolCall->id,
            'type' => 'function',
            'function' => [
                'name' => $toolCall->name,
                'arguments' => json_encode($toolCall->arguments, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ],
        ];
    }
}
