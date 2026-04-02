<?php declare(strict_types=1);

namespace AgentRs\Multi;

final class InMemoryBus implements EventBusInterface
{
    /**
     * @var list<OrchestratorEvent>
     */
    private array $events = [];

    public function __construct(
        private readonly int $capacity = 100,
    ) {
    }

    public static function new(int $capacity): self
    {
        return new self($capacity);
    }

    public function publish(OrchestratorEvent $event): void
    {
        $this->events[] = $event;
        if (count($this->events) > $this->capacity) {
            array_shift($this->events);
        }
    }

    public function subscribe(): iterable
    {
        foreach ($this->events as $event) {
            yield $event;
        }
    }
}
