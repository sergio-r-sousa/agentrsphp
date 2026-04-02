<?php declare(strict_types=1);

namespace AgentRs\Config;

use AgentRs\Agents\Agent;
use AgentRs\Agents\AgentBuilder;
use AgentRs\Agents\LoopStrategy;
use AgentRs\Core\AgentInterface;
use AgentRs\Core\LlmProviderInterface;
use AgentRs\Core\MemoryInterface;
use AgentRs\Core\Error\InvalidConfigurationException;
use AgentRs\Llm\AnthropicProvider;
use AgentRs\Llm\AzureOpenAiProvider;
use AgentRs\Llm\GeminiProvider;
use AgentRs\Llm\OllamaProvider;
use AgentRs\Llm\OpenAiProvider;
use AgentRs\Memory\InMemoryMemory;
use AgentRs\Memory\SlidingWindowMemory;
use AgentRs\Memory\TokenAwareMemory;
use AgentRs\Memory\VectorMemory;
use AgentRs\Multi\MultiAgentOrchestrator;
use AgentRs\Multi\RoutingStrategy;
use AgentRs\Tools\CalculatorTool;
use AgentRs\Tools\FileReadTool;
use AgentRs\Tools\FileWriteTool;
use AgentRs\Tools\ToolRegistry;
use AgentRs\Tools\WebFetchTool;
use AgentRs\Tools\WebSearchTool;
use Symfony\Component\Yaml\Yaml;

final class Loader
{
    public static function loadRuntimeFromYaml(string $path): ConfiguredRuntime
    {
        return self::loadRuntimeFromYamlStr((string) file_get_contents($path));
    }

    public static function loadRuntimeFromYamlStr(string $yaml): ConfiguredRuntime
    {
        $config = Yaml::parse($yaml);
        if (!is_array($config) || !is_string($config['kind'] ?? null)) {
            throw new InvalidConfigurationException('Invalid configuration: missing runtime kind');
        }

        return match ($config['kind']) {
            'agent' => ConfiguredRuntime::agent(self::buildAgent($config)),
            'multi_agent' => ConfiguredRuntime::multi(self::buildMultiAgent($config)),
            default => throw new InvalidConfigurationException('Invalid configuration: unsupported runtime kind'),
        };
    }

    public static function loadAgentFromYaml(string $path): AgentInterface
    {
        return self::loadAgentFromYamlStr((string) file_get_contents($path));
    }

    public static function loadAgentFromYamlStr(string $yaml): AgentInterface
    {
        $config = Yaml::parse($yaml);
        if (!is_array($config)) {
            throw new InvalidConfigurationException('Invalid configuration: YAML must decode to an object');
        }

        return self::buildAgent($config);
    }

    public static function loadMultiAgentFromYaml(string $path): MultiAgentOrchestrator
    {
        return self::loadMultiAgentFromYamlStr((string) file_get_contents($path));
    }

