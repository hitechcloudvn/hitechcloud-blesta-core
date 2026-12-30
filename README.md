<p align="center"><img src="docs/presentation/images/banner-en.png" alt="HiTechCloud Reseller Core for Blesta: Shared PHP code of the ten HiTechCloud modules for Blesta"></p>

# HiTechCloud Reseller Core for Blesta

**English** · [Tiếng Việt](README.vi.md)

Library for developers of the HiTechCloud modules for [Blesta](https://www.blesta.com). It turns Blesta module calls into requests to the public User API of [my.hitechcloud.vn](https://my.hitechcloud.vn), using the engine [hitechcloud-reseller-php](https://github.com/hitechcloudvn/hitechcloud-reseller-php). Shop owners do not install it: every module zip already contains it.

**Showcase**: [features, flow, components](docs/presentation/SHOWCASE.md) · **Overview deck**: [PowerPoint](docs/presentation/hitechcloud-blesta-core-en.pptx), [PDF](docs/presentation/hitechcloud-blesta-core-en.pdf)

<p align="center"><img src="docs/presentation/images/features-en.png" alt="What the library provides: Service lifecycle; Registrar base; Package import; Module generator; Shared tests; On Packagist"></p>

## How it works

<p align="center"><img src="docs/presentation/images/flow-en.png" alt="Blesta → BaseModule → Reseller engine → User API"></p>

## Modules by service group

| Repository | Module | Group |
|---|---|---|
| [hitechcloud-blesta-cloudserver](https://github.com/hitechcloudvn/hitechcloud-blesta-cloudserver) | `hitechcloud_cloudserver` | Cloud Server |
| [hitechcloud-blesta-gpu](https://github.com/hitechcloudvn/hitechcloud-blesta-gpu) | `hitechcloud_gpu` | Cloud GPU |
| [hitechcloud-blesta-dedicated](https://github.com/hitechcloudvn/hitechcloud-blesta-dedicated) | `hitechcloud_dedicated` | Dedicated Server & Colocation |
| [hitechcloud-blesta-storage](https://github.com/hitechcloudvn/hitechcloud-blesta-storage) | `hitechcloud_storage` | Storage & Backup |
| [hitechcloud-blesta-hostingemail](https://github.com/hitechcloudvn/hitechcloud-blesta-hostingemail) | `hitechcloud_hostingemail` | Hosting & Email |
| [hitechcloud-blesta-ssl](https://github.com/hitechcloudvn/hitechcloud-blesta-ssl) | `hitechcloud_ssl` | SSL Certificates |
| [hitechcloud-blesta-dns](https://github.com/hitechcloudvn/hitechcloud-blesta-dns) | `hitechcloud_dns` | DNS Hosting |
| [hitechcloud-blesta-licenses](https://github.com/hitechcloudvn/hitechcloud-blesta-licenses) | `hitechcloud_licenses` | Software Licenses |
| [hitechcloud-blesta-services](https://github.com/hitechcloudvn/hitechcloud-blesta-services) | `hitechcloud_services` | Managed & Network Services |
| [hitechcloud-blesta-domains](https://github.com/hitechcloudvn/hitechcloud-blesta-domains) | `hitechcloud_domains` | Domains |

## What is in here

| Path | Purpose |
|---|---|
| `src/BaseModule.php` | Service module base (`Module`): account rows, package fields, `addService`, `renewService`, `suspendService`, `unsuspendService`, `cancelService`, `uncancelService`, `changeServicePackage`, service info, HiTechCloud tab, product import |
| `src/BaseRegistrar.php` | Registrar base (`RegistrarModule`): availability, register/transfer/renew, nameservers, lock, contacts, EPP tab |
| `src/PackageImporter.php` | Catalogue → `Packages::add()` arrays with markup |
| `templates/module/`, `bin/generate-module` | Module skeleton (class, config.json, language, views) |
| `src/Testing/` | Blesta stubs, mock HTTP API and shared test-suites used by every module's CI |

## Testing status

**Not run on a real Blesta**: Blesta is commercial and no licence was available. The HiTechCloud calls were run on OTE and the Blesta glue is unit-tested against stubs; try a staging Blesta with OTE first.

## Development

```bash
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/generate-module cloudserver /tmp/out
```

## License

MIT

## Project documents

[License](LICENSE) · [Security policy](SECURITY.md) · [Contributing](CONTRIBUTING.md) · [Code of conduct](CODE_OF_CONDUCT.md) · [Support](SUPPORT.md) · [Changelog](CHANGELOG.md)
