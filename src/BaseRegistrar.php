<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta;

use HiTechCloud\Reseller\Domain\Registrar;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Provisioning\OrderResult;

/** Blesta registrar module for HiTechCloud domains (register, transfer, renew, nameservers, lock, contacts, EPP). */
abstract class BaseRegistrar extends \RegistrarModule
{
    use Support;

    public function __construct()
    {
        $this->hcBoot();
    }

    /** @var array<string, Registrar> one per module row, so domain ids are looked up once */
    private array $registrars = [];

    public function registrar($moduleRowId = null): Registrar
    {
        return $this->registrars[(string) $moduleRowId] ??= new Registrar($this->api($moduleRowId ? $this->getModuleRow($moduleRowId) : null));
    }

    public function manageModule($module, array &$vars)
    {
        return $this->hcView('manage', ['module' => $module, 'vars' => (object) $vars, 'import' => null, 'module_key' => $this->hcKey(), 'registrar' => true]);
    }

    public function getPackageFields($vars = null)
    {
        return new \ModuleFields();
    }

    public function addPackage(array $vars = null)
    {
        return [];
    }

    public function editPackage($package, array $vars = null)
    {
        return [];
    }

    public function getAdminAddFields($package, $vars = null)
    {
        return $this->domainFields($vars);
    }

    public function getClientAddFields($package, $vars = null)
    {
        return $this->domainFields($vars);
    }

    private function domainFields($vars): \ModuleFields
    {
        $vars = (object) ($vars ?? []);
        $fields = new \ModuleFields();
        foreach (['domain' => 'Domain', 'transfer_key' => 'EPP / auth code (transfers only)', 'ns1' => 'Nameserver 1', 'ns2' => 'Nameserver 2'] as $name => $label) {
            $l = $fields->label($label, 'hc_' . $name);
            $l->attach($fields->fieldText($name, $vars->{$name} ?? null, ['id' => 'hc_' . $name]));
            $fields->setField($l);
        }

        return $fields;
    }

    public function addService($package, array $vars = null, $parent_package = null, $parent_service = null, $status = 'pending')
    {
        $vars ??= [];
        $domain = strtolower(trim((string) ($vars['domain'] ?? '')));
        $meta = [['key' => 'domain', 'value' => $domain, 'encrypted' => 0]];
        if (($vars['use_module'] ?? 'false') !== 'true') {
            return $meta;
        }
        $years = isset($vars['pricing_id']) ? $this->yearsFor($package, (int) $vars['pricing_id']) : 1;
        $ns = array_values(array_filter([$vars['ns1'] ?? null, $vars['ns2'] ?? null, $vars['ns3'] ?? null, $vars['ns4'] ?? null]));
        $epp = trim((string) ($vars['transfer_key'] ?? ''));
        $opts = ['qty' => $years, 'ns' => $ns, 'client_id' => $vars['client_id'] ?? null];
        $ok = $epp !== ''
            ? $this->transferDomain($domain, $package->module_row ?? null, $opts + ['epp' => $epp])
            : $this->registerDomain($domain, $package->module_row ?? null, $opts);

        return $ok ? $meta : null;
    }

    public function renewService($package, $service, $parent_package = null, $parent_service = null)
    {
        $years = ($service->package_pricing->period ?? 'year') === 'year' ? (int) ($service->package_pricing->term ?? 1) : 1;
        $this->renewDomain($this->getServiceDomain($service), $service->module_row_id ?? null, ['qty' => max(1, $years)]);

        return null;
    }

    public function suspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        $this->Input->setErrors(['hitechcloud' => ['unsupported' => 'Domains cannot be suspended through the HiTechCloud User API.']]);

