<?php

declare(strict_types=1);

namespace JMac\Testing\Tests\Diagnostics;

use JMac\Testing\Diagnostics\ValueFormatter;
use JMac\Testing\Double;
use JMac\Testing\Tests\Support\AuthorizerInterface;
use JMac\Testing\Tests\Support\Book;
use JMac\Testing\Tests\Support\BookRepositoryInterface;
use JMac\Testing\Tests\Support\CreatesNewStaticInstance;
use JMac\Testing\Tests\Support\Fillable;
use JMac\Testing\Tests\Support\Sized;
use JMac\Testing\Tests\Support\Suit;
use PHPUnit\Framework\TestCase;

final class ValueFormatterTest extends TestCase
{
    public function test_describes_an_object_by_its_class(): void
    {
        $this->assertSame(Book::class, ValueFormatter::describe(new Book('Dune')));
    }

    public function test_describes_an_enum_by_its_case(): void
    {
        $this->assertSame(Suit::class.'::Hearts', ValueFormatter::describe(Suit::Hearts));
    }

    public function test_describes_a_double_by_its_label(): void
    {
        $this->assertSame('Double(BookRepositoryInterface)', ValueFormatter::describe(Double::for(BookRepositoryInterface::class)));
        $this->assertSame('Double(Fillable&Sized)', ValueFormatter::describe(Double::for(Fillable::class, Sized::class)));
        $this->assertSame('Double(AuthorizerInterface)', ValueFormatter::describe(Double::for(AuthorizerInterface::class, override: true)->instance()));
    }

    public function test_describes_an_instance_created_with_new_static_by_its_label(): void
    {
        $fresh = Double::for(new CreatesNewStaticInstance('original'))->passthru()->fresh('fresh');

        $this->assertSame('Double(CreatesNewStaticInstance)', ValueFormatter::describe($fresh));
    }

    public function test_describes_an_unserialized_double_by_its_label(): void
    {
        $double = unserialize(serialize(Double::for(BookRepositoryInterface::class)));

        $this->assertSame('Double(BookRepositoryInterface)', ValueFormatter::describe($double));
    }
}
