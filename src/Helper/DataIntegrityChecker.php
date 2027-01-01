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
            if (!array_key_exists($key, $data)) {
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

    protected static function isIntegerList(array $data, ?string $subkey = ''): bool
    {
        if (!array_is_list($data)) {
            return throw new DataNotAsExpectedException('Data ' .($subkey ? "in $subkey" : '') . ' is expected to be a list!');
        }
        foreach ($data as $entry) {
            if (filter_var($entry, FILTER_VALIDATE_INT) === false) {
                return throw new DataNotAsExpectedException('Data in array' . ($subkey ? " $subkey" : '') . ' are expected to be integers!');
            }
        }

        return true;
    }

    protected static function isInteger(mixed $value, ?string $subkey = ''): bool
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            return throw new DataNotAsExpectedException('Value '. ($subkey ? "$subkey " : '') . 'is not an integer!');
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
    public static function hasProperDataType(mixed $data): bool
    {
        if (!is_array($data)) {
            throw new DataNotAsExpectedException('Data is not an array!');
        }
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
        if (empty($data['begegnungId'])) {
            throw new DataNotAsExpectedException('begegnungId is required');
        }
        self::isInteger($data['begegnungId']);

        return true;
    }

    /**
     * Spielplan (inkl. Ergebnissen): numerisch indexierter Array mit Einträgen der Form
     * [
     *    "home" => [ int ] für Einzel oder [ int, int ] bei Doppeln
     *    "away" => wie "home"
     *    "scores" => [ "home" => int, "away" => int ]
     *    "result" => string|null // Muster für den string: "<int>:<int>"
     * ]
     *
     * @throws DataNotAsExpectedException
     */
    public static function hasSpielplanAsExpected(array $data): bool
    {
        $spielplanData = $data['spielplan'];
        if (empty($spielplanData) || !is_array($spielplanData) || empty($spielplanData)) {
            throw new DataNotAsExpectedException('spielplan is required and expected to be a non empty array');
        }
        foreach ($spielplanData as $entry) {
            if (!is_array($entry)) {
                throw new DataNotAsExpectedException('spielplan entry expected to be an array');
            }
            self::hasAllRequiredKeysButNoMore($entry, ['home', 'away', 'scores', 'result'], 'spielplan');
            self::hasAllRequiredKeysButNoMore($entry['scores'], ['home', 'away'], 'spielplan.scores');

            self::isIntegerList($entry['home'], 'spielplan.home');
            self::isIntegerList($entry['away'], 'spielplan.away');

            if (null !== $entry['result'] && !preg_match('/^\d+:\d+$/', $entry['result'])) {
                throw new DataNotAsExpectedException('spielplan.i.result not as expected');
            }
        }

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
        // Keine Highlights. Schlecht gespielt, aber technisch OK.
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

            // Bsp.: "one80_12345" => 3 <=> Spieler mit der ID 12345 hat 3 one80-Highlights
            if (in_array($prefix, ['one80', 'one71'])) {
                self::isInteger($suffix, 'playerId'); // 12345 im obigen Beispiel
                self::isInteger($value, 'data'); // 3 im obigen Beispiel
            }

            if (in_array($prefix, ['highfinish', 'shortleg'])) {
                self::isInteger($suffix, 'playerId'); // siehe obiges one80 Beispiel

                // Logic/cleanup as in DataEntrySaver: entries are a comma separated list of numbers
                $value = preg_replace('/[^\d,]/', '', $value);

                $entries = explode(',', $value);
                $nonEmptyEntries = array_filter($entries, fn($el) => $el !== ''); // empty entries may be possible, if we have a trailing comma
                // Note: the above would also take care of the shortcoming in the vue app, which does not remove entries in 'highlights' that have
                // been changed from a value to the empty string (i.e. deleted in the data entry form). This why only some tests for highlights failed :-o)
                /** @see DataEntrySaver::fixHighlights() */
                self::isIntegerList($nonEmptyEntries, 'highfinish|shortleg');
            }
        }

        return true;
    }

    /**
     * Daten zum Home und zum Away Team
     * [
     *     "key" => "home", // bzw. "away"
     *     "name" => "Mannschaftsname",
     *     "available" => // numerisch indexierter Array mit Einträgen der Form
     *                    // [
     *                    //     "name" => "Name des Spielers",
     *                    //     "id" => int,
     *                    //     "pass" => int,
     *                    // ]
     *     "lineup" // numerisch indexierter Array mit <int> IDs passend zu available[]['id'] oder 0 für "kein Spieler aufgestellt
     *     "played" => // numerisch indexierter Array mit Einträgen der Form
     *                 // [
     *                 //     "ids" // numerisch indexierter Array mit int Einträgen "Lineup-Position" des eingesetzten Spielers (Index in lineup)
     *                 //     "slot" => int // Position, an der das Spiel gespielt wurde (einsbasiert)
     *                 // ]
     *
     * @throws DataNotAsExpectedException
     */
    public static function hasHomeAwayAsExpected(array $data, string $team): bool {
        if (!in_array($team, ['home', 'away'])) {
            throw new DataNotAsExpectedException('Parameter $team must be one of "home", "away"');
        }

        $teamData = $data[$team];
        if (empty($teamData) || !is_array($teamData) || empty($teamData)) {
            throw new DataNotAsExpectedException('Data for key '. $team . ' is required and expected to be a non empty array');
        }
        self::hasAllRequiredKeysButNoMore($teamData, ['key', 'name', 'available', 'lineup', 'played'],  $team);

        // Subkeys

        // 1) available
        foreach ($teamData['available'] as $entry) {
            self::hasAllRequiredKeysButNoMore($entry, ['name', 'id', 'pass'], $team . '.available');
        }
        // der letzte Eintrag muss der Eintrag für die Auswahl "kein Spieler" sein
        $testData = $teamData['available'];
        $lastAvailableEntry = $testData[count($testData) - 1];
        if (empty($lastAvailableEntry)
            || (int)$lastAvailableEntry['id'] !== 0 // Note the type cast (we might have "0")
            || (int)$lastAvailableEntry['pass'] !== 0 // see above
        ) {
            throw new DataNotAsExpectedException("The 'no player' entry in $team is missing");
        }

        // 2) lineup
        if (!array_is_list($teamData['lineup'])
            || $teamData['lineup'] !== array_filter($teamData['lineup'], fn($el) => filter_var($el, FILTER_VALIDATE_INT) !== false)
        ) {
            throw new DataNotAsExpectedException("Data in $team"."['lineup'] must be integers only");
        };

        // 3) played
        if (!array_is_list($teamData['played'])) {
            throw new DataNotAsExpectedException("Data in $team"."['played'] not as expected (not a list)");
        }
        foreach ($teamData['played'] as $entry) {
            self::hasAllRequiredKeysButNoMore($entry, ['ids', 'slot'], $team . '.played.i');
            self::isIntegerList($entry['ids'], "$team.played.i.ids");
            self::isInteger($entry['slot'], "$team.played.i.slot");
        }

        return true;
    }
}
