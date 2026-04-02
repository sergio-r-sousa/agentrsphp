<?php declare(strict_types=1);

use AgentRs\Agents\Agent;
use AgentRs\Llm\OpenAiProvider;

require dirname(__DIR__) . '/vendor/autoload.php';

$agent = Agent::builder()
    ->llm(OpenAiProvider::fromEnv()->model('openai/gpt-oss-20b')->build())
    ->build();

foreach ($agent->streamRun('Say hello in five words') as $event) {
    if ($event->type === 'token' && $event->text !== null) {
        fwrite(STDOUT, $event->text);
    }
}

fwrite(STDOUT, PHP_EOL);
