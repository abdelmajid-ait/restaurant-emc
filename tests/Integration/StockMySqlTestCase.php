<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Tests\Support\CatalogueStock;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class StockMySqlTestCase extends KernelTestCase
{
    use CatalogueStock;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->preparerCatalogue();
    }
}
