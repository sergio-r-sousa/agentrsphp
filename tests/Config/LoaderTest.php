<?php declare(strict_types=1);

namespace AgentRs\Tests\Config;

use AgentRs\Config\Loader;
use PHPUnit\Framework\TestCase;

final class LoaderTest extends TestCase
{
    public function testLoadsAgentFromYamlString(): void
    {
        $yaml = <<<'YAML'
name: yaml-agent
llm:
  provider: open_ai
  api_key: test-key
  base_url: http://localhost:1234/v1
  model: test-model
system: You are loaded from YAML.
tools:
  - type: calculator
loop_strategy:
  type: chain_of_thought
YAML;

        self::assertInstanceOf(\AgentRs\Core\AgentInterface::class, Loader::loadAgentFromYamlStr($yaml));
    }

    public function testLoadsMultiAgentFromYamlString(): void
    {
        $yaml = <<<'YAML'
agents:
  - name: first
    llm:
      provider: open_ai
      api_key: test-key
      base_url: http://localhost:1234/v1
      model: test-model
    system: First agent.
  - name: second
    llm:
      provider: open_ai
      api_key: test-key
      base_url: http://localhost:1234/v1
      model: test-model
    system: Second agent.
routing:
  type: parallel
  agents:
    - first
    - second
YAML;

        self::assertInstanceOf(\AgentRs\Multi\MultiAgentOrchestrator::class, Loader::loadMultiAgentFromYamlStr($yaml));
    }

    public function testLoadsRuntimeFromYamlString(): void
    {
        $yaml = <<<'YAML'
kind: agent
llm:
  provider: open_ai
  api_key: test-key
  base_url: http://localhost:1234/v1
  model: test-model
tools:
  - type: calculator
YAML;

        self::assertInstanceOf(\AgentRs\Config\ConfiguredRuntime::class, Loader::loadRuntimeFromYamlStr($yaml));
    }
}
