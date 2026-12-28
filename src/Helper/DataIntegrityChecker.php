<?php

declare(strict_types=1);

namespace Fiedsch\Ligaverwaltung\Helper;

use Fiedsch\Ligaverwaltung\Exception\DataNotAsExpectedException;
class DataIntegrityChecker
{
    /**
     * Helper method for array structure: are all required keys available and do we have only these?
     *
     * @throws DataNotAsExpectedException
     */
    protected static function hasAllRequiredKeysButNoMore(array $data, array $expectedKeys, ?string $subkey = null): bool
    {
        foreach ($expectedKeys as $key) {
            if (!isset($data[$key])) {
                return throw new DataNotAsExpectedException('Key ' .  ($subkey ? $subkey.'.'.$key : $key) . ' does not exist!');
            }
        }
        // Es dürfen aber keine weiteren Daten (Array Keys) existieren
        foreach (array_keys($data) as $key) {
            if (!in_array($key, $expectedKeys, true)) {
                throw new DataNotAsExpectedException('Key '. ($subkey ? $subkey.'.'.$key : $key) .' is not expected to exist in the data');
            }
        }
        return true;
    }

    /*
     * Haben wir überhaupt Daten?
     * Diese müss(t)en -- zumindest in der Grundstruktur -- vorliegen, da DataEntrySaver::augment() in
     * BegegnungDataEntryForm::getData() // Backend Begegnungserfassungs-Widget
     * bzw.
     * SpielberichtErfassungController::handlePostData() // Frontend Begegnungserfassung
     * aufgerufen wurde. Damit darf $data nie leer sein.
     */

    /**
     * @throws DataNotAsExpectedException
     */
    public static function hasData(array $data): bool
    {
        if (empty($data)) {
            throw new DataNotAsExpectedException('Data not expected to be empty!');
        }

        return true;
    }

    /**
     * @throws DataNotAsExpectedException
     */
    public static function hasTopLevelKeys(array $data): bool
    {
        $expectedKeys = ['begegnungId', 'spielplan', 'home', 'away', 'highlights'];
        self::hasAllRequiredKeysButNoMore($data, $expectedKeys, null);

        return true;
    }

    public static function hasBegegnungId(array $data): bool
    {
        if (empty($data['begegnungId']) || !filter_var($data['begegnungId'], FILTER_VALIDATE_INT)) {
            throw new DataNotAsExpectedException('Begegnung id is required and expected to be an integer');
        }

        return true;
    }

    /**
     * @throws DataNotAsExpectedException
     */
    public static function hasSpielplanAsExpected(array $data): bool
    {
        // Spielplan (inkl. Ergebnissen): numerisch indexierter Array mit Einträgen der Form
        // [
        //    "home" => [ int ] für Einzel oder [ int, int ] bei Doppeln
        //    "away" => wie "home"
        //    "scores" => [ "home" => int, "away" => int ]
        //    "result" => string|null> // Muster für den string: "<int>:<int>"
        // ]
        $spielplanData = $data['spielplan'];
        if (empty($spielplanData) || !is_array($spielplanData) || empty($spielplanData)) {
            throw new DataNotAsExpectedException('spielplan is required and expected to be a non empty array');
        }
        foreach ($spielplanData as $entry) {
            self::hasAllRequiredKeysButNoMore($entry, ['home', 'away', 'scores', 'result'], 'spielplan');
        }
        // TODO detailliertere Checks von (z.B.) spielplan.i.scores

        // Daten zum Home und zum Away Team
        // [
        //     "key" => "home", // bzw. "away"
        //     "name" => "Mannschaftsname",
        //     "available" => // numerisch indexierter Array mit Einträgen der Form
        //                    // [
        //                    //     "name" => "Name des Spielers",
        //                    //     "id" => int,
        //                    //     "pass" => int,
        //                    // ]
        //     "lineup" // numerisch indexierter Array mit <int> IDs passend zu available[]['id'] oder 0 für "kein Spieler aufgestellt
        //     "played" => // numerisch indexierter Array mit Einträgen der Form
        //                 // [
        //                 //     "ids" // numerisch indexierter Array mit int Einträgen "Lineup-Position" des eingesetzten Spielers (Index in lineup)
        //                 //     "slot" => int // Position, an der das Spiel gespielt wurde (einsbasiert)
        //                 // ]
        foreach (['home', 'away'] as $homeaway) {
            $homeAwayData = $data[$homeaway];
            if (empty($homeAwayData) || !is_array($homeAwayData) || empty($homeAwayData)) {
                throw new DataNotAsExpectedException($homeaway . ' is required and expected to be a non empty array');
            }
            self::hasAllRequiredKeysButNoMore($homeAwayData, ['key', 'name', 'available', 'lineup', 'played'], $homeaway);
            // Subkeys
            // 1) available
            foreach ($homeAwayData['available'] as $entry) {
                self::hasAllRequiredKeysButNoMore($entry, ['name', 'id', 'pass'], $homeaway . '.available');
            }
            // der letzte Eintrag muss der Eintrag für die Auswahl "kein Spieler" sein
            $testData = $homeAwayData['available'];
            $lastAvailableEntry = $testData[count($testData) - 1];
            if (empty($lastAvailableEntry)
                || (int)$lastAvailableEntry['id'] !== 0 // Note the type cast (we might have "0"
                || (int)$lastAvailableEntry['pass'] !== 0 // see above
            ) {
                throw new DataNotAsExpectedException("The 'no player' entry in $homeaway is missing");
            }
            // TODO 2) lineup
            // TODO 3) played
        }
        // TODO detailliertere Checks von (z.B.) {home,away}.available

        return true;
    }

