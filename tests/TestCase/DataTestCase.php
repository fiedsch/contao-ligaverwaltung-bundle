<?php

declare(strict_types=1);

namespace Fiedsch\Ligaverwaltung\Tests\TestCase;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

class DataTestCase extends TestCase
{
    protected array $data = [];
    public function setUp(): void
    {
        parent::setUp();

        $this->data = Yaml::parseFile(__DIR__ . '/../fixtures/data/begegnung_data.yaml');
    }
}
