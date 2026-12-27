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
        DataEntrySaver::assureDataIntegrity($data);
    }

    public function testAssureDataIntegrityWithNonEmptyData(): void
    {
        $this->assertEquals($this->data, DataEntrySaver::assureDataIntegrity($this->data));
    }
}
