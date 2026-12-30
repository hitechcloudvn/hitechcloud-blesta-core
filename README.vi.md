<p align="center"><img src="docs/presentation/images/banner-vi.png" alt="HiTechCloud Reseller Core cho Blesta: Mã PHP dùng chung của mười module HiTechCloud cho Blesta"></p>

# HiTechCloud Reseller Core cho Blesta

[English](README.md) · **Tiếng Việt**

Thư viện cho người phát triển các module HiTechCloud dành cho [Blesta](https://www.blesta.com). Thư viện chuyển lời gọi module Blesta thành yêu cầu tới User API công khai của [my.hitechcloud.vn](https://my.hitechcloud.vn), dựa trên engine [hitechcloud-reseller-php](https://github.com/hitechcloudvn/hitechcloud-reseller-php). Chủ cửa hàng không cần cài riêng: zip của từng module đã có sẵn.

**Showcase**: [tính năng, luồng xử lý, thành phần](docs/presentation/SHOWCASE.vi.md) · **Bài giới thiệu**: [PowerPoint](docs/presentation/hitechcloud-blesta-core-vi.pptx), [PDF](docs/presentation/hitechcloud-blesta-core-vi.pdf)

<p align="center"><img src="docs/presentation/images/features-vi.png" alt="Thư viện cung cấp những gì: Vòng đời dịch vụ; Lớp gốc registrar; Nhập gói; Sinh module; Bộ test dùng chung; Có trên Packagist"></p>

## Cách hoạt động

<p align="center"><img src="docs/presentation/images/flow-vi.png" alt="Blesta → BaseModule → Engine đại lý → User API"></p>

## Module theo nhóm dịch vụ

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

## Trong repo có gì

| Đường dẫn | Việc |
|---|---|
| `src/BaseModule.php` | Lớp gốc module dịch vụ (`Module`): tài khoản, trường gói, `addService`, `renewService`, `suspendService`, `unsuspendService`, `cancelService`, `uncancelService`, `changeServicePackage`, thông tin dịch vụ, tab HiTechCloud, nhập sản phẩm |
| `src/BaseRegistrar.php` | Lớp gốc registrar (`RegistrarModule`): tra cứu, đăng ký/chuyển/gia hạn, nameserver, khoá, liên hệ, tab EPP |
| `src/PackageImporter.php` | Danh mục → mảng `Packages::add()` kèm markup |
| `templates/module/`, `bin/generate-module` | Khung module (lớp, config.json, ngôn ngữ, giao diện) |
| `src/Testing/` | Stub Blesta, API HTTP giả lập và bộ kiểm thử dùng chung cho CI của mọi module |

## Tình trạng kiểm thử

**Chưa chạy trên Blesta thật**: Blesta là phần mềm thương mại, không có giấy phép để thử. Lời gọi HiTechCloud đã chạy trên OTE, phần nối Blesta được kiểm thử đơn vị với stub; hãy thử trên Blesta staging với OTE trước.

## Phát triển

```bash
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/generate-module cloudserver /tmp/out
```

## Giấy phép

MIT

## Tài liệu dự án

[Giấy phép](LICENSE) · [Chính sách bảo mật](SECURITY.md) · [Đóng góp](CONTRIBUTING.md) · [Quy tắc ứng xử](CODE_OF_CONDUCT.md) · [Hỗ trợ](SUPPORT.md) · [Nhật ký thay đổi](CHANGELOG.vi.md)
