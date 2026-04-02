<?php declare(strict_types=1);

namespace AgentRs\Tests\Multi;

use AgentRs\Agents\Agent;
use AgentRs\Core\Testing\MockLlmProvider;
use AgentRs\Multi\MultiAgentOrchestrator;
use AgentRs\Multi\RoutingStrategy;
use PHPUnit\Framework\TestCase;

final class MultiAgentOrchestratorTest extends TestCase
{
    public function testSequentialPipelineReturnsLastAgentOutput(): void
    {
        $researcher = Agent::builder()
            ->llm(MockLlmProvider::withTextResponses(['Rust uses ownership to prevent data races.']))
            ->build();
        $writer = Agent::builder()
            ->llm(MockLlmProvider::withTextResponses(['Final answer: ownership enables safe concurrency.']))
            ->build();

        $orchestrator = MultiAgentOrchestrator::builder()
            ->addAgent('researcher', $researcher)
            ->addAgent('writer', $writer)
            ->routing(RoutingStrategy::sequential(['researcher', 'writer']))
            ->build();

        $output = $orchestrator->run('Explain Rust concurrency');

        self::assertStringContainsString('Final answer', $output->text);
    }
}
