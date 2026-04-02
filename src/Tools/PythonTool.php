<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;
use AgentRs\Core\Error\ToolException;
use AgentRs\Support\ProcessRunner;

final class PythonTool implements ToolInterface
{
    public function __construct(
        private readonly ProcessRunner $processRunner = new ProcessRunner(),
    ) {
    }

    public function name(): string
    {
        return 'python';
    }

    public function description(): string
    {
        return 'Execute inline Python code.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'script' => ['type' => 'string'],
            ],
            'required' => ['script'],
        ];
    }

    public function call(mixed $input): ToolOutput
    {
        $script = is_array($input) && is_string($input['script'] ?? null) ? $input['script'] : null;
        if ($script === null) {
            throw new ToolException("Invalid tool input: missing 'script'");
        }

        try {
            $result = $this->processRunner->run(['python', '-c', $script]);
        } catch (\RuntimeException $exception) {
            throw new ToolException('Tool execution failed: ' . $exception->getMessage(), 0, $exception);
        }

        return ToolOutput::text($result->combinedOutput());
    }
}
