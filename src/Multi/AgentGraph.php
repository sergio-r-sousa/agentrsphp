<?php declare(strict_types=1);

namespace AgentRs\Multi;

use AgentRs\Core\AgentOutput;
use AgentRs\Core\Error\InvalidConfigurationException;

final class AgentGraph
{
    /**
     * @param array<string, string> $nodes
     * @param list<GraphEdge> $edges
     */
    public function __construct(
        private readonly array $nodes,
        private readonly array $edges,
        private readonly ?string $entry,
    ) {
    }

    public static function builder(): AgentGraphBuilder
    {
        return new AgentGraphBuilder();
    }

    public function entry(): string
    {
        if ($this->entry === null) {
            throw new InvalidConfigurationException('graph entry point not set');
        }

        return $this->entry;
    }

    public function next(string $current, AgentOutput $output): ?string
    {
        foreach ($this->edges as $edge) {
            if ($edge->from !== $current) {
                continue;
            }

            $matches = match ($edge->condition->type) {
                EdgeCondition::ALWAYS => true,
                EdgeCondition::CONTAINS => str_contains($output->text, $edge->condition->value ?? ''),
                EdgeCondition::END => false,
                default => false,
            };

            if ($matches) {
                return $edge->to;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public function nodes(): array
    {
        return $this->nodes;
    }
}
