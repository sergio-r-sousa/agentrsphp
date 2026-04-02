<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;
use AgentRs\Core\Error\ToolException;
use AgentRs\Support\ProcessRunner;

final class BashTool implements ToolInterface
{
    public function __construct(
        private readonly ProcessRunner $processRunner = new ProcessRunner(),
    ) {
    }

    public function name(): string
    {
        return 'bash';
    }

    public function description(): string
    {
        return 'Execute shell commands and capture stdout/stderr.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'command' => ['type' => 'string'],
                'cwd' => ['type' => 'string'],
                'timeout_secs' => ['type' => 'integer', 'default' => 30],
            ],
            'required' => ['command'],
        ];
    }

    public function call(mixed $input): ToolOutput
    {
        $command = is_array($input) && is_string($input['command'] ?? null) ? $input['command'] : null;
        $cwd = is_array($input) && is_string($input['cwd'] ?? null) ? $input['cwd'] : null;
        $timeout = is_array($input) ? (int) ($input['timeout_secs'] ?? 30) : 30;

        if ($command === null) {
            throw new ToolException("Invalid tool input: missing 'command'");
        }

        try {
            $result = $this->processRunner->runShell($command, $cwd, $timeout);
        } catch (\RuntimeException $exception) {
            if ($exception->getMessage() === 'Process execution timed out') {
                throw new ToolException('Tool execution timed out', 0, $exception);
            }

            throw new ToolException('Tool execution failed: ' . $exception->getMessage(), 0, $exception);
        }

        return ToolOutput::text($result->combinedOutput());
    }
}
