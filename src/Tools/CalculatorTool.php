<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;
use AgentRs\Core\Error\ToolException;

final class CalculatorTool implements ToolInterface
{
    public function name(): string
    {
        return 'calculator';
    }

    public function description(): string
    {
        return 'Evaluate mathematical expressions safely.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'expression' => [
                    'type' => 'string',
                    'description' => 'Mathematical expression to evaluate',
                ],
            ],
            'required' => ['expression'],
        ];
    }

    public function call(mixed $input): ToolOutput
    {
        $expression = is_array($input) && is_string($input['expression'] ?? null)
            ? $input['expression']
            : null;

        if ($expression === null) {
            throw new ToolException("Invalid tool input: missing 'expression'");
        }

        $parser = new CalculatorExpressionParser($expression);
        $value = $parser->parseExpression();
        $parser->skipWhitespace();

        if (!$parser->isEof()) {
            throw new ToolException(sprintf('Tool execution failed: unexpected token at position %d', $parser->position()));
        }

        return ToolOutput::text((string) $value);
    }
}

final class CalculatorExpressionParser
{
    private int $position = 0;

    public function __construct(
        private readonly string $input,
    ) {
    }

    public function position(): int
    {
        return $this->position;
    }

    public function parseExpression(): float
    {
        $value = $this->parseTerm();

        while (true) {
            $this->skipWhitespace();
            $char = $this->peekChar();

            if ($char === '+') {
                $this->consumeChar();
                $value += $this->parseTerm();
                continue;
            }

            if ($char === '-') {
                $this->consumeChar();
                $value -= $this->parseTerm();
                continue;
            }

            return $value;
        }
    }

    public function skipWhitespace(): void
    {
        while (($char = $this->peekChar()) !== null && preg_match('/\s/u', $char) === 1) {
            $this->consumeChar();
        }
    }

    public function isEof(): bool
    {
        return $this->position >= strlen($this->input);
    }

    private function parseTerm(): float
    {
        $value = $this->parseFactor();

        while (true) {
            $this->skipWhitespace();
            $char = $this->peekChar();

            if ($char === '*') {
                $this->consumeChar();
                $value *= $this->parseFactor();
                continue;
            }

            if ($char === '/') {
                $this->consumeChar();
                $divisor = $this->parseFactor();
                if ($divisor === 0.0) {
                    throw new ToolException('Tool execution failed: division by zero');
                }
                $value /= $divisor;
                continue;
            }

            return $value;
        }
    }

    private function parseFactor(): float
    {
        $this->skipWhitespace();
        $char = $this->peekChar();

        if ($char === '(') {
            $this->consumeChar();
            $value = $this->parseExpression();
            $this->skipWhitespace();
            $closing = $this->consumeChar();
            if ($closing !== ')') {
                throw new ToolException('Tool execution failed: unexpected end of expression');
            }

            return $value;
        }

        if ($char === '+') {
            $this->consumeChar();

            return $this->parseFactor();
        }

        if ($char === '-') {
            $this->consumeChar();

            return -$this->parseFactor();
        }

        if ($char !== null && (ctype_digit($char) || $char === '.')) {
            return $this->parseNumber();
        }

        if ($char === null) {
            throw new ToolException('Tool execution failed: unexpected end of expression');
        }

        throw new ToolException(sprintf('Tool execution failed: unexpected token at position %d', $this->position));
    }

    private function parseNumber(): float
    {
        $start = $this->position;
        $seenDot = false;

        while (($char = $this->peekChar()) !== null) {
            if (ctype_digit($char)) {
                $this->consumeChar();
                continue;
            }

            if ($char === '.' && !$seenDot) {
                $seenDot = true;
                $this->consumeChar();
                continue;
            }

            break;
        }

        $slice = substr($this->input, $start, $this->position - $start);
        if ($slice === '' || !is_numeric($slice)) {
            throw new ToolException(sprintf('Tool execution failed: invalid number starting at position %d', $start));
        }

        return (float) $slice;
    }

    private function peekChar(): ?string
    {
        if ($this->position >= strlen($this->input)) {
            return null;
        }

        return $this->input[$this->position];
    }

    private function consumeChar(): ?string
    {
        $char = $this->peekChar();
        if ($char === null) {
            return null;
        }

        $this->position += 1;

        return $char;
    }
}
