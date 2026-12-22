# Changelog

## 2.0.0 (unreleased)
- Requires PHP 8.2+ and Laravel 12 or 13
- `ramUsed()`/`ramTotal()` are kilobytes on every OS (macOS mixed bytes and kilobytes, so `ram()` was ~0%)
- Windows: `ramUsed()` returned free memory; `cpuName()` threw; PowerShell fallback when `wmic` is missing
- macOS: `cpu()` is 100 - idle (was user time only)
- Linux: read `/proc` instead of `free`/`top`; works on ARM and in Alpine containers
- Percentages are floats rounded to 2 decimals; caching them no longer triggers a float-to-int deprecation
