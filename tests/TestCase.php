<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Tests;

use Elmenofy\HijriEgypt\Facades\Hijri;
use Elmenofy\HijriEgypt\HijriServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [HijriServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Hijri' => Hijri::class];
    }
}
