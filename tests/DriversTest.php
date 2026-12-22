<?php

namespace Stepanenko3\LaravelSystemResources\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Stepanenko3\LaravelSystemResources\Adapters\LinuxSystemResources;
use Stepanenko3\LaravelSystemResources\Adapters\MacSystemResources;
use Stepanenko3\LaravelSystemResources\Adapters\WindowsSystemResources;

class DriversTest extends TestCase
{
    #[Test]
    public function linux_reads_proc_of_the_current_machine(): void
    {
        if (PHP_OS_FAMILY !== 'Linux') {
            $this->markTestSkipped('Needs Linux.');
        }

        $driver = new LinuxSystemResources();

        $this->assertNotSame('', $driver->cpuName());
        $this->assertGreaterThan(0, $driver->ramTotalResources());
        $this->assertGreaterThan(0, $driver->ramResources());
        $this->assertLessThan($driver->ramTotalResources(), $driver->ramResources());
        $this->assertGreaterThan(0, $driver->ramUsedResourcesPercentage());
        $this->assertLessThanOrEqual(100, $driver->ramUsedResourcesPercentage());

        $cpu = $driver->cpuResources();
        $this->assertGreaterThanOrEqual(0, $cpu);
        $this->assertLessThanOrEqual(100, $cpu);
    }

    #[Test]
    public function linux_parses_meminfo_cpuinfo_and_stat(): void
    {
        $driver = new class () extends LinuxSystemResources {
            public array $stats = [
                "cpu  100 0 100 700 100 0 0 0 0 0\ncpu0 1 2 3 4\n",
                "cpu  150 0 150 750 100 0 0 0 0 0\ncpu0 1 2 3 4\n",
            ];

            protected function readFile(string $path): string
            {
                return match ($path) {
                    '/proc/meminfo' => "MemTotal:       16000000 kB\nMemFree:         1000000 kB\nMemAvailable:    4000000 kB\nBuffers:          100 kB\n",
                    // ARM machines have no "model name" line.
                    '/proc/cpuinfo' => "processor\t: 0\nBogoMIPS\t: 48.00\nHardware\t: BCM2835\n",
                    '/proc/stat' => array_shift($this->stats),
                };
            }
        };
        $driver->cpuSampleMicroseconds = 0;

        $this->assertSame('BCM2835', $driver->cpuName());
        $this->assertSame(16000000, $driver->ramTotalResources());
        $this->assertSame(12000000, $driver->ramResources());
        $this->assertSame(75.0, $driver->ramUsedResourcesPercentage());
        // 150 busy jiffies out of 200 between the two samples.
        $this->assertSame(66.67, $driver->cpuResources());
    }

    #[Test]
    public function linux_cpu_name_is_not_the_core_number(): void
    {
        $driver = new class () extends LinuxSystemResources {
            public string $cpuinfo = '';

            protected function readFile(string $path): string
            {
                return $this->cpuinfo;
            }

            protected function run(string $command): string
            {
                return '';
            }
        };

        // Modern ARM (e.g. Apple Silicon VMs, Graviton): only "processor : N" and no name lines.
        $driver->cpuinfo = "processor\t: 0\nBogoMIPS\t: 48.00\nCPU implementer\t: 0x61\n\nprocessor\t: 1\n";
        $this->assertSame(php_uname('m'), $driver->cpuName());

        // Old 32-bit ARM kernels put the name in "Processor".
        $driver->cpuinfo = "Processor\t: ARMv7 Processor rev 4 (v7l)\nprocessor\t: 0\n";
        $this->assertSame('ARMv7 Processor rev 4 (v7l)', $driver->cpuName());
    }

    #[Test]
    public function linux_without_proc_returns_zeroes_instead_of_failing(): void
    {
        $driver = new class () extends LinuxSystemResources {
            protected function readFile(string $path): string
            {
                return '';
            }

            protected function run(string $command): string
            {
                return '';
            }
        };

        $this->assertSame(0, $driver->ramTotalResources());
        $this->assertSame(0.0, $driver->ramUsedResourcesPercentage());
        $this->assertSame(0.0, $driver->cpuResources());
        $this->assertSame(php_uname('m'), $driver->cpuName());
    }

