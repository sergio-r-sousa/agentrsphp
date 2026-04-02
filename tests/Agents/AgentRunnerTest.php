<?php declare(strict_types=1);

namespace AgentRs\Tests\Agents;

use AgentRs\Agents\Agent;
use AgentRs\Agents\LoopStrategy;
use AgentRs\Core\Testing\MockLlmProvider;
use AgentRs\Tools\CalculatorTool;
use PHPUnit\Framework\TestCase;

final class AgentRunnerTest extends TestCase
{
    public function testAgentExecutesToolCalls(): void
    {
        $llm = MockLlmProvider::withToolCallSequence('calculator', ['expression' => '2 + 2'], 'The answer is 4.');

        $agent = Agent::builder()
            ->llm($llm)
            ->tool(new CalculatorTool())
            ->build();

        $output = $agent->run('What is 2 + 2?');

        self::assertStringContainsString('4', $output->text);
        self::assertGreaterThanOrEqual(1, $output->steps);
    }

    public function testStreamingRunProducesTokenEvents(): void
    {
        $agent = Agent::builder()
            ->llm(MockLlmProvider::withTextResponses(['hello world']))
            ->loopStrategy(LoopStrategy::cot())
            ->build();

        $events = iterator_to_array($agent->streamRun('Say hello'));

        self::assertGreaterThanOrEqual(3, count($events));
        self::assertSame('thinking', $events[0]->type);
        self::assertSame('token', $events[1]->type);
        self::assertSame('done', $events[count($events) - 1]->type);
    }
}
