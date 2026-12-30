<?php

declare(strict_types=1);

namespace Fiedsch\Ligaverwaltung\Tests\Helper;

use Fiedsch\Ligaverwaltung\Exception\DataNotAsExpectedException;
use Fiedsch\Ligaverwaltung\Helper\DataIntegrityChecker;
use Fiedsch\Ligaverwaltung\Tests\TestCase\DataTestCase;

class DataEntryIntegrityCheckerTest extends DataTestCase
{
    public function testHasDataWithEmptyData(): void
    {
        $data = [];
        $this->expectException(DataNotAsExpectedException::class);
        DataIntegrityChecker::hasData($data);
    }

    public function testHasDataWithNonEmptyData(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasData($this->data));
    }

    public function testHasBegegnungId(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasBegegnungId($this->data));
    }

    public function testHasNoBegegnungId(): void
    {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Begegnung id is required and expected to be an integer');
        unset($this->data['begegnungId']);
        $this->assertTrue(DataIntegrityChecker::hasBegegnungId($this->data));
    }

    public function testHasTopLevelKeys(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasTopLevelKeys($this->data_full));
    }

    public function testDoesNotHaveTopLevelKeys(): void
    {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Key home does not exist!');
        unset($this->data_full['home']);
        $this->assertTrue(DataIntegrityChecker::hasTopLevelKeys($this->data_full));
    }

    public function testHasSpielplanAsExpected(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasSpielplanAsExpected($this->data_full));
    }

    // TODO public function testHasSpielplanNotAsExpected(): void { }

    public function testHasHighlightsAsExpected(): void
    {
        $this->assertTrue(DataIntegrityChecker::hasHighlightsAsExpected($this->data_full));
    }

    public function testHasHighlightsKeyNotAsExpected_illegalType(): void {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Highlight foo_2345 does not start with one80, one71, shortleg or highfinish');
        $this->data_full['highlights']['foo_2345'] = 123;
        $this->assertTrue(DataIntegrityChecker::hasHighlightsAsExpected($this->data_full));
    }

    public function testHasHighlightsKeyNotAsExpected_illegalPlayerId(): void {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Highlight one80_x2345 does have a proper player value');
        $this->assertTrue(DataIntegrityChecker::hasHighlightsAsExpected($this->data));
        $this->data_full['highlights']['one80_x2345'] = 123;
    }

    public function testHasHighlightsValueNotAsExpected_illegalDataValue(): void {
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Highlight one80_2345 does have a proper data value');
        $this->assertTrue(DataIntegrityChecker::hasHighlightsAsExpected($this->data));
        $this->data_full['highlights']['one80_2345'] = 'ja';
    }

    public function testHasHomeAsExpected(): void {
    }

    public function testHasAwayAsExpected(): void {
    }

}
