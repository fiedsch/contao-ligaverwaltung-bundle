<?php

declare(strict_types=1);

namespace Fiedsch\Ligaverwaltung\Tests\Helper;

use Fiedsch\Ligaverwaltung\Tests\TestCase\DataTestCase;
use Fiedsch\Ligaverwaltung\Exception\DataNotAsExpectedException;
use Fiedsch\Ligaverwaltung\Helper\DataEntrySaver;

class DataEntrySaverTest extends DataTestCase
{
    public function testAssureDataIntegrityWithEmptyData(): void
    {
        $data = [];
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Data not expected to be empty!');
        DataEntrySaver::assureDataIntegrity($data);
    }

    public function testAssureDataIntegrityWithNonEmptyButNotProperData(): void
    {
        $data = 'we would expect an array here';
        $this->expectException(DataNotAsExpectedException::class);
        $this->expectExceptionMessage('Data is not an array!');
        DataEntrySaver::assureDataIntegrity($data);
    }

    public function testAssureDataIntegrityWithNonEmptyData(): void
    {
        $this->assertEquals($this->data_full, DataEntrySaver::assureDataIntegrity($this->data_full));
    }

    public function testAssureDataIntegrityWithInitialData(): void
    {
        $this->assertEquals($this->data_initialized, DataEntrySaver::assureDataIntegrity($this->data_initialized));
    }

    public function testFixHighlights(): void
    {
        $data = $this->data_full;
        $subclass = new class extends DataEntrySaver {
            public function exposed(array &$data): void
            {
                self::fixHighlights($data);
            }
        };

        $numHighlightsBeforeAdd = count($data['highlights']);
        // Add an empty entry, which has to be removed by DataEntrySaver::fixHighlights()
        $data['highlights']['one80_54321'] = '';
        // this call should remove the entry we just added
        $subclass->exposed($data);
        $this->assertEquals($numHighlightsBeforeAdd, count($data['highlights']));
    }
}
