<?php declare(strict_types=1);

namespace AgentRs\Multi;

use AgentRs\Core\LlmProviderInterface;

final class RoutingStrategy
{
    public const SEQUENTIAL = 'sequential';
    public const PARALLEL = 'parallel';
    public const SUPERVISOR = 'supervisor';
    public const GRAPH = 'graph';

    /**
     * @param list<string> $agents
     */
    private function __construct(
        public readonly string $type,
        public readonly array $agents = [],
        public readonly ?LlmProviderInterface $llm = null,
        public readonly int $maxTurns = 0,
        public readonly ?AgentGraph $graph = null,
    ) {
    }

    public static function sequential(array $agents): self
    {
        return new self(self::SEQUENTIAL, $agents);
    }

    public static function parallel(array $agents): self
    {
        return new self(self::PARALLEL, $agents);
    }

    public static function supervisor(LlmProviderInterface $llm, array $agents, int $maxTurns): self
    {
        return new self(self::SUPERVISOR, $agents, $llm, $maxTurns);
    }

    public static function graph(AgentGraph $graph): self
    {
        return new self(self::GRAPH, [], null, 0, $graph);
    }
}
