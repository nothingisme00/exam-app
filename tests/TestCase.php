<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Skema memakai tipe ENUM PostgreSQL. Tanpa baris ini, menyegarkan database
    // uji hanya membuang tabelnya dan tipe ENUM lama tertinggal.
    protected $dropTypes = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
