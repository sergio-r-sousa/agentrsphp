<?php declare(strict_types=1);

namespace AgentRs\Core\Error;

class MissingFieldException extends AgentException
{
    public function __construct(public readonly string $field)
    {
        parent::__construct(sprintf('Missing required field: %s', $field));
    }
}
