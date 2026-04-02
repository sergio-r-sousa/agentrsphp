<?php declare(strict_types=1);

namespace AgentRs\Multi;

use AgentRs\Core\AgentInterface;
use AgentRs\Core\AgentOutput;
use AgentRs\Core\CompletionRequest;
use AgentRs\Core\Message;
use AgentRs\Core\Usage;
use AgentRs\Core\Error\AgentNotFoundException;
use AgentRs\Core\Error\InvalidConfigurationException;
use AgentRs\Core\Error\MaxStepsReachedException;

final class MultiAgentOrchestrator
{
    /**
     * @param array<string, AgentInterface> $agents
     */
    public function __construct(
        private array $agents,
        private readonly RoutingStrategy $routing,
        private readonly ?SharedConversation $sharedMemory,
        private readonly ?EventBusInterface $eventBus,
    ) {
    }

    public static function builder(): MultiAgentOrchestratorBuilder
    {
        return new MultiAgentOrchestratorBuilder();
    }

    public function run(string $input): AgentOutput
    {
        return match ($this->routing->type) {
            RoutingStrategy::SEQUENTIAL => $this->runSequential($input, $this->routing->agents),
            RoutingStrategy::PARALLEL => $this->runParallel($input, $this->routing->agents),
            RoutingStrategy::SUPERVISOR => $this->runSupervisor($input, $this->routing),
            RoutingStrategy::GRAPH => $this->runGraph($input, $this->routing->graph),
            default => $this->runSequential($input, $this->routing->agents),
        };
    }

    public function addAgentBoxed(string $name, AgentInterface $agent): void
    {
        $this->agents[$name] = $agent;
    }

    /**
     * @param list<string> $names
     */
    private function runSequential(string $input, array $names): AgentOutput
    {
        $currentInput = $input;
        $finalOutput = null;

        foreach ($names as $name) {
            $output = $this->runNamedAgent($name, $currentInput);
            $currentInput = $output->text;
            $finalOutput = $output;
        }

        if (!$finalOutput instanceof AgentOutput) {
            throw new InvalidConfigurationException('no agents configured');
        }

        return $finalOutput;
    }

    /**
     * @param list<string> $names
     */
    private function runParallel(string $input, array $names): AgentOutput
    {
        $messages = [];
        $text = '';

        foreach ($names as $name) {
            $output = $this->runNamedAgent($name, $input);
            if ($text !== '') {
                $text .= "\n\n";
            }

            $text .= '[' . $name . "]\n" . $output->text;
            $messages = array_merge($messages, $output->messages);
        }

        return new AgentOutput(
            text: $text,
            steps: 1,
            usage: new Usage(),
            messages: $messages,
            metadata: [],
        );
    }

    private function runSupervisor(string $input, RoutingStrategy $routing): AgentOutput
    {
        $agentLines = implode("\n", array_map(static fn (string $name): string => '- ' . $name, $routing->agents));
        $context = sprintf(
            'You are a supervisor. Available agents:%s%s%sReturn JSON {"agent": "name"} for the best agent to handle the task. Task: %s',
            "\n",
            $agentLines,
            "\n\n",
            $input,
        );

        for ($turn = 0; $turn < $routing->maxTurns; $turn++) {
            $response = $routing->llm?->complete(new CompletionRequest(
                messages: [Message::user($context)],
                tools: null,
                model: '',
                temperature: 0.0,
                maxTokens: 256,
                stream: false,
                system: null,
                extra: [],
            ));

            $choice = json_decode($response?->message->textContent() ?? '', true);
            if (is_array($choice) && is_string($choice['agent'] ?? null)) {
                return $this->runNamedAgent($choice['agent'], $input);
            }

            $context .= "\nPrevious response was invalid JSON: " . ($response?->message->textContent() ?? '');
        }

        throw new MaxStepsReachedException($routing->maxTurns);
    }

    private function runGraph(string $input, ?AgentGraph $graph): AgentOutput
    {
        if (!$graph instanceof AgentGraph) {
            throw new InvalidConfigurationException('graph routing requires a graph');
        }

        $current = $graph->entry();
        $currentInput = $input;

        while (true) {
            $output = $this->runNamedAgent($current, $currentInput);
            $next = $graph->next($current, $output);
            if ($next === null) {
                return $output;
            }

            $current = $next;
            $currentInput = $output->text;
        }
    }

    private function runNamedAgent(string $name, string $input): AgentOutput
    {
        $agent = $this->agents[$name] ?? null;
        if (!$agent instanceof AgentInterface) {
            throw new AgentNotFoundException(sprintf('Agent not found: %s', $name));
        }

        $output = $agent->run($input);

        if ($this->sharedMemory !== null) {
            $lastMessage = $output->messages[count($output->messages) - 1] ?? null;
            if ($lastMessage instanceof Message) {
                $this->sharedMemory->add($name, $lastMessage);
            }
        }

        if ($this->eventBus !== null) {
            $this->eventBus->publish(OrchestratorEvent::agentCompleted($name, $output));
        }

        return $output;
    }
}
