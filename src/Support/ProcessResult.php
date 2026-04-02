<?php declare(strict_types=1);

namespace AgentRs\Support;

final class ProcessResult
{
    public function __construct(
        public readonly string $stdout,
        public readonly string $stderr,
        public readonly int $exitCode,
    ) {
    }

    public function combinedOutput(): string
    {
        if ($this->stdout === '') {
            return $this->stderr;
        }

        if ($this->stderr === '') {
            return $this->stdout;
        }

        return $this->stdout . PHP_EOL . $this->stderr;
    }
}
