<?php declare(strict_types=1);

use AgentRs\Config\Loader;

require dirname(__DIR__) . '/vendor/autoload.php';

$orchestrator = Loader::loadMultiAgentFromYaml(__DIR__ . '/configs/multi-agent.yaml');
$output = $orchestrator->run('Research and explain how Tokio tasks are spawned');
fwrite(STDOUT, $output->text . PHP_EOL);
