<?php

declare(strict_types=1);

namespace JMac\Testing\Diagnostics;

/**
 * @internal
 */
final class ValueFormatter
{
    public static function describe(mixed $value): string
    {
        return match (true) {
            is_string($value), is_int($value), is_float($value), is_bool($value), $value === null => var_export($value, true),
            is_array($value) => sprintf('array(%d)', count($value)),
            $value instanceof \UnitEnum => sprintf('%s::%s', $value::class, $value->name),
            self::isDouble($value) => sprintf('Double(%s)', $value->__td_label()),
            default => get_debug_type($value),
        };
    }

    /**
     * Checks for the method rather than the interface, since Diagnostics
     * doesn't depend on Engine.
     */
    public static function isDouble(mixed $value): bool
    {
        return is_object($value) && method_exists($value, '__td_label');
    }
}
