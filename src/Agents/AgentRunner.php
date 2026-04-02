<?php declare(strict_types=1);

namespace AgentRs\Agents;

use AgentRs\Core\AgentEvent;
use AgentRs\Core\AgentInterface;
use AgentRs\Core\AgentOutput;
use AgentRs\Core\CompletionRequest;
use AgentRs\Core\CompletionResponse;
use AgentRs\Core\LlmProviderInterface;
use AgentRs\Core\MemoryInterface;
use AgentRs\Core\Message;
use AgentRs\Core\ToolOutput;
use AgentRs\Core\Error\MaxStepsReachedException;
use AgentRs\Tools\ToolRegistry;

final class AgentRunner implements AgentInterface
{
    public function __construct(
        private readonly LlmProviderInterface $llm,
        private readonly MemoryInterface $memory,
        private readonly ToolRegistry $tools,
        private readonly ?string $systemPrompt,
        private readonly AgentConfig $config,
    ) {
    }

    public function run(string $input): AgentOutput
    {
        return match ($this->config->loopStrategy->type) {
            LoopStrategy::REACT => $this->runReact($input),
            LoopStrategy::COT => $this->runCot($input),
            LoopStrategy::PLAN_AND_EXECUTE => $this->runPlanExecute($input, $this->config->loopStrategy->maxSteps ?? 8),
            LoopStrategy::CUSTOM => $this->runCot(($this->config->loopStrategy->instruction ?? '') . "\n\nUser task: " . $input),
            default => $this->runReact($input),
        };
    }

    public function streamRun(string $input): iterable
    {
        $output = $this->run($input);

        yield AgentEvent::thinking('completed');

        foreach (preg_split('/\s+/', trim($output->text)) ?: [] as $token) {
            if ($token === '') {
                continue;
            }

            yield AgentEvent::token($token . ' ');
        }

        yield AgentEvent::done($output);
    }

    private function runReact(string $input): AgentOutput
    {
        $this->memory->store('user', Message::user($input));
        $maxSteps = $this->config->loopStrategy->type === LoopStrategy::REACT
            ? ($this->config->loopStrategy->maxSteps ?? 8)
            : $this->config->maxSteps;

        for ($step = 1; $step <= $maxSteps; $step++) {
            $history = $this->memory->history();
            $response = $this->llm->complete($this->buildRequest($history, !$this->tools->isEmpty()));
            $assistantMessage = $response->message;
            $this->memory->store('assistant', $assistantMessage);

            if ($assistantMessage->toolCalls !== null && $assistantMessage->toolCalls !== []) {
                foreach ($this->executeToolCalls($assistantMessage->toolCalls) as $message) {
                    $this->memory->store('tool', $message);
                }
                continue;
            }

            return $this->finishOutput($response, $step);
        }

        throw new MaxStepsReachedException($maxSteps);
    }

    private function runCot(string $input): AgentOutput
    {
        $this->memory->store('user', Message::user($input));
        $history = $this->memory->history();
        $response = $this->llm->complete($this->buildRequest($history, false));
        $this->memory->store('assistant', $response->message);

        return $this->finishOutput($response, 1);
    }

    private function runPlanExecute(string $input, int $maxSteps): AgentOutput
    {
        $plannerPrompt = sprintf('Create a concise numbered plan to solve the user task. Task: %s', $input);
        $planResponse = $this->llm->complete(new CompletionRequest(
            messages: [Message::user($plannerPrompt)],
            tools: null,
            model: $this->config->model,
            temperature: 0.1,
            maxTokens: $this->config->maxTokens,
            stream: false,
            system: $this->systemPrompt,
            extra: [],
        ));

        $this->memory->store('plan', Message::assistant($planResponse->message->textContent()));
        $executionPrompt = sprintf(
            "Use this plan to solve the task.\nPlan:\n%s\n\nTask: %s",
            $planResponse->message->textContent(),
            $input,
        );
        $this->memory->store('user', Message::user($executionPrompt));

        $output = $this->runReact($input);

        return new AgentOutput(
            text: $output->text,
            steps: max($output->steps, min($maxSteps, max($output->steps, 1))),
            usage: $output->usage,
            messages: $output->messages,
            metadata: $output->metadata,
        );
    }

    /**
     * @param list<Message> $history
     */
    private function buildRequest(array $history, bool $includeTools): CompletionRequest
    {
        return new CompletionRequest(
            messages: $history,
            tools: $includeTools ? $this->tools->toDefinitions() : null,
            model: $this->config->model,
            temperature: $this->config->temperature,
            maxTokens: $this->config->maxTokens,
            stream: false,
            system: $this->systemPrompt,
            extra: [],
        );
    }

    /**
     * @param list<\AgentRs\Core\ToolCall> $toolCalls
     * @return list<Message>
     */
    private function executeToolCalls(array $toolCalls): array
    {
        $messages = [];

        foreach ($toolCalls as $toolCall) {
            try {
                $output = $this->tools->call($toolCall->name, $toolCall->arguments);
            } catch (\Throwable $exception) {
                $output = ToolOutput::error($exception->getMessage());
            }

            $messages[] = Message::toolResult($toolCall->id, $toolCall->name, $output);
        }

        return $messages;
    }

    private function finishOutput(CompletionResponse $response, int $steps): AgentOutput
    {
        return new AgentOutput(
            text: $response->message->textContent(),
            steps: $steps,
            usage: $response->usage,
            messages: $this->memory->history(),
            metadata: [],
        );
    }
}
