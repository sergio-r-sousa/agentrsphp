<?php declare(strict_types=1);

use AgentRs\Config\Loader;

require dirname(__DIR__) . '/vendor/autoload.php';

$agent = Loader::loadAgentFromYaml(__DIR__ . '/configs/single-agent.yaml');
$output = $agent->run('What is 21 * 2?');
fwrite(STDOUT, $output->text . PHP_EOL);
