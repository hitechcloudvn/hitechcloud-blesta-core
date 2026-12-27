# HiTechCloud reseller modules for Blesta — core

[Tiếng Việt](README.vi.md)

Shared code of the HiTechCloud modules for [Blesta](https://www.blesta.com): resell services of [my.hitechcloud.vn](https://my.hitechcloud.vn) through the public HiTechCloud User API. One module per service group plus a registrar module; this package is bundled in each module's release zip.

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

| Path | Purpose |
|---|---|
| `src/BaseModule.php` | Service module base (`Module`): account rows, package fields, `addService`, `renewService`, `suspendService`, `unsuspendService`, `cancelService`, `uncancelService`, `changeServicePackage`, service info, HiTechCloud tab, product import |
| `src/BaseRegistrar.php` | Registrar base (`RegistrarModule`): availability, register/transfer/renew, nameservers, lock, contacts, EPP tab |
| `src/PackageImporter.php` | Catalogue → `Packages::add()` arrays with markup |
| `templates/module/`, `bin/generate-module` | Module skeleton (class, config.json, language, views) |
| `src/Testing/` | Blesta stubs, mock HTTP API and shared test-suites used by every module's CI |

**Not run on a real Blesta**: Blesta is commercial and no licence was available. The HiTechCloud calls were run on OTE and the Blesta glue is unit-tested against stubs; try a staging Blesta with OTE first.

## Development

```bash
git clone --depth 1 -b v2.0.0 https://github.com/hitechcloudvn/hitechcloud-sdk vendor-src/hitechcloud-sdk
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/generate-module cloudserver /tmp/out
```

## License

MIT
