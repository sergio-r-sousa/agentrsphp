<?php declare(strict_types=1);

namespace AgentRs\Multi;

use AgentRs\Core\AgentInterface;

final class MultiAgentOrchestratorBuilder
{
    /**
     * @var array<string, AgentInterface>
     */
    private array $agents = [];

    /**
     * @var list<string>
     */
    private array $order = [];

    private ?RoutingStrategy $routing = null;
    private ?SharedConversation $sharedMemory = null;
    private ?EventBusInterface $eventBus = null;

    public function addAgent(string $name, AgentInterface $agent): self
    {
        $this->order[] = $name;
        $this->agents[$name] = $agent;
        return $this;
    }

    public function addAgentBoxed(string $name, AgentInterface $agent): self
    {
        return $this->addAgent($name, $agent);
    }

    public function routing(RoutingStrategy $routing): self
    {
        $this->routing = $routing;
        return $this;
    }

    public function sharedMemory(SharedConversation $sharedMemory): self
    {
        $this->sharedMemory = $sharedMemory;
        return $this;
    }

    public function eventBus(EventBusInterface $eventBus): self
    {
        $this->eventBus = $eventBus;
        return $this;
    }

    public function build(): MultiAgentOrchestrator
    {
        return new MultiAgentOrchestrator(
            agents: $this->agents,
            routing: $this->routing ?? RoutingStrategy::sequential($this->order),
            sharedMemory: $this->sharedMemory,
            eventBus: $this->eventBus,
        );
    }
}
