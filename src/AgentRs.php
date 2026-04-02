<?php declare(strict_types=1);

namespace AgentRs;

use AgentRs\Config\ConfiguredRuntime;
use AgentRs\Config\Loader;
use AgentRs\Core\AgentInterface;
use AgentRs\Multi\MultiAgentOrchestrator;

final class AgentRs
{
    private function __construct()
    {
    }

    public static function loadRuntimeFromYaml(string $path): ConfiguredRuntime
    {
        return Loader::loadRuntimeFromYaml($path);
    }

    public static function loadRuntimeFromYamlStr(string $yaml): ConfiguredRuntime
    {
        return Loader::loadRuntimeFromYamlStr($yaml);
    }

    public static function loadAgentFromYaml(string $path): AgentInterface
    {
        return Loader::loadAgentFromYaml($path);
    }

    public static function loadAgentFromYamlStr(string $yaml): AgentInterface
    {
        return Loader::loadAgentFromYamlStr($yaml);
    }

    public static function loadMultiAgentFromYaml(string $path): MultiAgentOrchestrator
    {
        return Loader::loadMultiAgentFromYaml($path);
    }

    public static function loadMultiAgentFromYamlStr(string $yaml): MultiAgentOrchestrator
    {
        return Loader::loadMultiAgentFromYamlStr($yaml);
    }
}
