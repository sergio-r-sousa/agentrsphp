<?php declare(strict_types=1);

namespace AgentRs\Tests\Tools;

use AgentRs\Tools\CalculatorTool;
use AgentRs\Core\Error\ToolException;
use PHPUnit\Framework\TestCase;

final class CalculatorToolTest extends TestCase
{
    public function testCalculatorEvaluatesNestedExpression(): void
    {
        $tool = new CalculatorTool();

        self::assertSame('81', $tool->call(['expression' => '7 * (8 + 1) + 18'])->textContent());
    }

    public function testCalculatorRejectsDivisionByZero(): void
    {
        $tool = new CalculatorTool();

        $this->expectException(ToolException::class);
        $this->expectExceptionMessage('division by zero');

        $tool->call(['expression' => '10 / 0']);
    }
}
