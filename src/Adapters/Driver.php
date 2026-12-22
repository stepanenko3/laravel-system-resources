<?php

namespace Stepanenko3\LaravelSystemResources\Adapters;

abstract class Driver implements SystemResourcesInterface
{
    public function ramUsedResourcesPercentage(): float
    {
        $total = $this->ramTotalResources();

        return $total > 0
            ? round($this->ramResources() / $total * 100, 2)
            : 0.0;
    }

    /**
     * Run a shell command and return its trimmed output ('' when it fails
     * or when shell_exec() is disabled).
     */
    protected function run(
        string $command,
    ): string {
        if (!function_exists('shell_exec')) {
            return '';
        }

        return trim((string) @shell_exec($command . ' 2>/dev/null'));
    }

    protected function readFile(
        string $path,
    ): string {
        return is_readable($path)
            ? (string) @file_get_contents($path)
            : '';
    }

    protected function clampPercentage(
        float $value,
    ): float {
        return round(max(0.0, min(100.0, $value)), 2);
    }
}
