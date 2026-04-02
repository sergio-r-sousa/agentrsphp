<?php declare(strict_types=1);

namespace AgentRs\Mcp;

use AgentRs\Core\Error\McpException;
use AgentRs\Support\HttpClient;
use AgentRs\Support\ProcessRunner;

final class McpClient
{
    private const MCP_PROTOCOL_VERSION = '2025-03-26';

    private ?string $sessionId = null;
    private int $nextId = 1;

    private function __construct(
        private readonly ?string $command,
        private readonly ?string $endpoint,
        private readonly WebMcpOptions $options,
        private readonly HttpClient $http,
        private readonly ProcessRunner $processRunner,
    ) {
    }

    public static function spawn(string $command): self
    {
        $client = new self($command, null, WebMcpOptions::new(), new HttpClient(), new ProcessRunner());
        $client->initialize();

        return $client;
    }

    public static function connect(string $endpoint): self
    {
        return self::connectWithOptions($endpoint, WebMcpOptions::new());
    }

    public static function connectWithHeaders(string $endpoint, array $headers): self
    {
        return self::connectWithOptions($endpoint, WebMcpOptions::new()->headers($headers));
    }

    public static function connectWithApiKey(string $endpoint, string $apiKey): self
    {
        return self::connectWithOptions($endpoint, WebMcpOptions::new()->apiKey($apiKey));
    }

    public static function connectWithOptions(string $endpoint, WebMcpOptions $options): self
    {
        $client = new self(null, $endpoint, $options, new HttpClient(), new ProcessRunner());
        $client->initialize();

        return $client;
    }

    /**
     * @return list<\AgentRs\Core\ToolInterface>
     */
    public static function spawnTools(string $command): array
    {
        $client = self::spawn($command);

        return array_map(static fn (McpTool $tool): McpToolAdapter => new McpToolAdapter($client, $tool), $client->listTools());
    }

    /**
     * @return list<\AgentRs\Core\ToolInterface>
     */
    public static function connectTools(string $endpoint): array
    {
        return self::connectToolsWithOptions($endpoint, WebMcpOptions::new());
    }

    /**
     * @return list<\AgentRs\Core\ToolInterface>
     */
    public static function connectToolsWithOptions(string $endpoint, WebMcpOptions $options): array
    {
        $client = self::connectWithOptions($endpoint, $options);

        return array_map(static fn (McpTool $tool): McpToolAdapter => new McpToolAdapter($client, $tool), $client->listTools());
    }

    public function listTools(): array
    {
        $result = $this->request('tools/list');
        $items = is_array($result['tools'] ?? null) ? $result['tools'] : [];
        $tools = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $tools[] = new McpTool(
                name: (string) ($item['name'] ?? ''),
                description: (string) ($item['description'] ?? ''),
                inputSchema: is_array($item['input_schema'] ?? $item['inputSchema'] ?? null) ? ($item['input_schema'] ?? $item['inputSchema']) : [],
            );
        }

