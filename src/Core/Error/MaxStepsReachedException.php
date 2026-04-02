<?php declare(strict_types=1);

namespace AgentRs\Core\Error;

class MaxStepsReachedException extends AgentException
{
    public function __construct(public readonly int $steps)
    {
        parent::__construct(sprintf('Max steps reached: %d', $steps));
    }
}
