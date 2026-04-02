<?php declare(strict_types=1);

namespace AgentRs\Core\Error;

class ContextWindowExceededException extends AgentException
{
    public function __construct()
    {
        parent::__construct('Context window exceeded');
    }
}
