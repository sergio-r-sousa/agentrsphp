<?php declare(strict_types=1);

use AgentRs\Agents\Agent;
use AgentRs\Agents\LoopStrategy;
use AgentRs\Llm\OpenAiProvider;
use AgentRs\Tools\CalculatorTool;

require dirname(__DIR__) . '/vendor/autoload.php';

$llm = OpenAiProvider::fromEnv()->build();

$agent = Agent::builder()
    ->llm($llm)
    ->system('You are a concise assistant.')
    ->tool(new CalculatorTool())
    ->loopStrategy(LoopStrategy::react(4))
    ->build();

$output = $agent->run('What is 7 * (8 + 1)?');
fwrite(STDOUT, $output->text . PHP_EOL);
