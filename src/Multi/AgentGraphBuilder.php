<?php declare(strict_types=1);

namespace AgentRs\Multi;

use AgentRs\Core\Error\InvalidConfigurationException;

final class AgentGraphBuilder
{
    /**
     * @var array<string, string>
     */
    private array $nodes = [];

    /**
     * @var list<GraphEdge>
     */
    private array $edges = [];

    private ?string $entry = null;

    public function node(string $name): self
    {
        $this->nodes[$name] = $name;
        return $this;
    }

    public function edge(string $from, string $to, EdgeCondition $condition): self
    {
        $this->edges[] = new GraphEdge($from, $to, $condition);
        return $this;
    }

    public function entry(string $entry): self
    {
        $this->entry = $entry;
        return $this;
    }

    public function build(): AgentGraph
    {
        if ($this->entry === null) {
            throw new InvalidConfigurationException('graph entry point not set');
        }

        if (!isset($this->nodes[$this->entry])) {
            throw new InvalidConfigurationException(sprintf("graph entry node '%s' is not registered", $this->entry));
        }

        return new AgentGraph($this->nodes, $this->edges, $this->entry);
    }
}
