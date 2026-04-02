<?php declare(strict_types=1);

namespace AgentRs\Llm;

use AgentRs\Core\CompletionRequest;
use AgentRs\Core\CompletionResponse;
use AgentRs\Core\LlmProviderInterface;
use AgentRs\Core\Message;
use AgentRs\Core\Role;
use AgentRs\Core\StopReason;
use AgentRs\Core\StreamChunk;
use AgentRs\Core\Usage;
use AgentRs\Core\Error\ProviderException;
use AgentRs\Support\HttpClient;

final class GeminiProvider implements LlmProviderInterface
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly string $model,
    ) {
    }

    public static function fromEnv(): GeminiBuilder
    {
        return new GeminiBuilder(getenv('GEMINI_API_KEY') ?: null, 'https://generativelanguage.googleapis.com/v1beta/models', 'gemini-2.0-flash', new HttpClient());
    }

    public static function builder(): GeminiBuilder
    {
        return new GeminiBuilder(null, 'https://generativelanguage.googleapis.com/v1beta/models', 'gemini-2.0-flash', new HttpClient());
    }

    public function complete(CompletionRequest $request): CompletionResponse
    {
        $contents = [];
        if ($request->system !== null) {
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => 'System instruction: ' . $request->system]],
            ];
        }

        foreach ($request->messages as $message) {
            $contents[] = [
                'role' => $message->role === Role::Assistant ? 'model' : 'user',
                'parts' => [['text' => $message->textContent()]],
            ];
        }

        $model = $request->model !== '' ? $request->model : $this->model;
        $response = $this->http->postJson(
            sprintf('%s/%s:generateContent?key=%s', rtrim($this->baseUrl, '/'), $model, $this->apiKey),
            [
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => $request->temperature,
                    'maxOutputTokens' => $request->maxTokens,
                ],
            ],
        );

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw new ProviderException(sprintf('API error %d: %s', $response->statusCode, $response->body));
        }

        $payload = $response->json();
        $text = '';
        if (is_array($payload['candidates'][0]['content']['parts'] ?? null)) {
            foreach ($payload['candidates'][0]['content']['parts'] as $part) {
                if (is_array($part) && is_string($part['text'] ?? null)) {
                    $text .= $part['text'];
                }
            }
        }

        return new CompletionResponse(
            message: Message::assistant($text),
            stopReason: StopReason::stop(),
            usage: new Usage(),
            model: $request->model,
            raw: $payload,
        );
    }

    public function stream(CompletionRequest $request): iterable
    {
        throw new ProviderException('Unsupported provider feature: Gemini streaming is not yet implemented in this SDK scaffold');
    }

    public function name(): string
    {
        return 'gemini';
    }
}
