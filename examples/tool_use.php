<?php declare(strict_types=1);

use AgentRs\Agents\Agent;
use AgentRs\Llm\OpenAiProvider;
use AgentRs\Tools\CallableTool;

require dirname(__DIR__) . '/vendor/autoload.php';

$reverseText = new CallableTool(
    toolName: 'reverse_text',
    toolDescription: 'Reverse a string',
    schema: [
        'type' => 'object',
        'properties' => [
            'text' => ['type' => 'string'],
        ],
        'required' => ['text'],
    ],
    handler: static fn (array $input): string => implode('', array_reverse(mb_str_split((string) ($input['text'] ?? '')))),
);

$agent = Agent::builder()
    ->llm(OpenAiProvider::fromEnv()->build())
    ->tool($reverseText)
    ->build();

$output = $agent->run("Use reverse_text to invert 'rust'");
fwrite(STDOUT, $output->text . PHP_EOL);
