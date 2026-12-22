<?php

namespace Stepanenko3\LaravelSystemResources\Adapters;

class MacSystemResources extends Driver
{
    public function cpuName(): string
    {
        return $this->run('sysctl -n machdep.cpu.brand_string');
    }

    public function cpuResources(): float
    {
        // "CPU usage: 11.59% user, 13.83% sys, 74.57% idle"
        if (preg_match('/([\d.]+)%\s*idle/', $this->run('top -l 1 -n 0'), $matches)) {
            return $this->clampPercentage(100 - (float) $matches[1]);
        }

        return 0.0;
    }

    /**
     * Used memory as Activity Monitor counts it: app (active) + wired + compressed.
     */
    public function ramResources(): int
    {
        $vmStat = $this->run('vm_stat');

        $pageSize = preg_match('/page size of (\d+) bytes/', $vmStat, $matches)
            ? (int) $matches[1]
            : 4096;

        $pages = 0;

        foreach (['Pages active', 'Pages wired down', 'Pages occupied by compressor'] as $key) {
            if (preg_match('/^' . preg_quote($key, '/') . ':\s+(\d+)/m', $vmStat, $matches)) {
                $pages += (int) $matches[1];
            }
        }

        return intdiv($pages * $pageSize, 1024);
    }

    public function ramTotalResources(): int
    {
        return intdiv((int) $this->run('sysctl -n hw.memsize'), 1024);
    }
}