    #[Test]
    public function mac_uses_the_same_units_for_used_and_total_memory(): void
    {
        $driver = new class () extends MacSystemResources {
            protected function run(string $command): string
            {
                return match (true) {
                    str_starts_with($command, 'sysctl -n machdep.cpu.brand_string') => 'Apple M3 Pro',
                    str_starts_with($command, 'sysctl -n hw.memsize') => '19327352832',
                    str_starts_with($command, 'top') => "Processes: 700 total\nCPU usage: 11.59% user, 13.83% sys, 74.57% idle\n",
                    str_starts_with($command, 'vm_stat') => <<<'TXT'
                        Mach Virtual Memory Statistics: (page size of 16384 bytes)
                        Pages free:                                     7766.
                        Pages active:                                 258206.
                        Pages inactive:                               253210.
                        Pages speculative:                              2447.
                        Pages throttled:                                   0.
                        Pages wired down:                             293198.
                        Pages purgeable:                                8942.
                        "Translation faults":                   120128092439.
                        Pages copy-on-write:                      5484812445.
                        Pages zero filled:                       35909834826.
                        Pages reactivated:                       38917616216.
                        Pages purged:                             1832848025.
                        File-backed pages:                            132161.
                        Anonymous pages:                              381702.
                        Pages stored in compressor:                   657465.
                        Pages occupied by compressor:                 323700.
                        Decompressions:                          48396113471.
                        Compressions:                            52808699632.
                        Pageins:                                  2733070208.
                        Pageouts:                                   10460990.
                        Swapins:                                  1174974292.
                        Swapouts:                                 1254144232.
                        TXT,
                };
            }
        };

        $this->assertSame('Apple M3 Pro', $driver->cpuName());
        $this->assertSame(18874368, $driver->ramTotalResources()); // 18 GiB in kB
        $this->assertSame(25.43, $driver->cpuResources());

        $percentage = $driver->ramUsedResourcesPercentage();
        $this->assertGreaterThan(1, $percentage);
        $this->assertLessThan(100, $percentage);
    }

    #[Test]
    public function windows_reports_used_not_free_memory_and_has_a_cpu_name(): void
    {
        $driver = new class () extends WindowsSystemResources {
            protected function run(string $command): string
            {
                return match (true) {
                    str_contains($command, 'TotalVisibleMemorySize') => "\r\n\r\nTotalVisibleMemorySize=16000000\r\n\r\n",
                    str_contains($command, 'FreePhysicalMemory') => "\r\n\r\nFreePhysicalMemory=4000000\r\n\r\n",
                    str_contains($command, 'LoadPercentage') => "\r\nLoadPercentage=37\r\n",
                    str_contains($command, 'wmic cpu get Name') => "\r\nName=Intel(R) Core(TM) i7-9700K CPU @ 3.60GHz\r\n",
                    default => '',
                };
            }
        };

        $this->assertSame('Intel(R) Core(TM) i7-9700K CPU @ 3.60GHz', $driver->cpuName());
        $this->assertSame(16000000, $driver->ramTotalResources());
        $this->assertSame(12000000, $driver->ramResources());
        $this->assertSame(75.0, $driver->ramUsedResourcesPercentage());
        $this->assertSame(37.0, $driver->cpuResources());
    }

    #[Test]
    public function windows_falls_back_to_powershell_when_wmic_is_missing(): void
    {
        $driver = new class () extends WindowsSystemResources {
            protected function run(string $command): string
            {
                if (str_starts_with($command, 'wmic')) {
                    return '';
                }

                return match (true) {
                    str_contains($command, 'TotalVisibleMemorySize') => "8000000\r\n",
                    str_contains($command, 'FreePhysicalMemory') => "2000000\r\n",
                    default => '',
                };
            }
        };

        $this->assertSame(6000000, $driver->ramResources());
        $this->assertSame(75.0, $driver->ramUsedResourcesPercentage());
    }
}
