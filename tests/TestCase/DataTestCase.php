<?php

declare(strict_types=1);

namespace Fiedsch\Ligaverwaltung\Tests\TestCase;

use PHPUnit\Framework\TestCase;

class DataTestCase extends TestCase
{
    protected array $data = [];
    public function setUp(): void
    {
        parent::setUp();

        $this->data = [
            'begegnungId' => 1234,
            'spielplan' => [
                0 => [
                    "home" => [],
                    "away" => [],
                    "scores" => [
                        "home" => 0,
                        "away" => 2,
                    ],
                    "result" => "0:2",
                ],
            ],
            'home' => [
                "key" => "home",
                "name" => "Team 42",
                "available" => [ // der letzte Eintrag muss der Eintrag für die Auswahl "kein Spieler" sein
                    [
                        "name" => "Player Name",
                        "id" => 12345,
                        "pass" => 42
                    ],
                    // ...
                    [
                        "name" => "kein Spieler",
                        "id" => 0,
                        "pass" => 0
                    ]
                ],
                "lineup" => [42,19,123,5,8],
                "played" => [] // TODO
            ],
            'away' => [
                "key" => "away",
                "name" => "The other Team",
                "available" => [
                    [
                        "name" => "Another Name",
                        "id" => 12300,
                        "pass" => 32
                    ],
                    // ...
                    [
                        "name" => "kein Spieler",
                        "id" => 0,
                        "pass" => 0
                    ]
                ],
                "lineup" => [],
                "played" => []
            ],
            'highlights' => [
                'one80_1234' => 2,
                'shortleg_1234' => '2, 3,4, ' // real world data with trailing comma is handled in DataEntrySaver::handleHighlights(), so we expect this to be valid data here
            ]
        ];
    }

}
