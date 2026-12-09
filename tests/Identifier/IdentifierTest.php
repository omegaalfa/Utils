<?php

declare(strict_types=1);

namespace Tests\Identifier;

use InvalidArgumentException;
use Omegaalfa\Utils\Identifier\Ulid;
use Omegaalfa\Utils\Identifier\Uuid;
use PHPUnit\Framework\TestCase;

final class IdentifierTest extends TestCase
{
    public function testGeneratesValidUuidVersionSeven(): void
    {
        $uuid = Uuid::v7();

        self::assertTrue(Uuid::isValid($uuid));
        self::assertSame('7', $uuid[14]);
        self::assertContains($uuid[19], ['8', '9', 'a', 'b']);
        self::assertSame(36, strlen($uuid));
    }

    public function testUuidContainsProvidedTimestampAndSortsByTime(): void
    {
        $first = Uuid::v7(1_700_000_000_000);
        $second = Uuid::v7(1_700_000_000_001);

        self::assertSame(1_700_000_000_000, Uuid::timestamp($first));
        self::assertLessThan(0, strcmp($first, $second));
    }

    public function testUuidRoundTripsTimestampBoundaries(): void
    {
        $maximum = 281_474_976_710_655;

        self::assertSame(0, Uuid::timestamp(Uuid::v7(0)));
        self::assertSame($maximum, Uuid::timestamp(Uuid::v7($maximum)));
        self::assertStringStartsWith('000000000001', str_replace('-', '', Uuid::v7(1)));
        self::assertStringStartsWith('ffffffffffff', str_replace('-', '', Uuid::v7($maximum)));
        self::assertTrue(Uuid::isValid(strtoupper(Uuid::v7(0))));
        self::assertFalse(Uuid::isValid('80000000-0000-7000-7000-000000000000'));
    }

    public function testUuidRandomComponentsProduceUniqueValues(): void
    {
        self::assertNotSame(
            Uuid::v7(1_700_000_000_000),
            Uuid::v7(1_700_000_000_000),
        );
    }

    public function testUuidRejectsInvalidInputAndTimestamp(): void
    {
        self::assertFalse(Uuid::isValid('not-a-uuid'));

        try {
            Uuid::v7(-1);
            self::fail('Negative timestamp should be rejected.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        Uuid::timestamp('550e8400-e29b-41d4-a716-446655440000');
    }

    public function testGeneratesCanonicalUlid(): void
    {
        $ulid = Ulid::generate();

        self::assertTrue(Ulid::isValid($ulid));
        self::assertSame(26, strlen($ulid));
        self::assertSame(strtoupper($ulid), $ulid);
    }

    public function testUlidContainsProvidedTimestampAndSortsByTime(): void
    {
        $first = Ulid::generate(1_700_000_000_000);
        $second = Ulid::generate(1_700_000_000_001);

        self::assertSame(1_700_000_000_000, Ulid::timestamp($first));
        self::assertLessThan(0, strcmp($first, $second));
    }

    public function testUlidRoundTripsTimestampBoundariesAndRejectsOverflowBits(): void
    {
        $maximum = 281_474_976_710_655;

        self::assertSame(0, Ulid::timestamp(Ulid::generate(0)));
        self::assertSame($maximum, Ulid::timestamp(Ulid::generate($maximum)));
        self::assertStringStartsWith('0000000001', Ulid::generate(1));
        self::assertStringStartsWith('7ZZZZZZZZZ', Ulid::generate($maximum));
        self::assertFalse(Ulid::isValid('80000000000000000000000000'));
        self::assertFalse(Ulid::isValid(Ulid::generate() . '0'));
    }

    public function testUlidRandomComponentsProduceUniqueValues(): void
    {
        self::assertNotSame(
            Ulid::generate(1_700_000_000_000),
            Ulid::generate(1_700_000_000_000),
        );
    }

    public function testUlidRejectsAmbiguousAndInvalidValues(): void
    {
        self::assertFalse(Ulid::isValid('01ARZ3NDEKTSV4RRFFQ69G5FAI'));
        self::assertFalse(Ulid::isValid(strtolower(Ulid::generate())));

        try {
            Ulid::generate(281_474_976_710_656);
            self::fail('Oversized timestamp should be rejected.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        Ulid::timestamp('invalid');
    }
}
