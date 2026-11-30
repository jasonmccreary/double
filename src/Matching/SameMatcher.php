<?php

declare(strict_types=1);

namespace JMac\Testing\Matching;

use JMac\Testing\Diagnostics\ValueFormatter;

final class SameMatcher implements Matcher
{
    public function __construct(
        private readonly mixed $expected,
    ) {}

    /**
     * @internal Used only by MethodExpectation::describeArgumentDiff() to
     * identify both instances.
     */
    public function expected(): mixed
    {
        return $this->expected;
    }

    public function matches(mixed $actual): bool
    {
        return $this->expected === $actual;
    }

    public function describe(): string
    {
        return ValueFormatter::describe($this->expected);
    }

    public function explainMismatch(mixed $actual): ?string
    {
        if ($this->matches($actual)) {
            return null;
        }

        return sprintf(
            'expected the same %s, got %s',
            ValueFormatter::describe($this->expected),
            ValueFormatter::describe($actual),
        );
    }
}
