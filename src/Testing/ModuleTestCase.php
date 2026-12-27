<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta\Testing;

use HiTechCloud\Blesta\BaseModule;
use HiTechCloud\Reseller\Group\Group;
use PHPUnit\Framework\TestCase;

/** Shared lifecycle tests for every generated Blesta service module (mock HTTP, Blesta stubbed). */
abstract class ModuleTestCase extends TestCase
{
    /** @return class-string<BaseModule> */
    abstract protected function moduleClass(): string;

    /** @param list<array{0: int, 1: array<mixed>}> $responses */
    protected function module(array $responses, ?MockApi &$mock = null): BaseModule
    {
        \Module::$testRow = (object) ['id' => 1, 'meta' => (object) ['environment' => 'ote', 'token' => 'hbuat_test', 'pay_with_credit' => 'true']];
        $class = $this->moduleClass();
        $m = new $class();
        $mock = new MockApi($responses);
        $m->setApi($mock->api);

        return $m;
    }

    protected function package(array $meta = []): object
    {
        return (object) ['id' => 7, 'module_row' => 1, 'meta' => (object) ($meta + ['upstream_product_id' => '3028', 'custom' => '{"3656":{"21223":1}}', 'suspend_mode' => 'api', 'cancel_mode' => 'immediate']),
            'pricing' => [(object) ['id' => 70, 'term' => 1, 'period' => 'year']]];
    }

    protected function service(int $upstream = 55, string $paid = '1'): object
    {
        return (object) ['id' => 9, 'module_row_id' => 1, 'package_pricing' => (object) ['term' => 1, 'period' => 'month'], 'fields' => [
            (object) ['key' => 'hitechcloud_service_id', 'value' => (string) $upstream], (object) ['key' => 'hitechcloud_invoice_id', 'value' => '90'], (object) ['key' => 'hitechcloud_invoice_paid', 'value' => $paid]]];
    }

    public function testPackageMetaValidation(): void
    {
        $m = $this->module([]);
        self::assertNull($m->addPackage(['meta' => []]));
        self::assertNotFalse($m->errors());
        $m = $this->module([]);
        $meta = $m->addPackage(['meta' => ['upstream_product_id' => '3028', 'custom' => '{"1":{"2":1}}']]);
        self::assertSame(['upstream_product_id', 'custom', 'suspend_mode', 'cancel_mode'], array_column($meta, 'key'));
        self::assertNull($this->module([])->addPackage(['meta' => ['upstream_product_id' => '1', 'custom' => '{bad']]));
    }

    public function testAddServiceOrdersAndPaysOnce(): void
    {
        $m = $this->module([[200, ['order_num' => 5, 'invoice_id' => 90, 'items' => [['id' => 700000106]]]], [200, ['success' => true]]], $api);
        $meta = $m->addService($this->package(), ['use_module' => 'true', 'pricing_id' => 70, 'hitechcloud_domain' => 'vm1.example.com']);
        self::assertSame(['POST /order/3028', 'POST /invoice/90/credit'], $api->calls());
        self::assertSame('a', $api->body(0)['cycle']);
        $byKey = array_column($meta, 'value', 'key');
        self::assertSame('700000106', $byKey['hitechcloud_service_id']);
        self::assertSame('1', $byKey['hitechcloud_invoice_paid']);
    }

    public function testAddServiceWithoutModuleMakesNoCall(): void
    {
        $m = $this->module([], $api);
        $meta = $m->addService($this->package(), ['use_module' => 'false', 'hitechcloud_service_id' => '42']);
        self::assertSame([], $api->calls());
        self::assertSame('42', array_column($meta, 'value', 'key')['hitechcloud_service_id']);
    }

    public function testUnpaidOrderKeepsIdsAndWarns(): void
    {
        $m = $this->module([[200, ['order_num' => 5, 'invoice_id' => 90, 'items' => [['id' => 7]]]], [402, ['error' => ['not_enough_credit']]]], $api);
        $meta = $m->addService($this->package(), ['use_module' => 'true', 'pricing_id' => 70]);
        self::assertSame('0', array_column($meta, 'value', 'key')['hitechcloud_invoice_paid']);
        self::assertSame('error', $m->messages[0][0]);
        self::assertStringContainsString('not_enough_credit', $m->messages[0][1]);
    }

