<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Unit;

use Anmeldung\Service\SlotGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SlotGeneratorTest extends TestCase
{
    /** @return iterable<string, array{string, int, list<string>}> */
    public static function periods(): iterable
    {
        yield 'exact fit' => ['09:00', 20, ['08:00-08:20', '08:20-08:40', '08:40-09:00']];
        yield 'rest is dropped' => ['08:50', 20, ['08:00-08:20', '08:20-08:40']];
        yield 'too short' => ['08:10', 20, []];
        yield 'end before start' => ['07:00', 20, []];
    }

    /** @param list<string> $expected */
    #[DataProvider('periods')]
    public function testSplit(string $end, int $minutes, array $expected): void
    {
        $slots = SlotGenerator::split(new \DateTimeImmutable('2027-02-01 08:00'), new \DateTimeImmutable("2027-02-01 $end"), $minutes);

        self::assertSame($expected, array_map(static fn (array $s): string => $s[0]->format('H:i') . '-' . $s[1]->format('H:i'), $slots));
    }

    public function testRejectsNonPositiveDuration(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        SlotGenerator::split(new \DateTimeImmutable('08:00'), new \DateTimeImmutable('09:00'), 0);
    }
}
