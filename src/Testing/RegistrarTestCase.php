<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta\Testing;

use HiTechCloud\Blesta\BaseRegistrar;
use PHPUnit\Framework\TestCase;

/** Shared tests for the generated Blesta registrar module (mock HTTP, Blesta stubbed). */
abstract class RegistrarTestCase extends TestCase
{
    /** @return class-string<BaseRegistrar> */
    abstract protected function moduleClass(): string;

    /** @param list<array{0: int, 1: array<mixed>}> $responses */
    protected function module(array $responses, ?MockApi &$mock = null, string $customerContact = 'false'): BaseRegistrar
    {
        \Module::$testRow = (object) ['id' => 1, 'meta' => (object) ['environment' => 'ote', 'token' => 'hbuat_test', 'pay_with_credit' => 'true', 'customer_contact' => $customerContact]];
        $class = $this->moduleClass();
        $m = new $class();
        $mock = new MockApi($responses);
        $m->setApi($mock->api);

        return $m;
    }

    private function service(): object
    {
        return (object) ['module_row_id' => 1, 'package_pricing' => (object) ['term' => 2, 'period' => 'year'], 'fields' => [(object) ['key' => 'domain', 'value' => 'shop.vn']]];
    }

    public function testRegisterWithCustomerContact(): void
    {
        \Loader::$models['Clients'] = new class () {
            public function get($id)
            {
                return (object) ['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.com', 'country' => 'VN'];
            }
        };
        $m = $this->module([
            [200, ['contact_id' => 700000113]],
            [200, ['available' => true, 'periods' => [['id' => '528', 'period' => '1']]]],
            [200, ['order_num' => 1, 'invoice_id' => 3, 'items' => [['id' => 9]]]],
            [200, ['success' => true]],
        ], $api, 'true');
        $meta = $m->addService((object) ['module_row' => 1, 'pricing' => []], ['use_module' => 'true', 'domain' => 'Shop.vn', 'ns1' => 'ns1.a.net', 'ns2' => 'ns2.a.net', 'client_id' => 5]);
        self::assertSame([['key' => 'domain', 'value' => 'shop.vn', 'encrypted' => 0]], $meta);
        self::assertSame(['POST /contact', 'POST /domain/lookup', 'POST /domain/order', 'POST /invoice/3/credit'], $api->calls());
        self::assertSame(700000113, $api->body(2)['registrant']);
    }

    public function testTransferWhenEppGiven(): void
    {
        $m = $this->module([
            [200, ['available' => false, 'periods' => [['id' => '528', 'period' => '1']]]],
            [200, ['order_num' => 1, 'invoice_id' => 3, 'items' => [['id' => 9]]]],
            [200, ['success' => true]],
        ], $api);
        self::assertNotNull($m->addService((object) ['module_row' => 1], ['use_module' => 'true', 'domain' => 'shop.vn', 'transfer_key' => 'EPP-1']));
        self::assertSame('transfer', $api->body(1)['action']);
        self::assertSame('EPP-1', $api->body(1)['epp']);
    }

    public function testRenewUsesTermInYears(): void
    {
        $m = $this->module([[200, ['domains' => [['id' => 42, 'name' => 'shop.vn']]]], [200, ['success' => true, 'invoice_id' => 8]], [200, ['success' => true]]], $api);
        $m->renewService((object) [], $this->service());
        self::assertFalse($m->errors());
        self::assertSame(['GET /domain/name/shop.vn', 'POST /domain/42/renew', 'POST /invoice/8/credit'], $api->calls());
        self::assertSame(2, (int) $api->body(1)['years']);
    }

    public function testNameserversAndLock(): void
    {
        $m = $this->module([[200, ['domains' => [['id' => 42, 'name' => 'shop.vn']]]], [200, ['success' => true]], [200, ['success' => true]]], $api);
        self::assertTrue($m->setDomainNameservers('shop.vn', 1, ['ns1.a.net', '', 'ns2.a.net']));
        self::assertTrue($m->lockDomain('shop.vn', 1));
        self::assertSame(['GET /domain/name/shop.vn', 'PUT /domain/42/ns', 'PUT /domain/42/reglock'], $api->calls());
    }

    public function testUnsupportedOperationsAreErrors(): void
    {
        $m = $this->module([]);
        $m->suspendService((object) [], $this->service());
        self::assertNotFalse($m->errors());
        $m = $this->module([]);
        self::assertFalse($m->updateEppCode('shop.vn', 'X'));
        self::assertNotFalse($m->errors());
    }
}
