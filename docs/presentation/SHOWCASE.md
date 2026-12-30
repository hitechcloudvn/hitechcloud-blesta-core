<p align="center"><img src="images/banner-en.png" alt="HiTechCloud Reseller Core for Blesta"></p>

# HiTechCloud Reseller Core for Blesta: showcase

**English** · [Tiếng Việt](SHOWCASE.vi.md) · [Back to README](../../README.md)

Shared PHP code of the ten HiTechCloud modules for Blesta.

Download: [PowerPoint](hitechcloud-blesta-core-en.pptx) · [PDF](hitechcloud-blesta-core-en.pdf)

## Ten modules, one code base

| Before | With this project |
| --- | --- |
| Ten modules would repeat the same order and renewal code | Each module is a small class on top of BaseModule |
| Blesta is commercial, so CI cannot install it | Stubs and a mock API let every module run its tests |
| Packages and prices are created one at a time | PackageImporter builds packages from the catalog with markup |

## What the library provides

<img src="images/features-en.png" alt="Service lifecycle; Registrar base; Package import; Module generator; Shared tests; On Packagist">

## How a Blesta call becomes an API call

<img src="images/flow-en.png" alt="Blesta → BaseModule → Reseller engine → User API">

## What is in the repository

| Part | What it does |
| --- | --- |
| src/BaseModule.php | Base of the nine product modules |
| src/BaseRegistrar.php | Base of the domain registrar module |
| src/PackageImporter.php | Catalog to packages, with markup |
| templates/ + bin/generate-module | Module skeleton and the generator |
| src/Testing/ | Stubs, mock API and shared test cases |

## Work on the library

1. Clone the repository and run composer update
2. Run PHPUnit, PHPStan and PHP_CodeSniffer
3. Generate a module skeleton with bin/generate-module

```bash
git clone \
  https://github.com/hitechcloudvn/hitechcloud-blesta-core
cd hitechcloud-blesta-core
composer update
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/phpcs

# generate the skeleton of one module
bin/generate-module cloudserver /tmp/out
```

## Status

- **Not run in a real Blesta yet.** No licence was available. API calls ran on OTE, the Blesta side is unit tested with stubs
- **Not a module by itself.** Install one of the group modules in Blesta; this package is bundled in it
- **Requirements.** PHP 8.2 or newer, Composer

## Deck preview

[<img src="images/deck-en.png" alt="Deck preview">](hitechcloud-blesta-core-en.pdf)
