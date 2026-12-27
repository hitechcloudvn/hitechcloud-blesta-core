# Module đại lý HiTechCloud cho Blesta — lõi

[English](README.md)

Mã dùng chung của các module HiTechCloud cho [Blesta](https://www.blesta.com): bán lại dịch vụ của [my.hitechcloud.vn](https://my.hitechcloud.vn) qua User API công khai. Mỗi nhóm dịch vụ một module, cộng module registrar; gói này nằm sẵn trong zip phát hành của từng module.

| Repo | Module | Nhóm |
|---|---|---|
| [hitechcloud-blesta-cloudserver](https://github.com/hitechcloudvn/hitechcloud-blesta-cloudserver) | `hitechcloud_cloudserver` | Cloud Server |
| [hitechcloud-blesta-gpu](https://github.com/hitechcloudvn/hitechcloud-blesta-gpu) | `hitechcloud_gpu` | Cloud GPU |
| [hitechcloud-blesta-dedicated](https://github.com/hitechcloudvn/hitechcloud-blesta-dedicated) | `hitechcloud_dedicated` | Máy chủ riêng & Colocation |
| [hitechcloud-blesta-storage](https://github.com/hitechcloudvn/hitechcloud-blesta-storage) | `hitechcloud_storage` | Lưu trữ & Sao lưu |
| [hitechcloud-blesta-hostingemail](https://github.com/hitechcloudvn/hitechcloud-blesta-hostingemail) | `hitechcloud_hostingemail` | Hosting & Email |
| [hitechcloud-blesta-ssl](https://github.com/hitechcloudvn/hitechcloud-blesta-ssl) | `hitechcloud_ssl` | Chứng chỉ SSL |
| [hitechcloud-blesta-dns](https://github.com/hitechcloudvn/hitechcloud-blesta-dns) | `hitechcloud_dns` | DNS Hosting |
| [hitechcloud-blesta-licenses](https://github.com/hitechcloudvn/hitechcloud-blesta-licenses) | `hitechcloud_licenses` | Bản quyền phần mềm |
| [hitechcloud-blesta-services](https://github.com/hitechcloudvn/hitechcloud-blesta-services) | `hitechcloud_services` | Dịch vụ quản lý & Mạng |
| [hitechcloud-blesta-domains](https://github.com/hitechcloudvn/hitechcloud-blesta-domains) | `hitechcloud_domains` | Tên miền |

| Đường dẫn | Việc |
|---|---|
| `src/BaseModule.php` | Lớp gốc module dịch vụ (`Module`): tài khoản, trường gói, `addService`, `renewService`, `suspendService`, `unsuspendService`, `cancelService`, `uncancelService`, `changeServicePackage`, thông tin dịch vụ, tab HiTechCloud, nhập sản phẩm |
| `src/BaseRegistrar.php` | Lớp gốc registrar (`RegistrarModule`): tra cứu, đăng ký/chuyển/gia hạn, nameserver, khoá, liên hệ, tab EPP |
| `src/PackageImporter.php` | Danh mục → mảng `Packages::add()` kèm markup |
| `templates/module/`, `bin/generate-module` | Khung module (lớp, config.json, ngôn ngữ, giao diện) |
| `src/Testing/` | Stub Blesta, API HTTP giả lập và bộ kiểm thử dùng chung cho CI của mọi module |

**Chưa chạy trên Blesta thật**: Blesta là phần mềm thương mại, không có giấy phép để thử. Lời gọi HiTechCloud đã chạy trên OTE, phần nối Blesta được kiểm thử đơn vị với stub; hãy thử trên Blesta staging với OTE trước.

## Phát triển

```bash
git clone --depth 1 -b v2.0.0 https://github.com/hitechcloudvn/hitechcloud-sdk vendor-src/hitechcloud-sdk
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/generate-module cloudserver /tmp/out
```

## Giấy phép

MIT
