<?php

namespace Stepanenko3\LaravelSystemResources\Tests;

use Illuminate\Support\Facades\Cache;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Stepanenko3\LaravelSystemResources\Facades\SystemResources;
use Stepanenko3\LaravelSystemResources\SystemResourcesServiceProvider;

class FacadeTest extends TestCase
{
    #[Test]
    public function the_facade_returns_numbers_and_caches_history(): void
    {
        $this->assertIsFloat(SystemResources::disk());
        $this->assertGreaterThan(0, SystemResources::diskTotal());
        $this->assertGreaterThan(0, SystemResources::diskUsed());
        $this->assertGreaterThan(0, SystemResources::diskFree());

        if (PHP_OS_FAMILY === 'Linux') {
            $this->assertGreaterThan(0, SystemResources::ram());
            $this->assertGreaterThan(0, SystemResources::ramUsed());
            $this->assertGreaterThan(SystemResources::ramUsed(), SystemResources::ramTotal());
            $this->assertNotSame('', SystemResources::cpuName());
            $this->assertGreaterThanOrEqual(0, SystemResources::cpu());

            // Percentages are floats; caching them must not hit the old int-only parameter.
            $this->assertCount(1, Cache::get('ram_resources'));
            $this->assertCount(1, Cache::get('cpu_resources'));
        }

        $this->assertCount(1, Cache::get('disk_resources'));
    }

    #[Test]
    public function the_history_is_a_plain_array_capped_at_twelve_values(): void
    {
        // A file cache really serializes; Laravel 13 apps also forbid unserializing objects.
        config(['cache.default' => 'file', 'cache.serializable_classes' => false]);
        Cache::forget('disk_resources');

        // Left behind by older versions of this package.
        Cache::forever('disk_resources', collect([1, 2]));

        foreach (range(1, 14) as $i) {
            SystemResources::disk();
        }

        $history = Cache::get('disk_resources');
        $this->assertIsArray($history);
        $this->assertCount(12, $history);
        $this->assertSame(range(0, 11), array_keys($history));

        Cache::forget('disk_resources');
    }

    protected function getPackageProviders($app): array
    {
        return [SystemResourcesServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['SystemResources' => SystemResources::class];
    }
}
