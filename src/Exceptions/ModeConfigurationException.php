<?php

declare(strict_types=1);

namespace JMac\Testing\Exceptions;

/**
 * A double's mode is set once and is immutable after that. Thrown when setup
 * code tries to change it, e.g. ->strict()->passthru(), or to pass a real
 * instance to a double already in Passthru mode. Repeating ->strict() or a
 * bare ->passthru() does nothing.
 */
class ModeConfigurationException extends DoubleException
{
    public function __construct(
        public readonly string $label,
        public readonly string $current,
        public readonly string $attempted,
        public readonly bool $fabricated = false,
    ) {
        parent::__construct(self::lead($this->render()));
    }

    private function render(): string
    {
        return sprintf(
            'Double `%s` is already "%s". You can\'t set its mode again.%s',
            $this->label,
            strtolower($this->current),
            self::fabricatedNote($this->fabricated),
        );
    }
}
