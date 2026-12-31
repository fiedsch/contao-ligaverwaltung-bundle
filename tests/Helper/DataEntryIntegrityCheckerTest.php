<?php

declare(strict_types=1);

namespace Fiedsch\Ligaverwaltung\Tests\Helper;

use Fiedsch\Ligaverwaltung\Exception\DataNotAsExpectedException;
use Fiedsch\Ligaverwaltung\Helper\DataIntegrityChecker;
use Fiedsch\Ligaverwaltung\Tests\TestCase\DataTestCase;

class DataEntryIntegrityCheckerTest extends DataTestCase
{
    public function testHasAllRequiredKeysButNoMore(): void
    {
        // Expose protected method
        $sublass = new class extends DataIntegrityChecker {
            public function exposed(array $data, array $expectedKeys, ?string $subkey = null): bool
            {
                return $this->hasAllRequiredKeysButNoMore($data, $expectedKeys, $subkey);
            }
        };

        $this->assertTrue($sublass->exposed(['foo' => 1, 'bar' => 2, 'baz' => 3 ], ['foo', 'bar', 'baz']));
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Key foobar is not expected to exist in the data');
        $this->assertTrue($sublass->exposed(['foo' => 1, 'bar' => 2, 'baz' => 3, 'foobar' => 4 ], ['foo', 'bar', 'baz']));
    }

    public function testIsIntegerList(): void
    {
                // Expose protected method
        $sublass = new class extends DataIntegrityChecker {
            public function exposed(array $data, ?string $subkey = null): bool
            {
                return $this->isIntegerList($data, $subkey);
            }
        };

        $testdata = ['foo' => [3, 2, 1]];
        $this->assertTrue($sublass->exposed($testdata['foo'], 'foo'));

        // we also allow Strings that contain integers
        $testdata = ['foo' => ['3', '2', '1']];
        $this->assertTrue($sublass->exposed($testdata['foo'], 'foo'));

        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Data in array foo are expected to be integers!');
        $testdata = ['foo' => [3, 2, 1, 'a']];
        $this->assertTrue($sublass->exposed($testdata['foo'], 'foo'));

        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Data in array are expected to be integers!');
        $testdata = ['foo' => [3, 2, 1, 'a']];
        $this->assertTrue($sublass->exposed($testdata['foo']));
    }

    public function testIsInteger(): void
    {
        // Expose protected method
        $sublass = new class extends DataIntegrityChecker {
            public function exposed(mixed $value): bool
            {
                return $this->isInteger($value);
            }
        };

        $this->assertTrue($sublass->exposed(1));
        $this->assertTrue($sublass->exposed('1'));
    }

    public function testIsIntegerThrowsExceptionWhenAFloatIsPassed(): void
    {
        // Expose protected method
        $sublass = new class extends DataIntegrityChecker {
            public function exposed(mixed $value): bool
            {
                return $this->isInteger($value);
            }
        };

        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Value is not an integer!');
        $this->assertTrue($sublass->exposed('1.1'));
    }
    public function testIsIntegerThrowsExceptionWhenAStringIsPassed(): void
    {
        // Expose protected method
        $sublass = new class extends DataIntegrityChecker {
            public function exposed(mixed $value): bool
            {
                return $this->isInteger($value);
            }
        };

        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Value is not an integer!');
        $this->assertTrue($sublass->exposed('1a'));
    }

    public function testHasProperDataWithEmptyData(): void
    {
        $data = [];
        $this->expectException(DataNotAsExpectedException::class);
        DataIntegrityChecker::hasProperDataType($data);
    }

    public function testHasProperDataWithNonArrayData(): void
    {
        $data = 'x';
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Data is not an array!');
        DataIntegrityChecker::hasProperDataType($data);
    }

