<?php

namespace Wexample\SymfonyRemoteRne\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyRemoteRne\Helper\RneNameHelper;

class RneNameHelperTest extends TestCase
{
    /**
     * @return list<array{string, string}>
     */
    public static function familyNames(): array
    {
        return [
            ['DUPRÉ MARTIN', 'Dupré Martin'],
            ['DUPRÉ-MARTIN', 'Dupré-Martin'],
            ['DE LA FONTAINE', 'de La Fontaine'],
            ["D'ALMEIDA", "d'Almeida"],
            ['DU', 'Du'],
            ['ÉLIE', 'Élie'],
        ];
    }

    #[DataProvider('familyNames')]
    public function testAFamilyNameReadsInASentence(string $name, string $expected): void
    {
        $this->assertSame($expected, RneNameHelper::capitalize($name));
    }

    /**
     * @return list<array{string, string}>
     */
    public static function communes(): array
    {
        return [
            ['Paris', 'de Paris'],
            ['Ajaccio', "d'Ajaccio"],
            ['Le Havre', 'du Havre'],
            ['Les Mureaux', 'des Mureaux'],
            ['La Rochelle', 'de La Rochelle'],
            ["L'Abergement-Clémenciat", "de L'Abergement-Clémenciat"],
            ['Hazebrouck', 'de Hazebrouck'],
        ];
    }

    #[DataProvider('communes')]
    public function testDeBeforeACommune(string $commune, string $expected): void
    {
        $this->assertSame($expected, RneNameHelper::of($commune));
    }
}
