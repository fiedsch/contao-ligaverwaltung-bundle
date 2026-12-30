<?php

declare(strict_types=1);

namespace Fiedsch\Ligaverwaltung\Tests\TestCase;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

class DataTestCase extends TestCase
{
    protected array $data_initialized = [];
    protected array $data_full = [];
    public function setUp(): void
    {
        parent::setUp();

        $this->data_full = Yaml::parseFile(__DIR__ . '/../fixtures/data/begegnung_data.yaml');
        $this->data_initialized = Yaml::parseFile(__DIR__ . '/../fixtures/data/begegnung_data_initial.yaml');
    }
}
