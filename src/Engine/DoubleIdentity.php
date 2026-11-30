<?php

declare(strict_types=1);

namespace JMac\Testing\Engine;

use JMac\Testing\Double;

/**
 * @internal
 *
 * Mixed into every generated double, `override` mode included — identity
 * tracking has to survive independent of whether the eight control verbs
 * (`DoubleControlMethods`) do, since an `override`-generated double
 * deliberately omits those. Split out from `DoubleControlMethods` for
 * exactly that reason: three dunder-prefixed methods and a property, never
 * reserved-name-collision-checked (see `ClassGenerator::RESERVED_METHODS`),
 * so mixing this in is always safe regardless of what the target declares.
 */
trait DoubleIdentity
{
    /**
     * @internal
     *
     * An ordinary property, deliberately — PHP copies an object-typed
     * property by reference on `clone`, for free, with no `__clone` logic
     * needed. __td_identity() initializes it on first use, including when real
     * code creates an instance with new static, bypassing Double::create().
     * Readonly properties can't have a default value, and this must also work
     * when the generated class itself is readonly. Double::states()
     * is keyed by this identity instead of the double directly, so a clone
     * — which PHP creates with no way for us to reach the original it came
     * from — resolves to the exact same DoubleState its original has,
     * matching a Mockery mock's own clone behavior (expectations and call
     * history live as ordinary properties there too, so its clone shares
     * them the same way).
     *
     * The id keeps two doubles of the same class from being equal (`==`), so
     * with($double) never matches another double. A clone stays equal.
     */
    private readonly object $__td_identity;

    /** @internal */
    public function __td_identity(): object
    {
        static $id = 0;

        return $this->__td_identity ??= (object) ['id' => ++$id];
    }

    /** @internal Used by ValueFormatter to name a double passed as an argument. */
    public function __td_label(): string
    {
        return Double::labelFor($this);
    }

    /** @internal */
    public static function __td_instantiate(): static
    {
        return (new \ReflectionClass(static::class))->newInstanceWithoutConstructor();
    }
}
