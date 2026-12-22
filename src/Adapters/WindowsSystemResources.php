<?php

namespace Stepanenko3\LaravelSystemResources\Adapters;

/**
 * Uses `wmic` and falls back to PowerShell's Get-CimInstance, because wmic is
 * no longer installed by default on recent Windows versions.
 */
class WindowsSystemResources extends Driver
{
    public function cpuName(): string
    {
        $name = $this->query('cpu', 'Win32_Processor', 'Name');

        return $name !== '' ? $name : (string) getenv('PROCESSOR_IDENTIFIER');
    }

    public function cpuResources(): float
    {
        return $this->clampPercentage((float) $this->query('cpu', 'Win32_Processor', 'LoadPercentage'));
    }

    public function ramResources(): int
    {
        $free = (int) $this->query('OS', 'Win32_OperatingSystem', 'FreePhysicalMemory');

        return max(0, $this->ramTotalResources() - $free);
    }

    public function ramTotalResources(): int
    {
        return (int) $this->query('OS', 'Win32_OperatingSystem', 'TotalVisibleMemorySize');
    }

    protected function run(
        string $command,
    ): string {
        if (!function_exists('shell_exec')) {
            return '';
        }

        return trim((string) @shell_exec($command . ' 2>NUL'));
    }

    /**
     * Read one property and return its first value (kB for memory properties).
     */
    protected function query(
        string $wmicAlias,
        string $cimClass,
        string $property,
    ): string {
        $output = $this->run("wmic {$wmicAlias} get {$property} /Value");

        if (preg_match('/^' . $property . '=(.+)$/mi', $output, $matches)) {
            return trim($matches[1]);
        }

        $output = $this->run(
            "powershell -NoProfile -NonInteractive -Command \"(Get-CimInstance {$cimClass} | Select-Object -First 1).{$property}\"",
        );

        return trim(strtok($output, "\r\n") ?: '');
    }
}
