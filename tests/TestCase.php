<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Monolog\Handler\NullHandler;

abstract class TestCase extends BaseTestCase
{
    /**
     * Los avisos del scope y la auditoría no deben escribir archivos durante las
     * pruebas. Las que verifican el rastro lo hacen con Log::spy() o un doble.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'logging.default' => 'null',
            'logging.channels.auditoria' => ['driver' => 'monolog', 'handler' => NullHandler::class],
        ]);
    }
}
