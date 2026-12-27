<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta;

use HiTechCloud\Reseller\Catalog\Product;

/** Turns catalogue products into Blesta Packages::add() arrays (created inactive for review). */
final class PackageImporter
{
    /**
     * @param list<Product> $products
     * @param list<int> $only
     * @return list<array<string, mixed>>
     */
    public static function build(array $products, int $moduleId, int $rowId, int $groupId, string $currency, float $rate, array $only, int $companyId): array
    {
        $out = [];
        foreach ($products as $p) {
            if ($only !== [] && !in_array($p->id, $only, true)) {
                continue;
            }
            $pricing = [];
            foreach ($p->pricing as $code => $price) {
                try {
                    [$term, $period] = Cycle::toTerm((string) $code);
                } catch (\Throwable $e) {
                    continue;
                }
                $pricing[] = ['term' => $term, 'period' => $period, 'price' => round($price['price'] * $rate, 2), 'setup_fee' => round($price['setup'] * $rate, 2), 'currency' => $currency];
            }
            if ($pricing === []) {
                continue;
            }
            $pkg = [
                'names' => [['lang' => 'en_us', 'name' => $p->name]],
                'descriptions' => [['lang' => 'en_us', 'html' => nl2br(htmlspecialchars($p->description, ENT_QUOTES, 'UTF-8')), 'text' => $p->description]],
                'module_id' => $moduleId,
                'module_row' => $rowId,
                'status' => 'inactive',
                'company_id' => $companyId,
                'pricing' => $pricing,
                'meta' => ['upstream_product_id' => (string) $p->id, 'custom' => '', 'suspend_mode' => 'api', 'cancel_mode' => 'immediate'],
            ];
            if ($groupId > 0) {
                $pkg['groups'] = [$groupId];
            }
            $out[] = $pkg;
        }

        return $out;
    }
}
