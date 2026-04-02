# agentrs-php

`agentrs-php` is the PHP 8.2+ port of the Rust `agentrs` SDK.

It preserves the same core SDK surface:

- provider-agnostic LLM abstractions
- built-in and custom tools
- pluggable memory backends
- agent loop strategies
- MCP integration
- multi-agent orchestration
- YAML runtime loading

## Architecture

```text
agentrsphp/
├── src/Core      # shared contracts, types, errors, streaming helpers
├── src/Llm       # provider implementations and registry
├── src/Tools     # tool registry, built-in tools, callable-tool adapter
├── src/Mcp       # MCP client and tool adapter
├── src/Memory    # memory backends
├── src/Agents    # agent builder and runner
├── src/Multi     # multi-agent orchestration
├── src/Config    # YAML runtime loader
├── examples/     # runnable PHP examples
└── tests/        # PHPUnit test suite
```

## Install

```bash
composer install
```

## Quick Start

```php
<?php declare(strict_types=1);

use AgentRs\Agents\Agent;
use AgentRs\Agents\LoopStrategy;
use AgentRs\Llm\OpenAiProvider;
use AgentRs\Tools\CalculatorTool;

require 'vendor/autoload.php';

$llm = OpenAiProvider::fromEnv()->model('gpt-4o-mini')->build();

$agent = Agent::builder()
    ->llm($llm)
    ->system('You are a concise assistant.')
    ->tool(new CalculatorTool())
    ->loopStrategy(LoopStrategy::react(4))
    ->build();

$output = $agent->run('What is 7 * (8 + 1)?');
echo $output->text . PHP_EOL;
```

## Providers

All providers implement `AgentRs\Core\LlmProviderInterface`.

### OpenAI

```php
$llm = AgentRs\Llm\OpenAiProvider::fromEnv()
    ->model('gpt-4o-mini')
    ->build();
```

### Azure OpenAI

```php
$llm = AgentRs\Llm\AzureOpenAiProvider::fromEnv()
    ->baseUrl('https://your-resource.openai.azure.com/openai/v1')
    ->model('gpt-4o')
    ->build();
```

### Anthropic

```php
$llm = AgentRs\Llm\AnthropicProvider::fromEnv()
    ->model('claude-3-5-sonnet-latest')
    ->build();
```

### Gemini

```php
$llm = AgentRs\Llm\GeminiProvider::fromEnv()
    ->model('gemini-2.0-flash')
    ->build();
```

### Ollama

```php
$llm = AgentRs\Llm\OllamaProvider::builder()
    ->baseUrl('http://localhost:11434/v1')
    ->model('llama3.2')
    ->build();
```

## Tools

Built-in tools:

- `CalculatorTool`
- `WebFetchTool`
- `WebSearchTool`
- `FileReadTool`
- `FileWriteTool`
- `BashTool`
- `PythonTool`

### Registering Tools

```php
use AgentRs\Tools\ToolRegistry;
use AgentRs\Tools\CalculatorTool;
use AgentRs\Tools\WebSearchTool;
use AgentRs\Tools\FileReadTool;

$tools = ToolRegistry::new()
    ->register(new CalculatorTool())
    ->register(new WebSearchTool())
    ->register(new FileReadTool('.'));
```

### Custom Tools

Rust `#[tool]` macros do not have a direct PHP equivalent.

Use `CallableTool` instead:

```php
use AgentRs\Tools\CallableTool;

$reverseText = new CallableTool(
    toolName: 'reverse_text',
    toolDescription: 'Reverse a string',
    schema: [
        'type' => 'object',
        'properties' => ['text' => ['type' => 'string']],
        'required' => ['text'],
    ],
    handler: static fn (array $input): string => implode('', array_reverse(mb_str_split($input['text']))),
);
```

## Memory Backends

```php
$memory = AgentRs\Memory\InMemoryMemory::new();
$memory = AgentRs\Memory\SlidingWindowMemory::new(12);
$memory = AgentRs\Memory\TokenAwareMemory::new(4000);
$memory = AgentRs\Memory\VectorMemory::new();
```

Optional Redis backend:

```php
$memory = AgentRs\Memory\RedisMemory::new('tcp://127.0.0.1:6379', 'session-1');
```

## Agent Loop Strategies

```php
use AgentRs\Agents\LoopStrategy;

LoopStrategy::react(8);
LoopStrategy::cot();
LoopStrategy::planAndExecute(6);
LoopStrategy::custom('Follow this custom instruction first.');
```

## Streaming

```php
$stream = $agent->streamRun('Say hello in five words');

foreach ($stream as $event) {
    if ($event->type === 'token') {
        echo $event->text;
    }
}
```

## MCP Integration

```php
use AgentRs\Mcp\WebMcpOptions;
use AgentRs\Tools\ToolRegistry;

$options = WebMcpOptions::new()
    ->apiKey('your-api-key')
    ->apiKeyHeader('X-Context7-API-Key')
    ->apiKeyPrefix('');

$tools = ToolRegistry::new()
    ->registerMcpHttpWithOptions('https://mcp.context7.com/mcp', $options);
```

## Multi-Agent Orchestration

```php
use AgentRs\Multi\MultiAgentOrchestrator;
use AgentRs\Multi\RoutingStrategy;

$orchestrator = MultiAgentOrchestrator::builder()
    ->addAgent('researcher', $researcher)
    ->addAgent('writer', $writer)
    ->routing(RoutingStrategy::sequential(['researcher', 'writer']))
    ->build();
```

## YAML Runtime Loading

```php
use AgentRs\Config\Loader;

$agent = Loader::loadAgentFromYaml('examples/configs/single-agent.yaml');
$runtime = Loader::loadRuntimeFromYaml('examples/configs/runtime-agent.yaml');
$orchestrator = Loader::loadMultiAgentFromYaml('examples/configs/multi-agent.yaml');
```

## Examples

Runnable examples:

php examples/simple_agent.php
php examples/tool_use.php
php examples/streaming.php
php examples/multi_agent.php
php examples/mcp_integration.php
php examples/yaml_single_agent.php
php examples/yaml_multi_agent.php
php examples/yaml_runtime.php

## Environment Variables

- `OPENAI_API_KEY`
- `OPENAI_BASE_URL`
- `OPENAI_MODEL`
- `AZURE_OPENAI_KEY`
- `AZURE_OPENAI_ENDPOINT`
- `AZURE_OPENAI_MODEL`
- `ANTHROPIC_API_KEY`
- `GEMINI_API_KEY`
- `CONTEXT7_API_KEY`

## Rust to PHP Notes

- Ownership, borrowing, and the borrow checker do not exist in PHP.
- `Arc<Mutex<T>>`, `Send`, `Sync`, and boxed async streams have no direct PHP equivalent.
- This port preserves functionality through interfaces, runtime composition, and `iterable`-based streaming.
- Proc macro custom tools are replaced with explicit runtime registration.

More detail: `docs/porting-notes.md`

## Run Tests

```bash
composer test
```
