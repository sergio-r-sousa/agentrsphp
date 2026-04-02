<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;
use AgentRs\Core\Error\ToolException;
use AgentRs\Support\HttpClient;

final class WebSearchTool implements ToolInterface
{
    public function __construct(
        private readonly HttpClient $http = new HttpClient(),
    ) {
    }

    public function name(): string
    {
        return 'web_search';
    }

    public function description(): string
    {
        return 'Search the web for current public information.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string'],
                'max_results' => ['type' => 'integer', 'default' => 5],
            ],
            'required' => ['query'],
        ];
    }

    public function call(mixed $input): ToolOutput
    {
        $query = is_array($input) && is_string($input['query'] ?? null) ? $input['query'] : null;
        $maxResults = is_array($input) ? (int) ($input['max_results'] ?? 5) : 5;

        if ($query === null) {
            throw new ToolException("Invalid tool input: missing 'query'");
        }

        $url = 'https://api.duckduckgo.com/?' . http_build_query([
            'q' => $query,
            'format' => 'json',
            'no_html' => '1',
        ]);

        $payload = $this->http->request('GET', $url, ['Accept' => 'application/json'], null, 120)->json();
        $lines = [];

        $abstractText = $payload['AbstractText'] ?? null;
        if (is_string($abstractText) && $abstractText !== '') {
            $lines[] = 'Summary: ' . $abstractText;
        }

        if (is_array($payload['RelatedTopics'] ?? null)) {
            foreach (array_slice($payload['RelatedTopics'], 0, $maxResults) as $item) {
                if (is_array($item) && is_string($item['Text'] ?? null)) {
                    $lines[] = '- ' . $item['Text'];
                }
            }
        }

        if ($lines === []) {
            $lines[] = sprintf("No instant answer results found for '%s'.", $query);
        }

        return ToolOutput::text(implode("\n", $lines));
    }
}
