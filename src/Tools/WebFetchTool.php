<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;
use AgentRs\Core\Error\ToolException;
use AgentRs\Support\HttpClient;

final class WebFetchTool implements ToolInterface
{
    public function __construct(
        private readonly HttpClient $http = new HttpClient(),
    ) {
    }

    public function name(): string
    {
        return 'web_fetch';
    }

    public function description(): string
    {
        return 'Fetch a URL and return the text body.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'url' => ['type' => 'string'],
                'max_chars' => ['type' => 'integer', 'default' => 4000],
            ],
            'required' => ['url'],
        ];
    }

    public function call(mixed $input): ToolOutput
    {
        $url = is_array($input) && is_string($input['url'] ?? null) ? $input['url'] : null;
        $maxChars = is_array($input) ? (int) ($input['max_chars'] ?? 4000) : 4000;

        if ($url === null) {
            throw new ToolException("Invalid tool input: missing 'url'");
        }

        $response = $this->http->request('GET', $url, ['Accept' => 'text/plain, text/html, application/json']);

        return ToolOutput::text(mb_substr($response->body, 0, $maxChars));
    }
}