        return $tools;
    }

    public function callTool(string $name, array $arguments): McpCallToolResult
    {
        $result = $this->request('tools/call', [
            'name' => $name,
            'arguments' => $arguments,
        ]);

        return new McpCallToolResult(
            content: is_array($result['content'] ?? null) ? $result['content'] : [],
            isError: (bool) ($result['is_error'] ?? false),
        );
    }

    private function initialize(): void
    {
        $this->request('initialize', [
            'protocolVersion' => self::MCP_PROTOCOL_VERSION,
            'capabilities' => new \stdClass(),
            'clientInfo' => [
                'name' => 'agentrs-php',
                'version' => '0.1.0',
            ],
        ]);

        $this->notify('notifications/initialized');
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $method, ?array $params = null): array
    {
        $message = new McpMessage(
            id: $this->nextId++,
            method: $method,
            params: $params === [] ? null : $params,
        );

        if ($this->endpoint !== null) {
            return $this->requestHttp($message);
        }

        return $this->requestStdio($message);
    }

    private function notify(string $method, array $params = []): void
    {
        $message = new McpMessage(
            id: null,
            method: $method,
            params: $params === [] ? null : $params,
        );

        if ($this->endpoint !== null) {
            $this->notifyHttp($message);
            return;
        }

        $this->notifyStdio($message);
    }

    /**
     * @return array<string, mixed>
     */
    private function requestHttp(McpMessage $message): array
    {
        $headers = array_merge([
            'Accept' => 'application/json, text/event-stream',
            'Content-Type' => 'application/json',
            'MCP-Protocol-Version' => self::MCP_PROTOCOL_VERSION,
        ], $this->options->headers);

        if ($this->sessionId !== null) {
            $headers['Mcp-Session-Id'] = $this->sessionId;
        }

        if ($this->options->apiKey !== null) {
            $headers[$this->options->apiKeyHeader] = $this->options->apiKeyPrefix . $this->options->apiKey;
        }

        $response = $this->http->postJson($this->endpoint ?? '', $message->toArray(), $headers, 120);
        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw new McpException(sprintf('MCP response error: %s', $response->body));
        }

        $sessionId = $response->header('mcp-session-id');
        if ($sessionId !== null) {
            $this->sessionId = $sessionId;
        }

        $contentType = $response->header('content-type') ?? 'application/json';
        if (str_contains($contentType, 'text/event-stream')) {
            foreach (preg_split("/(\r\n\r\n|\n\n)/", $response->body) ?: [] as $frame) {
                $frame = trim($frame);
                if ($frame === '' || !str_starts_with($frame, 'data:')) {
                    continue;
                }

                $payload = trim(substr($frame, 5));
                if ($payload === '') {
                    continue;
                }

                $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($decoded) && ($decoded['id'] ?? null) === $message->id) {
                    return is_array($decoded['result'] ?? null) ? $decoded['result'] : [];
                }
            }

            throw new McpException('MCP protocol error: missing SSE response payload');
        }

        $decoded = $response->json();
        if (is_array($decoded['error'] ?? null)) {
            throw new McpException('MCP response error: ' . ((string) ($decoded['error']['message'] ?? 'unknown error')));
        }

        return is_array($decoded['result'] ?? null) ? $decoded['result'] : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function requestStdio(McpMessage $message): array
    {
        if ($this->command === null) {
            throw new McpException('Invalid MCP command');
        }

        $result = $this->processRunner->runShell($this->command . ' ' . escapeshellarg(json_encode($message->toArray(), JSON_THROW_ON_ERROR)));
        $output = trim($result->stdout);
        if ($output === '') {
            throw new McpException('MCP protocol error: empty stdio response');
        }

        $lines = preg_split("/(\r\n|\n|\r)/", $output) ?: [];
        $decoded = json_decode((string) end($lines), true, 512, JSON_THROW_ON_ERROR);
        if (is_array($decoded['error'] ?? null)) {
            throw new McpException('MCP response error: ' . ((string) ($decoded['error']['message'] ?? 'unknown error')));
        }

        return is_array($decoded['result'] ?? null) ? $decoded['result'] : [];
    }

    private function notifyHttp(McpMessage $message): void
    {
        $headers = array_merge([
            'Accept' => 'application/json, text/event-stream',
            'Content-Type' => 'application/json',
            'MCP-Protocol-Version' => self::MCP_PROTOCOL_VERSION,
        ], $this->options->headers);

        if ($this->sessionId !== null) {
            $headers['Mcp-Session-Id'] = $this->sessionId;
        }

        if ($this->options->apiKey !== null) {
            $headers[$this->options->apiKeyHeader] = $this->options->apiKeyPrefix . $this->options->apiKey;
        }

        $response = $this->http->postJson($this->endpoint ?? '', $message->toArray(), $headers, 120);
        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw new McpException(sprintf('MCP response error: %s', $response->body));
        }
    }

    private function notifyStdio(McpMessage $message): void
    {
        if ($this->command === null) {
            throw new McpException('Invalid MCP command');
        }

        $this->processRunner->runShell($this->command . ' ' . escapeshellarg(json_encode($message->toArray(), JSON_THROW_ON_ERROR)));
    }
}
