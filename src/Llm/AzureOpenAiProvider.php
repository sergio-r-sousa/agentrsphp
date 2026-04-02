<?php declare(strict_types=1);

namespace AgentRs\Llm;

use AgentRs\Core\CompletionRequest;
use AgentRs\Support\HttpClient;

final class AzureOpenAiProvider extends OpenAiProvider
{
    public static function fromEnv(): AzureOpenAiBuilder
    {
        return new AzureOpenAiBuilder(
            apiKey: getenv('AZURE_OPENAI_KEY') ?: null,
            baseUrl: getenv('AZURE_OPENAI_ENDPOINT') ?: 'https://api.azureopenai.com/v1',
            model: getenv('AZURE_OPENAI_MODEL') ?: 'gpt-4o-mini',
            http: new HttpClient(),
        );
    }

    public static function builder(): AzureOpenAiBuilder
    {
        return new AzureOpenAiBuilder(null, 'https://api.azureopenai.com/v1', 'gpt-4o-mini', new HttpClient());
    }

    public function name(): string
    {
        return 'azureopenai';
    }

    protected function requestBody(CompletionRequest $request, bool $stream): array
    {
        $body = parent::requestBody($request, $stream);
        $body['temperature'] = 1.0;
        $body['max_completion_tokens'] = $request->maxTokens;
        unset($body['max_tokens']);

        return $body;
    }
}
