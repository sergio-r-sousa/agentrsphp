<?php declare(strict_types=1);

use AgentRs\Agents\Agent;
use AgentRs\Llm\OpenAiProvider;
use AgentRs\Multi\MultiAgentOrchestrator;
use AgentRs\Multi\RoutingStrategy;
use AgentRs\Tools\WebSearchTool;

require dirname(__DIR__) . '/vendor/autoload.php';

$llm = OpenAiProvider::fromEnv()->build();

$researcher = Agent::builder()
    ->llm($llm)
    ->system('You research the topic and return facts.')
    ->tool(new WebSearchTool())
    ->build();

$writer = Agent::builder()
    ->llm($llm)
    ->system('You write a polished answer from the input.')
    ->build();

$orchestrator = MultiAgentOrchestrator::builder()
    ->addAgent('researcher', $researcher)
    ->addAgent('writer', $writer)
    ->routing(RoutingStrategy::sequential(['researcher', 'writer']))
    ->build();

$output = $orchestrator->run("Explain why Rust's ownership helps concurrency");
fwrite(STDOUT, $output->text . PHP_EOL);
