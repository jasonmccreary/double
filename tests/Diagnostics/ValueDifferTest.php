<?php

declare(strict_types=1);

namespace JMac\Testing\Tests\Diagnostics;

use JMac\Testing\Diagnostics\ValueDiffer;
use JMac\Testing\Double;
use JMac\Testing\Tests\Support\Book;
use JMac\Testing\Tests\Support\BookRepositoryInterface;
use JMac\Testing\Tests\Support\Parcel;
use JMac\Testing\Tests\Support\Suit;
use PHPUnit\Framework\TestCase;

final class ValueDifferTest extends TestCase
{
    public function test_shows_only_the_properties_that_differ(): void
    {
        $this->assertDiff('Parcel(id: 1)', 'Parcel(id: 2)', new Parcel(1, 'book'), new Parcel(2, 'book'));
    }

    public function test_shows_protected_properties(): void
    {
        $this->assertDiff("Parcel(contents: 'book')", "Parcel(contents: 'map')", new Parcel(1, 'book'), new Parcel(1, 'map'));
    }

    public function test_shows_private_properties(): void
    {
        $this->assertDiff("Parcel(tags: [0 => 'a'])", "Parcel(tags: [0 => 'b'])", new Parcel(1, tags: ['a']), new Parcel(1, tags: ['b']));
    }

    public function test_shows_nested_objects(): void
    {
        $this->assertDiff('Parcel(contents: Parcel(id: 2))', 'Parcel(contents: Parcel(id: 3))', new Parcel(1, new Parcel(2)), new Parcel(1, new Parcel(3)));
    }

    public function test_ignores_properties_that_are_loosely_equal(): void
    {
        $this->assertDiff("Parcel(tags: ['a' => 1])", "Parcel(tags: ['a' => 2])", new Parcel(1, '5', ['a' => 1]), new Parcel(1, 5, ['a' => 2]));
    }

    public function test_compares_array_elements_strictly(): void
    {
        $this->assertDiff('[0 => 1]', "[0 => '1']", [1, new Book('Dune')], ['1', new Book('Dune')]);
    }

    public function test_shows_the_objects_that_differ_in_an_array(): void
    {
        $this->assertDiff("['book' => Book(title: 'Dune')]", "['book' => Book(title: 'Emma')]", ['id' => 1, 'book' => new Book('Dune')], ['id' => 1, 'book' => new Book('Emma')]);
    }

    public function test_shows_a_property_only_one_object_has(): void
    {
        $this->assertDiff('stdClass()', 'stdClass(b: 2)', (object) ['a' => 1], (object) ['a' => 1, 'b' => 2]);
    }

    public function test_shows_only_the_first_difference(): void
    {
        $this->assertDiff('Parcel(id: 1, ...)', 'Parcel(id: 2, ...)', new Parcel(1, 'book'), new Parcel(2, 'map'));
    }

    public function test_shows_only_the_first_array_element_that_differs(): void
    {
        $this->assertDiff("[0 => Book(title: 'Dune'), ...]", "[0 => Book(title: 'Emma'), ...]", [new Book('Dune'), new Book('Ulysses')], [new Book('Emma'), new Book('Dracula')]);
    }

    public function test_shows_enum_cases(): void
    {
        $this->assertDiff('Parcel(contents: Suit::Hearts)', 'Parcel(contents: Suit::Spades)', new Parcel(1, Suit::Hearts), new Parcel(1, Suit::Spades));
    }

    public function test_shows_dates(): void
    {
        $this->assertDiff('DateTimeImmutable(2020-01-01 00:00:00.000000 +00:00)', 'DateTimeImmutable(2020-01-02 00:00:00.000000 +00:00)', new \DateTimeImmutable('2020-01-01 UTC'), new \DateTimeImmutable('2020-01-02 UTC'));
    }

    public function test_identifies_different_doubles(): void
    {
        $expected = Double::for(BookRepositoryInterface::class);
        $actual = Double::for(BookRepositoryInterface::class);

        $this->assertDiff('Double(BookRepositoryInterface)#'.spl_object_id($expected), 'Double(BookRepositoryInterface)#'.spl_object_id($actual), $expected, $actual);
    }

    public function test_identifies_different_doubles_held_by_objects(): void
    {
        $expected = Double::for(BookRepositoryInterface::class);
        $actual = Double::for(BookRepositoryInterface::class);

        $this->assertDiff(sprintf('Parcel(contents: Double(BookRepositoryInterface)#%d)', spl_object_id($expected)), sprintf('Parcel(contents: Double(BookRepositoryInterface)#%d)', spl_object_id($actual)), new Parcel(1, $expected), new Parcel(1, $actual));
    }

    public function test_identifies_different_closures(): void
    {
        $expected = fn () => 1;
        $actual = fn () => 1;

        $this->assertDiff('Closure#'.spl_object_id($expected), 'Closure#'.spl_object_id($actual), $expected, $actual);
    }

    public function test_handles_circular_objects(): void
    {
        $expected = new Parcel(1);
        $expected->setContents($expected);
        $actual = new Parcel(2);
        $actual->setContents($actual);

        $this->assertStringContainsString('Parcel(id: 1', ValueDiffer::diff($expected, $actual));
    }

    public function test_falls_back_when_no_difference_is_found(): void
    {
        $deep = static fn (int $id): Parcel => new Parcel(1, new Parcel(1, new Parcel(1, new Parcel(1, new Parcel($id)))));

        $this->assertDiff('Parcel', 'Parcel (not equal)', $deep(1), $deep(2));
    }

    private function assertDiff(string $left, string $right, mixed $expected, mixed $actual): void
    {
        $this->assertSame("- {$left}\n+ {$right}", str_replace('JMac\\Testing\\Tests\\Support\\', '', ValueDiffer::diff($expected, $actual)));
    }
}
