# OS Resources

[![Latest Version on Packagist](https://img.shields.io/packagist/v/stepanenko3/laravel-system-resources.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/laravel-system-resources)
[![Total Downloads](https://img.shields.io/packagist/dt/stepanenko3/laravel-system-resources.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/laravel-system-resources)
[![License](https://poser.pugx.org/stepanenko3/laravel-system-resources/license)](https://packagist.org/packages/stepanenko3/laravel-system-resources)

## Description

Get OS resources from Laravel

## Requirements

- `php: ^8.2`
- `laravel/framework: ^12.0|^13.0`

## Installation

```bash
# Install the package
composer require stepanenko3/laravel-system-resources
```

## Usage

``` php
use Stepanenko3\LaravelSystemResources\Facades\SystemResources;

$ram = SystemResources::ram();
$ramUsed = SystemResources::ramUsed();
$ramTotal = SystemResources::ramTotal();

$disk = SystemResources::disk();
$diskUsed = SystemResources::diskUsed();
$diskTotal = SystemResources::diskTotal();

$cpuName = SystemResources::cpuName();
$cpu = SystemResources::cpu();
```

- `ram()`, `disk()` and `cpu()` return a percentage (float, 0–100).
- `ramUsed()` and `ramTotal()` return kilobytes on every OS.
- `diskUsed()`, `diskFree()` and `diskTotal()` return bytes for the `/` filesystem.
- On Linux the values come from `/proc`, so `free` and `top` do not need to be installed.
  `cpu()` measures usage over 0.2 seconds.
- On Windows `wmic` is used when available, otherwise PowerShell's `Get-CimInstance`.

## Credits

- [Artem Stepanenko](https://github.com/stepanenko3)

## Contributing

Thank you for considering contributing to this package! Please create a pull request with your contributions with detailed explanation of the changes you are proposing.

## License

This package is open-sourced software licensed under the [MIT license](LICENSE.md).