    public static function loadMultiAgentFromYamlStr(string $yaml): MultiAgentOrchestrator
    {
        $config = Yaml::parse($yaml);
        if (!is_array($config)) {
            throw new InvalidConfigurationException('Invalid configuration: YAML must decode to an object');
        }

        return self::buildMultiAgent($config);
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function buildAgent(array $config): AgentInterface
    {
        $builder = Agent::builder()
            ->llm(self::buildLlm(self::requireArray($config, 'llm')))
            ->tools(self::buildTools(self::optionalArrayList($config, 'tools')));

        if (isset($config['system']) && is_string($config['system'])) {
            $builder = $builder->system($config['system']);
        }

        $builder = $builder->memory(self::buildMemory(self::optionalArray($config, 'memory')));

        if (isset($config['model']) && is_string($config['model'])) {
            $builder = $builder->model($config['model']);
        }

        if (isset($config['temperature'])) {
            $builder = $builder->temperature((float) $config['temperature']);
        }

        if (isset($config['max_tokens'])) {
            $builder = $builder->maxTokens((int) $config['max_tokens']);
        }

        if (isset($config['max_steps'])) {
            $builder = $builder->maxSteps((int) $config['max_steps']);
        }

        $builder = $builder->loopStrategy(self::buildLoopStrategy(self::optionalArray($config, 'loop_strategy')));

        return $builder->build();
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function buildMultiAgent(array $config): MultiAgentOrchestrator
    {
        $builder = MultiAgentOrchestrator::builder();
        $defaultOrder = [];

        foreach (self::requireArrayList($config, 'agents') as $agentConfig) {
            if (!is_array($agentConfig) || !is_string($agentConfig['name'] ?? null)) {
                throw new InvalidConfigurationException('Invalid configuration: multi-agent entry requires a name');
            }

            $defaultOrder[] = $agentConfig['name'];
            $builder = $builder->addAgentBoxed($agentConfig['name'], self::buildAgent($agentConfig));
        }

        return $builder
            ->routing(self::buildRoutingStrategy(self::optionalArray($config, 'routing'), $defaultOrder))
            ->build();
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function buildLlm(array $config): LlmProviderInterface
    {
        $provider = (string) ($config['provider'] ?? '');

        return match ($provider) {
            'open_ai' => self::buildOpenAiProvider($config),
            'azure_open_ai' => self::buildAzureOpenAiProvider($config),
            'anthropic' => self::buildAnthropicProvider($config),
            'gemini' => self::buildGeminiProvider($config),
            'ollama' => self::buildOllamaProvider($config),
            default => throw new InvalidConfigurationException('Invalid configuration: unsupported LLM provider'),
        };
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function buildOpenAiProvider(array $config): LlmProviderInterface
    {
        $builder = OpenAiProvider::fromEnv();
        if (is_string($config['api_key'] ?? null)) {
            $builder->apiKey($config['api_key']);
        }
        if (is_string($config['base_url'] ?? null)) {
            $builder->baseUrl($config['base_url']);
        }
        if (is_string($config['model'] ?? null)) {
            $builder->model($config['model']);
        }

        return $builder->build();
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function buildAzureOpenAiProvider(array $config): LlmProviderInterface
    {
        $builder = AzureOpenAiProvider::fromEnv();
        if (is_string($config['api_key'] ?? null)) {
            $builder->apiKey($config['api_key']);
        }
        if (is_string($config['base_url'] ?? null)) {
            $builder->baseUrl($config['base_url']);
        }
        if (is_string($config['model'] ?? null)) {
            $builder->model($config['model']);
        }

        return $builder->build();
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function buildAnthropicProvider(array $config): LlmProviderInterface
    {
        $builder = AnthropicProvider::fromEnv();
        if (is_string($config['api_key'] ?? null)) {
            $builder->apiKey($config['api_key']);
        }
        if (is_string($config['base_url'] ?? null)) {
            $builder->baseUrl($config['base_url']);
        }
        if (is_string($config['model'] ?? null)) {
            $builder->model($config['model']);
        }

        return $builder->build();
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function buildGeminiProvider(array $config): LlmProviderInterface
    {
        $builder = GeminiProvider::fromEnv();
        if (is_string($config['api_key'] ?? null)) {
            $builder->apiKey($config['api_key']);
        }
        if (is_string($config['base_url'] ?? null)) {
            $builder->baseUrl($config['base_url']);
        }
        if (is_string($config['model'] ?? null)) {
            $builder->model($config['model']);
        }

        return $builder->build();
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function buildOllamaProvider(array $config): LlmProviderInterface
    {
        $builder = OllamaProvider::builder();
        if (is_string($config['base_url'] ?? null)) {
            $builder->baseUrl($config['base_url']);
        }
        if (is_string($config['model'] ?? null)) {
            $builder->model($config['model']);
        }

        return $builder->build();
    }

    /**
     * @param list<array<string, mixed>> $configs
     */
    private static function buildTools(array $configs): ToolRegistry
    {
        $registry = ToolRegistry::new();

        foreach ($configs as $config) {
            if (!is_array($config) || !is_string($config['type'] ?? null)) {
                throw new InvalidConfigurationException('Invalid configuration: tool entries require a type');
            }

            $registry = match ($config['type']) {
                'calculator' => $registry->register(new CalculatorTool()),
                'web_fetch' => $registry->register(new WebFetchTool()),
                'web_search' => $registry->register(new WebSearchTool()),
                'file_read' => $registry->register(new FileReadTool(is_string($config['root'] ?? null) ? $config['root'] : null)),
                'file_write' => $registry->register(new FileWriteTool(is_string($config['root'] ?? null) ? $config['root'] : null)),
                'mcp' => self::registerMcpTool($registry, $config),
                default => throw new InvalidConfigurationException('Invalid configuration: unsupported tool type'),
            };
        }

        return $registry;
    }

    /**
     * @param array<string, mixed>|null $config
     */
    private static function buildMemory(?array $config): MemoryInterface
    {
        if ($config === null) {
            return InMemoryMemory::new();
        }

        return match ((string) ($config['type'] ?? 'in_memory')) {
            'in_memory' => InMemoryMemory::new(),
            'sliding_window' => SlidingWindowMemory::new((int) ($config['window_size'] ?? 8)),
            'token_aware' => TokenAwareMemory::new((int) ($config['max_tokens'] ?? 1000)),
            'vector' => VectorMemory::new(),
            default => throw new InvalidConfigurationException('Invalid configuration: unsupported memory backend'),
        };
    }

    /**
     * @param array<string, mixed>|null $config
     */
    private static function buildLoopStrategy(?array $config): LoopStrategy
    {
        if ($config === null) {
            return LoopStrategy::react();
        }

        return match ((string) ($config['type'] ?? 're_act')) {
            're_act' => LoopStrategy::react((int) ($config['max_steps'] ?? 8)),
            'chain_of_thought' => LoopStrategy::cot(),
            'plan_and_execute' => LoopStrategy::planAndExecute((int) ($config['max_steps'] ?? 8)),
            'custom' => LoopStrategy::custom((string) ($config['instruction'] ?? '')),
            default => throw new InvalidConfigurationException('Invalid configuration: unsupported loop strategy'),
        };
    }

    /**
     * @param array<string, mixed>|null $config
     * @param list<string> $defaultOrder
     */
    private static function buildRoutingStrategy(?array $config, array $defaultOrder): RoutingStrategy
    {
        if ($config === null) {
            return RoutingStrategy::sequential($defaultOrder);
        }

        return match ((string) ($config['type'] ?? 'sequential')) {
            'sequential' => RoutingStrategy::sequential(self::optionalStringList($config, 'order') ?? $defaultOrder),
            'parallel' => RoutingStrategy::parallel(self::requireStringList($config, 'agents')),
            default => throw new InvalidConfigurationException('Invalid configuration: unsupported routing strategy'),
        };
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function registerMcpTool(ToolRegistry $registry, array $config): ToolRegistry
    {
        $target = (string) ($config['target'] ?? '');
        if ($target === '') {
            throw new InvalidConfigurationException('Invalid configuration: MCP tool target is required');
        }

        if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
            $options = \AgentRs\Mcp\WebMcpOptions::new();

            if (is_array($config['headers'] ?? null)) {
                $options = $options->headers($config['headers']);
            }
            if (is_string($config['api_key'] ?? null)) {
                $options = $options->apiKey($config['api_key']);
            }
            if (is_string($config['api_key_header'] ?? null)) {
                $options = $options->apiKeyHeader($config['api_key_header']);
            }
            if (array_key_exists('api_key_prefix', $config) && is_string($config['api_key_prefix'])) {
                $options = $options->apiKeyPrefix($config['api_key_prefix']);
            }

            return $registry->registerMcpHttpWithOptions($target, $options);
        }

        return $registry->registerMcp($target);
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private static function requireArray(array $config, string $key): array
    {
        if (!is_array($config[$key] ?? null)) {
            throw new InvalidConfigurationException(sprintf('Invalid configuration: %s must be an object', $key));
        }

        return $config[$key];
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>|null
     */
    private static function optionalArray(array $config, string $key): ?array
    {
        return is_array($config[$key] ?? null) ? $config[$key] : null;
    }

    /**
     * @param array<string, mixed> $config
     * @return list<array<string, mixed>>
     */
    private static function requireArrayList(array $config, string $key): array
    {
        if (!is_array($config[$key] ?? null)) {
            throw new InvalidConfigurationException(sprintf('Invalid configuration: %s must be a list', $key));
        }

        return array_values($config[$key]);
    }

    /**
     * @param array<string, mixed> $config
     * @return list<array<string, mixed>>
     */
    private static function optionalArrayList(array $config, string $key): array
    {
        return is_array($config[$key] ?? null) ? array_values($config[$key]) : [];
    }

    /**
     * @param array<string, mixed> $config
     * @return list<string>
     */
    private static function requireStringList(array $config, string $key): array
    {
        if (!is_array($config[$key] ?? null)) {
            throw new InvalidConfigurationException(sprintf('Invalid configuration: %s must be a list', $key));
        }

        return array_values(array_map(static fn (mixed $value): string => (string) $value, $config[$key]));
    }

    /**
     * @param array<string, mixed> $config
     * @return list<string>|null
     */
    private static function optionalStringList(array $config, string $key): ?array
    {
        if (!is_array($config[$key] ?? null)) {
            return null;
        }

        return array_values(array_map(static fn (mixed $value): string => (string) $value, $config[$key]));
    }
}
