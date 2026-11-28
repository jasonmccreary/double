<?php

declare(strict_types=1);

namespace JMac\Testing\Exceptions;

/**
 * Thrown when expects()/allows()/received() is configured for a method the
 * double's target never declared. $suggestion, when not null, is the
 * closest declared method name found by Diagnostics\DidYouMean — close
 * enough that the caller likely mistyped it rather than meaning to
 * configure something that genuinely doesn't exist.
 *
 * Also thrown when the method is declared but $visibility ("protected" or
 * "private") keeps it out of reach: the target declares __call(), so an
 * outside call lands there instead of on the method.
 *
 * $declaresCall is whether the target declares __call(). For an undeclared
 * method, the message then explains why it still can't be doubled.
 */
class UnknownMethodException extends DoubleException
{
    public function __construct(
        public readonly string $target,
        public readonly string $method,
        public readonly bool $fabricated = false,
        public readonly ?string $suggestion = null,
        public readonly ?string $visibility = null,
        public readonly bool $declaresCall = false,
        public readonly bool $received = false,
    ) {
        parent::__construct(self::lead($this->render()));
    }

    private function render(): string
    {
        $verb = $this->received ? 'verify' : 'configure';

        if ($this->visibility !== null) {
            return sprintf(
                'Can\'t %s `%s` on a double for `%s` since it\'s a %s method. Calls from outside the class go to `__call()` instead, so they never reach it.%s%s',
                $verb,
                $this->method,
                $this->target,
                $this->visibility,
                $this->visibility === 'protected' ? sprintf(' If real code calls it, %s it after `passthru()`.', $verb) : '',
                self::fabricatedNote($this->fabricated),
            );
        }

        return sprintf(
            'Can\'t %s `%s` on a double for `%s` because it doesn\'t declare this method.%s%s%s',
            $verb,
            $this->method,
            $this->target,
            $this->suggestion !== null ? sprintf(' Did you mean `%s`?', $this->suggestion) : '',
            $this->declaresCall ? $this->callExplanation() : '',
            self::fabricatedNote($this->fabricated),
        );
    }

    private function callExplanation(): string
    {
        return sprintf(
            "\n\n`%s` may be handled by `__call()`, but only declared methods can be doubled. Instead, double the class that declares `%s`.",
            $this->method,
            $this->method,
        );
    }
}
