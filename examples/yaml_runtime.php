<?php declare(strict_types=1);

use AgentRs\Config\Loader;

require dirname(__DIR__) . '/vendor/autoload.php';

$runtime = Loader::loadRuntimeFromYaml(__DIR__ . '/configs/runtime-agent.yaml');
$output = $runtime->run('What is 7 * (8 + 1)?');
fwrite(STDOUT, $output->text . PHP_EOL);
