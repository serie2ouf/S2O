<?php

namespace App\Tests\Entity;

use App\Entity\Musique;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MusiqueTest extends TestCase
{
    #[DataProvider('durees')]
    public function testDureeFormatee(?int $secondes, ?string $attendu): void
    {
        self::assertSame($attendu, (new Musique())->setDureeSecondes($secondes)->getDureeFormatee());
    }

    public static function durees(): iterable
    {
        yield 'inconnue' => [null, null];
        yield 'zéro' => [0, null];
        yield 'minutes' => [245, '4:05'];
        yield 'heures' => [3725, '1:02:05'];
    }
}