    public function testSuspendFollowsStrategy(): void
    {
        $m = $this->module([[200, ['vms' => [['id' => '1']]]], [200, ['success' => true]]], $api);
        $m->suspendService($this->package(['suspend_mode' => 'local']), $this->service());
        self::assertSame([], $api->calls());
        $m->suspendService($this->package(), $this->service());
        $s = $m->group()->suspendStrategy;
        if ($s === Group::SUSPEND_UNSUPPORTED) {
            self::assertNotFalse($m->errors(), 'unsupported suspension must be an error, not a silent success');
        } else {
            self::assertFalse($m->errors());
            self::assertContains($s === Group::SUSPEND_VM ? 'POST /service/55/vms/1/suspend' : 'POST /service/55/poweroff', $api->calls());
        }
    }

    public function testRenewCancelUncancel(): void
    {
        $m = $this->module([
            [200, ['success' => true, 'invoice_id' => 91]], [200, ['success' => true]],
            [200, ['service' => ['id' => 55, 'status' => 'Active']]], [200, ['success' => true]],
        ], $api);
        $m->renewService($this->package(), $this->service());
        $m->cancelService($this->package(), $this->service());
        self::assertFalse($m->errors());
        self::assertSame(['POST /service/55/renew', 'POST /invoice/91/credit', 'GET /service/55', 'POST /service/55/cancel'], $api->calls());
        self::assertSame('true', $api->body(3)['immediate']);
        self::assertFalse($m->uncancelService($this->package(), $this->service()));
        self::assertNotFalse($m->errors());
    }

    public function testRenewalPaymentFailureIsAnError(): void
    {
        $m = $this->module([[200, ['success' => true, 'invoice_id' => 91]], [402, ['error' => ['not_enough_credit']]]]);
        $m->renewService($this->package(), $this->service());
        self::assertNotFalse($m->errors());
    }

    public function testChangePackage(): void
    {
        $m = $this->module([[200, ['success' => true, 'invoice_id' => 92]], [200, ['success' => true]]], $api);
        $m->changeServicePackage($this->package(), $this->package(['upstream_product_id' => '3029']), $this->service());
        self::assertFalse($m->errors());
        self::assertSame(3029, (int) $api->body(0)['package']);
        self::assertSame('m', $api->body(0)['cycle']);
    }

    public function testRowMetaEncryptsTokenAndTestsConnection(): void
    {
        $m = $this->module([[200, ['client' => ['id' => 1]]]], $api);
        $vars = ['account_name' => 'Main', 'environment' => 'ote', 'token' => 'hbuat_abc', 'pay_with_credit' => 'true'];
        $meta = $m->addModuleRow($vars);
        $tok = array_values(array_filter($meta, static fn ($r) => $r['key'] === 'token'))[0];
        self::assertSame(1, $tok['encrypted']);
        self::assertSame(['GET /details'], $api->calls());
    }

    public function testPackageImporterBuildsInactivePackages(): void
    {
        $products = [new \HiTechCloud\Reseller\Catalog\Product(1589, 'vStorage 01', '2 TB', 105, 'vstorage', 'vStorage', 'Regular', ['m' => ['cost' => 100.0, 'setup_cost' => 0.0, 'price' => 120.0, 'setup' => 0.0], 'w' => ['cost' => 1.0, 'setup_cost' => 0.0, 'price' => 1.0, 'setup' => 0.0]], false)];
        $rows = \HiTechCloud\Blesta\PackageImporter::build($products, 3, 1, 4, 'VND', 1.0, [], 1);
        self::assertSame('inactive', $rows[0]['status']);
        self::assertSame([['term' => 1, 'period' => 'month', 'price' => 120.0, 'setup_fee' => 0.0, 'currency' => 'VND']], $rows[0]['pricing']);
        self::assertSame([4], $rows[0]['groups']);
    }
}
