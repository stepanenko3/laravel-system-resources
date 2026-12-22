<?php

namespace Stepanenko3\LaravelSystemResources\Adapters;

/**
 * Reads /proc directly, so it works without `free`, `top` or shell_exec()
 * (for example in Alpine containers).
 */
class LinuxSystemResources extends Driver
{
    /**
     * Time between the two /proc/stat samples used to measure cpu usage.
     */
    public int $cpuSampleMicroseconds = 200_000;

    public function cpuName(): string
    {
        $cpuinfo = $this->readFile('/proc/cpuinfo');

        // Case-sensitive: "Processor" (old ARM kernels) is the CPU name, "processor" is just the core number.
        foreach (['model name', 'Hardware', 'Processor', 'cpu model', 'uarch'] as $key) {
            if (preg_match('/^' . preg_quote($key, '/') . '\s*:\s*(.+)$/m', $cpuinfo, $matches)) {
                return trim($matches[1]);
            }
        }

        $lscpu = $this->run('lscpu');

        if (preg_match('/^Model name:\s*(.+)$/m', $lscpu, $matches)) {
            return trim($matches[1]);
        }

        return php_uname('m');
    }

    public function cpuResources(): float
    {
        $first = $this->cpuTimes();

        if ($first === null) {
            return 0.0;
        }

        usleep($this->cpuSampleMicroseconds);

        $second = $this->cpuTimes();

        if ($second === null) {
            return 0.0;
        }

        $total = $second['total'] - $first['total'];
        $idle = $second['idle'] - $first['idle'];

        return $total > 0
            ? $this->clampPercentage((1 - $idle / $total) * 100)
            : 0.0;
    }

    public function ramResources(): int
    {
        $memory = $this->memoryInfo();
        $total = $memory['MemTotal'] ?? 0;
        $available = $memory['MemAvailable']
            ?? ($memory['MemFree'] ?? 0) + ($memory['Buffers'] ?? 0) + ($memory['Cached'] ?? 0);

        return max(0, $total - $available);
    }

    public function ramTotalResources(): int
    {
        return $this->memoryInfo()['MemTotal'] ?? 0;
    }

    /**
     * @return array<string, int> values in kB
     */
    protected function memoryInfo(): array
    {
        preg_match_all('/^(\w+):\s+(\d+)/m', $this->readFile('/proc/meminfo'), $matches, PREG_SET_ORDER);

        $memory = [];

        foreach ($matches as [, $key, $value]) {
            $memory[$key] = (int) $value;
        }

        return $memory;
    }

    /**
     * @return null|array{total: int, idle: int}
     */
    protected function cpuTimes(): ?array
    {
        if (!preg_match('/^cpu\s+(.+)$/m', $this->readFile('/proc/stat'), $matches)) {
            return null;
        }

        $times = array_map('intval', preg_split('/\s+/', trim($matches[1])));

        // user nice system idle iowait irq softirq steal (guest time is already in user/nice)
        $times = array_slice(array_pad($times, 8, 0), 0, 8);

        return [
            'total' => array_sum($times),
            'idle' => $times[3] + $times[4],
        ];
    }
}
