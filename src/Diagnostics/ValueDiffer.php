<?php

declare(strict_types=1);

namespace JMac\Testing\Diagnostics;

/**
 * The "- expected\n+ actual" pair for two values ValueFormatter describes
 * identically, e.g. two objects of one class. Shows only the first property
 * or element that differs, with "..." when there are more. Two instances with
 * nothing else to tell them apart show their object ids, as PHPUnit does.
 *
 * Never uses == on an array or object: comparing circular ones is an error,
 * and the failure being reported must not be replaced by another. Depth is
 * limited for the same reason.
 *
 * @internal
 */
final class ValueDiffer
{
    private const MAX_DEPTH = 3;

    public static function diff(mixed $expected, mixed $actual): string
    {
        [$left, $right] = self::pair($expected, $actual, strict: true, depth: 0)
            ?? [ValueFormatter::describe($expected), ValueFormatter::describe($actual).' (not equal)'];

        return sprintf("- %s\n+ %s", $left, $right);
    }

    public static function instances(object $expected, object $actual): string
    {
        return sprintf("- %s\n+ %s", self::identify($expected), self::identify($actual));
    }

    /**
     * Elements of an array are compared strictly, but everything inside an
     * object is compared loosely, the same as `==` does.
     *
     * @return array{string, string}|null null when no difference was found
     */
    private static function pair(mixed $expected, mixed $actual, bool $strict, int $depth): ?array
    {
        if (is_object($expected) && is_object($actual)) {
            return self::objects($expected, $actual, $depth);
        }

        if (is_array($expected) && is_array($actual)) {
            return self::arrays($expected, $actual, $strict, $depth);
        }

        $comparable = is_scalar($expected ?? '') && is_scalar($actual ?? '');

        if ($expected === $actual || (! $strict && $comparable && $expected == $actual)) {
            return null;
        }

        return [ValueFormatter::describe($expected), ValueFormatter::describe($actual)];
    }

    /**
     * @return array{string, string}|null
     */
    private static function objects(object $expected, object $actual, int $depth): ?array
    {
        if ($expected === $actual) {
            return null;
        }

        $left = ValueFormatter::describe($expected);
        $right = ValueFormatter::describe($actual);

        if ($left !== $right) {
            return [$left, $right];
        }

        if (ValueFormatter::isDouble($expected) || $expected instanceof \Closure) {
            return [self::identify($expected), self::identify($actual)];
        }

        // Date libraries keep bookkeeping in properties that == ignores.
        if ($expected instanceof \DateTimeInterface && $actual instanceof \DateTimeInterface) {
            return $expected == $actual
                ? null
                : [self::wrap($left, $expected->format('Y-m-d H:i:s.u P')), self::wrap($right, $actual->format('Y-m-d H:i:s.u P'))];
        }

        $differences = self::differences(self::properties($expected), self::properties($actual), strict: false, depth: $depth);

        return $differences === null
            ? null
            : [self::wrap($left, self::join($differences[0], ': ')), self::wrap($right, self::join($differences[1], ': '))];
    }

    /**
     * @return array{string, string}|null
     */
    private static function arrays(array $expected, array $actual, bool $strict, int $depth): ?array
    {
        $differences = self::differences($expected, $actual, $strict, $depth);

        return $differences === null
            ? null
            : [sprintf('[%s]', self::join($differences[0], ' => ')), sprintf('[%s]', self::join($differences[1], ' => '))];
    }

    /**
     * @return array{array<int|string, string>, array<int|string, string>}|null
     */
    private static function differences(array $expected, array $actual, bool $strict, int $depth): ?array
    {
        if ($depth >= self::MAX_DEPTH) {
            return null;
        }

        $left = [];
        $right = [];
        $found = false;

        foreach (array_keys($expected + $actual) as $key) {
            $inExpected = array_key_exists($key, $expected);
            $inActual = array_key_exists($key, $actual);

            $pair = $inExpected && $inActual
                ? self::pair($expected[$key], $actual[$key], $strict, $depth + 1)
                : [
                    $inExpected ? ValueFormatter::describe($expected[$key]) : null,
                    $inActual ? ValueFormatter::describe($actual[$key]) : null,
                ];

            if ($pair === null) {
                continue;
            }

            if ($found) {
                $left[''] = $right[''] = '...';

                break;
            }

            $found = true;

            if ($pair[0] !== null) {
                $left[$key] = $pair[0];
            }

            if ($pair[1] !== null) {
                $right[$key] = $pair[1];
            }
        }

        return $found ? [$left, $right] : null;
    }

    /**
     * Casting names a private property "\0Class\0name" and a protected one
     * "\0*\0name".
     */
    private static function properties(object $object): array
    {
        $properties = [];

        foreach ((array) $object as $name => $value) {
            $position = strrpos((string) $name, "\0");
            $properties[$position === false ? $name : substr($name, $position + 1)] = $value;
        }

        return $properties;
    }

    /**
     * @param  array<int|string, string>  $differences
     */
    private static function join(array $differences, string $separator): string
    {
        $parts = [];

        foreach ($differences as $key => $description) {
            $parts[] = match (true) {
                $key === '' => $description,
                $separator === ' => ' => var_export($key, true).$separator.$description,
                default => $key.$separator.$description,
            };
        }

        return implode(', ', $parts);
    }

    private static function identify(object $object): string
    {
        return sprintf('%s#%d', ValueFormatter::describe($object), spl_object_id($object));
    }

    private static function wrap(string $class, string $details): string
    {
        return sprintf('%s(%s)', $class, $details);
    }
}
