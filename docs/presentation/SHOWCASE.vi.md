<p align="center"><img src="images/banner-vi.png" alt="HiTechCloud Reseller Core cho Blesta"></p>

# Showcase: HiTechCloud Reseller Core cho Blesta

[English](SHOWCASE.md) · **Tiếng Việt** · [Về README](../../README.vi.md)

Mã PHP dùng chung của mười module HiTechCloud cho Blesta.

Tải về: [PowerPoint](hitechcloud-blesta-core-vi.pptx) · [PDF](hitechcloud-blesta-core-vi.pdf)

## Mười module, một bộ mã

| Trước đây | Với dự án này |
| --- | --- |
| Mười module sẽ lặp lại cùng đoạn mã đặt đơn, gia hạn | Mỗi module là một lớp nhỏ dựa trên BaseModule |
| Blesta là phần mềm thương mại nên CI không cài được | Stub và API giả lập giúp mọi module chạy được test |
| Gói và giá phải tạo từng cái một | PackageImporter tạo gói từ danh mục, đã cộng markup |

## Thư viện cung cấp những gì

<img src="images/features-vi.png" alt="Vòng đời dịch vụ; Lớp gốc registrar; Nhập gói; Sinh module; Bộ test dùng chung; Có trên Packagist">

## Lời gọi Blesta thành lời gọi API thế nào

<img src="images/flow-vi.png" alt="Blesta → BaseModule → Engine đại lý → User API">

## Trong repo có gì

| Thành phần | Nhiệm vụ |
| --- | --- |
| src/BaseModule.php | Lớp gốc của chín module sản phẩm |
| src/BaseRegistrar.php | Lớp gốc của module registrar tên miền |
| src/PackageImporter.php | Từ danh mục thành gói, kèm markup |
| templates/ + bin/generate-module | Khung module và bộ sinh |
| src/Testing/ | Stub, API giả lập và test dùng chung |

## Làm việc với thư viện

1. Clone repo rồi chạy composer update
2. Chạy PHPUnit, PHPStan và PHP_CodeSniffer
3. Sinh khung module bằng bin/generate-module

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

## Tình trạng

- **Chưa chạy trên Blesta thật.** Chưa có giấy phép. Lời gọi API đã chạy trên OTE, phần nối Blesta kiểm bằng stub
- **Không phải module độc lập.** Hãy cài module theo nhóm vào Blesta; gói này đã nằm trong đó
- **Yêu cầu.** PHP 8.2 trở lên, Composer

## Xem trước bài giới thiệu

[<img src="images/deck-vi.png" alt="Xem trước bài giới thiệu">](hitechcloud-blesta-core-vi.pdf)
