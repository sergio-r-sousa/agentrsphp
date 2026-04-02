<?php declare(strict_types=1);

use AgentRs\Agents\Agent;
use AgentRs\Llm\OpenAiProvider;
use AgentRs\Mcp\WebMcpOptions;
use AgentRs\Tools\CalculatorTool;
use AgentRs\Tools\ToolRegistry;
use Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$mcpOptions = WebMcpOptions::new();
$apiKey = $_ENV['CONTEXT7_API_KEY'] ?? '';
if (is_string($apiKey) && $apiKey !== '') {
    $mcpOptions = $mcpOptions
        ->apiKey($apiKey)
        ->apiKeyHeader('X-Context7-API-Key')
        ->apiKeyPrefix('');
}

$tools = ToolRegistry::new()
    ->register(new CalculatorTool())
    ->registerMcpHttpWithOptions('https://mcp.context7.com/mcp', $mcpOptions);

$agent = Agent::builder()
    ->llm(OpenAiProvider::fromEnv()->build())
    ->tools($tools)
    ->build();

$output = $agent->run('Use Context7 MCP to find Tokio documentation for spawning tasks.');
fwrite(STDOUT, $output->text . PHP_EOL);
