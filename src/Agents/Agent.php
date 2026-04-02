<?php declare(strict_types=1);

namespace AgentRs\Agents;

use AgentRs\Memory\InMemoryMemory;

final class Agent
{
    public static function builder(): AgentBuilder
    {
        return new AgentBuilder(null, new InMemoryMemory(), null, null, new AgentConfig());
    }
}