        return null;
    }

    public function unsuspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        return $this->suspendService($package, $service);
    }

    public function cancelService($package, $service, $parent_package = null, $parent_service = null)
    {
        // A registered domain cannot be deleted through the API: stop renewing it instead.
        $this->attempt('autorenew off', function () use ($service): bool {
            $this->registrar($service->module_row_id ?? null)->setAutoRenew($this->getServiceDomain($service), false);

            return true;
        });

        return null;
    }

    public function getServiceDomain($service)
    {
        return (string) ($this->fieldsOf($service)->domain ?? '');
    }

    public function checkAvailability($domain, $module_row_id = null)
    {
        return (bool) $this->attempt('lookup', fn () => (bool) $this->registrar($module_row_id)->lookup($domain)['available']);
    }

    public function checkTransferAvailability($domain, $module_row_id = null)
    {
        $r = $this->attempt('lookup', fn () => $this->registrar($module_row_id)->lookup($domain));

        return is_array($r) && empty($r['available']);
    }

    public function registerDomain($domain, $module_row_id = null, array $vars = [])
    {
        return $this->order((string) $domain, $module_row_id, $vars, null);
    }

    public function transferDomain($domain, $module_row_id = null, array $vars = [])
    {
        return $this->order((string) $domain, $module_row_id, $vars, (string) ($vars['epp'] ?? $vars['transfer_key'] ?? ''));
    }

    /** @param array<string, mixed> $vars */
    private function order(string $domain, $rowId, array $vars, ?string $epp): bool
    {
        return (bool) $this->attempt($epp === null ? 'register' : 'transfer', function () use ($domain, $rowId, $vars, $epp): bool {
            $reg = $this->registrar($rowId);
            $contacts = $this->contactsFor($reg, $rowId, $vars['client_id'] ?? null);
            $years = max(1, (int) ($vars['qty'] ?? 1));
            $ns = (array) ($vars['ns'] ?? []);
            $r = $epp === null ? $reg->register($domain, $years, $ns, [], $contacts) : $reg->transfer($domain, $years, $epp, $ns, [], $contacts);
            $this->assertPaid($r);

            return true;
        });
    }

    public function renewDomain($domain, $module_row_id = null, array $vars = [])
    {
        return (bool) $this->attempt('renew', function () use ($domain, $module_row_id, $vars): bool {
            $this->assertPaid($this->registrar($module_row_id)->renew((string) $domain, max(1, (int) ($vars['qty'] ?? 1))));

            return true;
        });
    }

    public function getDomainInfo($domain, $module_row_id = null)
    {
        return (array) $this->attempt('info', fn () => $this->registrar($module_row_id)->details((string) $domain));
    }

    public function getExpirationDate($service, $format = 'Y-m-d H:i:s')
    {
        $info = $this->getDomainInfo($this->getServiceDomain($service), $service->module_row_id ?? null);
        $exp = $info['expires'] ?? $info['domain']['expires'] ?? null;

        return $exp ? date($format, (int) strtotime((string) $exp)) : false;
    }

    public function getDomainNameServers($domain, $module_row_id = null)
    {
        $ns = $this->attempt('ns', fn () => $this->registrar($module_row_id)->getNameservers((string) $domain));

        return array_map(static fn ($n) => ['url' => (string) $n, 'ips' => []], (array) $ns);
    }

    public function setDomainNameservers($domain, $module_row_id = null, array $vars = [])
    {
        return (bool) $this->attempt('set ns', function () use ($domain, $module_row_id, $vars): bool {
            $this->registrar($module_row_id)->setNameservers((string) $domain, array_values(array_filter(array_map('trim', array_map('strval', $vars)))));

            return true;
        });
    }

    public function getDomainIsLocked($domain, $module_row_id = null)
    {
        return (bool) $this->attempt('lock?', fn () => $this->registrar($module_row_id)->getLock((string) $domain));
    }

    public function lockDomain($domain, $module_row_id = null)
    {
        return $this->setLock((string) $domain, $module_row_id, true);
    }

    public function unlockDomain($domain, $module_row_id = null)
    {
        return $this->setLock((string) $domain, $module_row_id, false);
    }

    private function setLock(string $domain, $rowId, bool $locked): bool
    {
        return (bool) $this->attempt($locked ? 'lock' : 'unlock', function () use ($domain, $rowId, $locked): bool {
            $this->registrar($rowId)->setLock($domain, $locked);

            return true;
        });
    }

    public function getDomainContacts($domain, $module_row_id = null)
    {
        $c = (array) $this->attempt('contacts', fn () => $this->registrar($module_row_id)->getContacts((string) $domain));
        $out = [];
        foreach ((array) ($c['contacts'] ?? $c) as $role => $d) {
            if (is_array($d)) {
                $out[] = ['external_id' => (string) $role, 'email' => $d['email'] ?? '', 'phone' => $d['phonenumber'] ?? '', 'first_name' => $d['firstname'] ?? '',
                    'last_name' => $d['lastname'] ?? '', 'address1' => $d['address1'] ?? '', 'address2' => $d['address2'] ?? '', 'city' => $d['city'] ?? '',
                    'state' => $d['state'] ?? '', 'zip' => $d['postcode'] ?? '', 'country' => $d['country'] ?? ''];
            }
        }

        return $out;
    }

    public function setDomainContacts($domain, array $vars = [], $module_row_id = null)
    {
        return (bool) $this->attempt('set contacts', function () use ($domain, $vars, $module_row_id): bool {
            $info = ['firstname' => $vars['first_name'] ?? '', 'lastname' => $vars['last_name'] ?? '', 'email' => $vars['email'] ?? '', 'phonenumber' => $vars['phone'] ?? '',
                'address1' => $vars['address1'] ?? '', 'city' => $vars['city'] ?? '', 'state' => $vars['state'] ?? '', 'postcode' => $vars['zip'] ?? '', 'country' => $vars['country'] ?? ''];
            $role = (string) ($vars['external_id'] ?? 'registrant');
            $this->registrar($module_row_id)->setContacts((string) $domain, [$role => $info]);

            return true;
        });
    }

    public function updateEppCode($domain, $epp_code, $module_row_id = null, array $vars = [])
    {
        $this->Input->setErrors(['hitechcloud' => ['unsupported' => 'The HiTechCloud User API can read the EPP code (see the Domain tab) but cannot set it.']]);

        return false;
    }

    public function getAdminServiceTabs($service)
    {
        return ['tabDomain' => ['name' => 'Domain', 'icon' => 'bi bi-globe']];
    }

    public function getClientServiceTabs($service)
    {
        return ['tabClientDomain' => ['name' => 'Domain', 'icon' => 'fas fa-globe']];
    }

    public function tabDomain($package, $service, array $get = null, array $post = null, array $files = null)
    {
        return $this->domainTab($service, $post ?? []);
    }

    public function tabClientDomain($package, $service, array $get = null, array $post = null, array $files = null)
    {
        return $this->domainTab($service, $post ?? []);
    }

    /** @param array<string, mixed> $post */
    private function domainTab(object $service, array $post): string
    {
        $domain = $this->getServiceDomain($service);
        $row = $service->module_row_id ?? null;
        switch ($post['hitechcloud_action'] ?? '') {
            case 'ns':
                if ($this->setDomainNameservers($domain, $row, (array) ($post['ns'] ?? []))) {
                    $this->setMessage('success', 'Nameservers updated.');
                }
                break;
            case 'lock':
                if ($this->lockDomain($domain, $row)) {
                    $this->setMessage('success', 'Domain locked.');
                }
                break;
            case 'unlock':
                if ($this->unlockDomain($domain, $row)) {
                    $this->setMessage('success', 'Domain unlocked.');
                }
                break;
            case 'epp':
                $code = $this->attempt('epp', fn () => $this->registrar($row)->getEppCode($domain));
                if (is_string($code)) {
                    $this->setMessage('success', 'EPP code: ' . $code);
                }
                break;
        }
        $ns = array_column($this->getDomainNameServers($domain, $row), 'url');

        return $this->hcView('tab_domain', ['domain' => $domain, 'ns' => $ns]);
    }

    /** @return array<string, int> contact ids for registrant/admin/tech/billing, empty when disabled */
    private function contactsFor(Registrar $reg, $rowId, $clientId): array
    {
        $row = $this->getModuleRow($rowId);
        if (!$clientId || ($row->meta->customer_contact ?? 'true') !== 'true') {
            return [];
        }
        \Loader::loadModels($this, ['Clients']);
        $c = $this->Clients->get((int) $clientId);
        if (!$c) {
            return [];
        }
        $id = $reg->createContact(['firstname' => $c->first_name ?? '', 'lastname' => $c->last_name ?? '', 'companyname' => $c->company ?? '', 'email' => $c->email ?? '',
            'country' => $c->country ?? '', 'state' => $c->state ?? '', 'city' => $c->city ?? '', 'address1' => $c->address1 ?? '', 'postcode' => $c->zip ?? '']);

        return ['registrant' => $id, 'admin' => $id, 'tech' => $id, 'billing' => $id];
    }

    private function assertPaid(OrderResult $r): void
    {
        if ($r->invoiceId !== null && !$r->invoicePaid && $this->api()->config()->payWithCredit) {
            throw new ResellerException((string) $r->paymentNote);
        }
    }

    private function yearsFor(object $package, int $pricingId): int
    {
        foreach ((array) ($package->pricing ?? []) as $p) {
            if ((int) $p->id === $pricingId && ($p->period ?? '') === 'year') {
                return max(1, (int) $p->term);
            }
        }

        return 1;
    }
}
