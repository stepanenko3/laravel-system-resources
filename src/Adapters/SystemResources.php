<?php

namespace Stepanenko3\LaravelSystemResources\Adapters;

use Illuminate\Support\Facades\Cache;

class SystemResources
{
    private ?SystemResourcesInterface $driver = null;

    /**
     * Contains all the eligible drivers and their implementations.
     *
     * @var array<string, class-string<SystemResourcesInterface>>
     */
    private $eligible_drivers = [
        'mac' => MacSystemResources::class,
        'linux' => LinuxSystemResources::class,
        'windows' => WindowsSystemResources::class,
    ];

    /**
     * Retrieve the cpu name.
     *
     * @return int
     */
    public function cpuName()
    {
        return $this->getDriver()->cpuName();
    }

    /**
     * Retrieve the cpu usage.
     *
     * @return int
     */
    public function cpuResources()
    {
        $usage = $this->getDriver()->cpuResources();

        $this->cacheResources('cpu', $usage);

        return $usage;
    }

    /**
     * Retrieve the used resources from the total resources as a percentage.
     *
     * @return int
     */
    public function ramResources()
    {
        $usage = $this->getDriver()->ramUsedResourcesPercentage();

        $this->cacheResources('ram', $usage);

        return $usage;
    }

    /**
     * Retrieve the free resources.
     *
     * @return int
     */
    public function ramFreeResources()
    {
        $usage = $this->getDriver()->ramTotalResources() - $this->getDriver()->ramResources();

        $this->cacheResources('ram_free', $usage);

        return $usage;
    }

    /**
     * Retrieve the used resources from the total resources as a percentage.
     *
     * @return int
     */
    public function ramUsedResources()
    {
        $usage = $this->getDriver()->ramResources();

        $this->cacheResources('ram_used', $usage);

        return $usage;
    }

    /**
     * Retrieve the used resources from the total resources as a percentage.
     *
     * @return int
     */
    public function ramTotalResources()
    {
        $usage = $this->getDriver()->ramTotalResources();

        $this->cacheResources('ram_total', $usage);

        return $usage;
    }

    /**
     * Retrieve the used resources from the total resources as a percentage.
     *
     * @return int
     */
    public function diskResource()
    {
        $total = (float) disk_total_space('/');
        $usage = $total > 0 ? round(($total - (float) disk_free_space('/')) / $total * 100, 2) : 0.0;

        $this->cacheResources('disk', $usage);

        return $usage;
    }

    /**
     * Retrieve the used resources from the total resources as a percentage.
     *
     * @return int
     */
    public function diskUsedResources()
    {
        $usage = disk_total_space('/') - disk_free_space('/');

        $this->cacheResources('disk_used', $usage);

        return $usage;
    }

    /**
     * Retrieve the used resources from the total resources as a percentage.
     *
     * @return int
     */
    public function diskFreeResources()
    {
        $usage = disk_free_space('/');

        $this->cacheResources('disk_free', $usage);

        return $usage;
    }

    /**
     * Retrieve the used resources from the total resources as a percentage.
     *
     * @return int
     */
    public function diskTotalResources()
    {
        $usage = disk_total_space('/');

        $this->cacheResources('disk_total', $usage);

        return $usage;
    }

    /**
     * Cache the resource results so on refresh we don't have to wait for data to come in.
     */
    private function cacheResources(string $resource, int | float $usage): void
    {
        $path = "{$resource}_resources";

        // Plain arrays only: Laravel 13 apps refuse to unserialize objects from the cache by default
        // (cache.serializable_classes = false), and older versions of this package stored a Collection.
        $cached = Cache::get($path);
        $history = is_array($cached) ? array_values($cached) : [];
        $history[] = $usage;

        Cache::forever($path, array_slice($history, -12));
    }

    /**
     * Return the driver instance of the server.
     */
    private function getDriver(): SystemResourcesInterface
    {
        $driver = match (PHP_OS_FAMILY) {
            'Windows' => 'windows',
            'Darwin' => 'mac',
            default => 'linux',
        };

        return $this->driver ??= new $this->eligible_drivers[$driver]();
    }
}
