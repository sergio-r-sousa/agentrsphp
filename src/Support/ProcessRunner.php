<?php declare(strict_types=1);

namespace AgentRs\Support;

final class ProcessRunner
{
    public function runShell(string $command, ?string $cwd = null, int $timeoutSeconds = 30): ProcessResult
    {
        $shellCommand = DIRECTORY_SEPARATOR === '\\'
            ? ['cmd', '/C', $command]
            : ['sh', '-lc', $command];

        return $this->run($shellCommand, $cwd, $timeoutSeconds);
    }

    /**
     * @param list<string> $command
     */
    public function run(array $command, ?string $cwd = null, int $timeoutSeconds = 30): ProcessResult
    {
        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptorSpec, $pipes, $cwd);
        if (!is_resource($process)) {
            throw new \RuntimeException('Unable to start process');
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $deadline = microtime(true) + $timeoutSeconds;

        do {
            $stdout .= stream_get_contents($pipes[1]) ?: '';
            $stderr .= stream_get_contents($pipes[2]) ?: '';
            $status = proc_get_status($process);

            if (!($status['running'] ?? false)) {
                break;
            }

            if (microtime(true) > $deadline) {
                proc_terminate($process);
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($process);
                throw new \RuntimeException('Process execution timed out');
            }

            usleep(10_000);
        } while (true);

        $stdout .= stream_get_contents($pipes[1]) ?: '';
        $stderr .= stream_get_contents($pipes[2]) ?: '';
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        return new ProcessResult($stdout, $stderr, $exitCode);
    }
}
