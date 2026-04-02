<?php declare(strict_types=1);

namespace AgentRs\Multi;

interface EventBusInterface
{
    public function publish(OrchestratorEvent $event): void;

    /**
     * @return iterable<OrchestratorEvent>
     */
    public function subscribe(): iterable;
}