    public function testHasProperDataWithProperData(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasProperDataType($this->data_initialized));
        $this->assertTrue(DataIntegrityChecker::hasProperDataType($this->data_full));
    }

    public function testHasTopLevelKeys(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasTopLevelKeys($this->data_initialized));
        $this->assertTrue(DataIntegrityChecker::hasTopLevelKeys($this->data_full));
    }

    public function testDoesNotHaveTopLevelKeys(): void
    {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Key home does not exist!');
        unset($this->data_full['home']);
        $this->assertTrue(DataIntegrityChecker::hasTopLevelKeys($this->data_full));
    }

    public function testHasBegegnungId(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasBegegnungId($this->data_initialized));
        $this->assertTrue(DataIntegrityChecker::hasBegegnungId($this->data_full));
    }

    public function testHasNoBegegnungId(): void
    {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('begegnungId is required');
        // unset($this->data_full['begegnungId']);
        // Even if the 'begegnungId key is present, we require the stored data to be available
        $this->data_full['begegnungId'] = null;
        $this->assertTrue(DataIntegrityChecker::hasBegegnungId($this->data_full));
    }

    public function testHasNonIntegerBegegnungId(): void
    {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Value is not an integer!');
        $this->data_full['begegnungId'] = 'a';
        $this->assertTrue(DataIntegrityChecker::hasBegegnungId($this->data_full));
    }

    public function testHasSpielplanAsExpected(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasSpielplanAsExpected($this->data_full));
    }

    public function testHasSpielplanAsExpectedWithInvalidData(): void
    {
        $this->data_full['spielplan'] = ['a'];
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('spielplan entry expected to be an array');
        $this->assertTrue(DataIntegrityChecker::hasSpielplanAsExpected($this->data_full));
    }

    public function testHasHighlightsAsExpected(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasHighlightsAsExpected($this->data_initialized));
        $this->assertTrue(DataIntegrityChecker::hasHighlightsAsExpected($this->data_full));
    }

    public function testHasHighlightsKeyNotAsExpected_IllegalType(): void {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Highlight foo_2345 does not start with one80, one71, shortleg or highfinish');
        $this->data_full['highlights']['foo_2345'] = 123;
        $this->assertTrue(DataIntegrityChecker::hasHighlightsAsExpected($this->data_full));
    }

    public function testHasHighlightsKeyNotAsExpected_IllegalPlayerId(): void {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Value playerId is not an integer!');
        $this->data_full['highlights']['one80_x2345'] = 123;
        $this->assertTrue(DataIntegrityChecker::hasHighlightsAsExpected($this->data_full));
    }

    public function testHasHighlightsValueNotAsExpected_IllegalDataValue(): void {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Value data is not an integer!');
        $this->data_full['highlights']['one80_2345'] = 'ja';
        $this->assertTrue(DataIntegrityChecker::hasHighlightsAsExpected($this->data_full));
    }

    public function testHasHomeAwayAsExpected(): void {
        $this->assertTrue(DataIntegrityChecker::hasHomeAwayAsExpected($this->data_initialized, 'home'));
        $this->assertTrue(DataIntegrityChecker::hasHomeAwayAsExpected($this->data_full, 'home'));
        $this->assertTrue(DataIntegrityChecker::hasHomeAwayAsExpected($this->data_initialized, 'away'));
        $this->assertTrue(DataIntegrityChecker::hasHomeAwayAsExpected($this->data_full, 'away'));
    }

    public function testHasHomeAwayAsExpectedThrowsExceptionOnWrongKey(): void {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Parameter $team must be one of "home", "away"');
        // The parameter we pass to hasHomeAwayAsExpected() has to be either 'home' or 'away'
        $this->assertTrue(DataIntegrityChecker::hasHomeAwayAsExpected($this->data_full, 'not_expected'));
    }

    public function testHasHomeAwayAsExpectedThrowsExceptionOnMissingNoPlayerEntry_InitializedData(): void
    {
        unset($this->data_initialized['home']['available'][count($this->data_initialized['home']['available']) - 1]);
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage("The 'no player' entry in home is missing");
        $this->assertTrue(DataIntegrityChecker::hasHomeAwayAsExpected($this->data_initialized, 'home'));
    }
    public function testHasHomeAwayAsExpectedThrowsExceptionOnMissingNoPlayerEntry_FullData(): void {
        unset($this->data_full['home']['available'][count($this->data_full['home']['available'])-1]);
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage("The 'no player' entry in home is missing");
        $this->assertTrue(DataIntegrityChecker::hasHomeAwayAsExpected($this->data_full, 'home'));
    }

}