    /**
     * 1) array keys müssen dem Muster <highlight-type>_<spieler-ID> entsprechen.
     * Bsp.: 'one80_12345'.
     * TODO: Konstanten für ['one80', 'one71', 'shortleg', 'highfinish'] einführen
     * 2) zugeordnete Werte müssen integer sein, außer shortleg_...,
     * das eine kommaseparierte Liste von integers enthält
     *
     * @throws DataNotAsExpectedException
     */
    public static function hasHighlightsAsExpected(array $data): bool
    {
        // Keine Highlights. Auch schlecht gespielt, aber technisch OK.
        if (empty($data['highlights'])) {
            return true;
        }

        foreach ($data['highlights'] as $key => $value)
        {
            list($prefix, $suffix) = explode('_', $key);

            if (empty($prefix) || empty($suffix)) {
                throw new DataNotAsExpectedException('Highlight ' . $key . ' is not as expected.');
            }

            if (!in_array($prefix, ['one80', 'one71', 'shortleg', 'highfinish'])) {
                throw new DataNotAsExpectedException('Highlight ' . $key . ' does not start with one80, one71, shortleg or highfinish');
            }

            if (in_array($prefix, ['one80', 'one71'])) {
                if (!filter_var($suffix, FILTER_VALIDATE_INT)) {
                    throw new DataNotAsExpectedException('Highlight ' . $key . ' does have a proper player value');
                }
                if (!filter_var($value, FILTER_VALIDATE_INT)) {
                    throw new DataNotAsExpectedException('Highlight ' . $key . ' does have a proper data value '. $value);
                }
            }

            if (in_array($prefix, ['highfinish', 'shortleg'])) {
                if (!filter_var($suffix, FILTER_VALIDATE_INT)) {
                    throw new DataNotAsExpectedException('Highlight ' . $key . ' does have a proper player value');
                }

                // Logic/cleanup as in DataEntrySaver: entries are a comma separated list of numbers
                $value = preg_replace('/[^\d,]/', '', $value);

                $entries = explode(',', $value);
                $nonEmptyEntries = array_filter($entries, fn($el) => $el !== ''); // possibly caused ba a trailing comma
                foreach ($nonEmptyEntries as $entry) {
                    if (!filter_var($entry, FILTER_VALIDATE_INT)) {
                        throw new DataNotAsExpectedException('Highlight ' . $key . ' does have a proper data value.');
                    }
                }
            }
        }

        return true;
    }

    /**
     * @throws DataNotAsExpectedException
     */
    public static function hasHomeAwayAsExpected(array $data, string $team): bool {
        if (!in_array($team, ['home', 'away'])) {
            throw new DataNotAsExpectedException('Parameter $team must be one of "home", "away"');
        }

        // TODO

        return true;
    }
}
