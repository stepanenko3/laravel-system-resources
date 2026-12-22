<?php

namespace Stepanenko3\LaravelSystemResources\Adapters;

interface SystemResourcesInterface
{
    /**
     * Retrieve the cpu name.
     */
    public function cpuName(): string;

    /**
     * Retrieve the cpu usage as a percentage.
     */
    public function cpuResources(): float;

    /**
     * Retrieve the used ram in kilobytes.
     */
    public function ramResources(): int;

    /**
     * Retrieve the total amount of ram in kilobytes.
     */
    public function ramTotalResources(): int;

    /**
     * Retrieve the used ram from the total ram as a percentage.
     */
    public function ramUsedResourcesPercentage(): float;
}
