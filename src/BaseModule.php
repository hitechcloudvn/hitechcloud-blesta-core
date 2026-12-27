<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta;

use HiTechCloud\Reseller\Actions\ServiceActions;
use HiTechCloud\Reseller\Catalog\Catalog;
use HiTechCloud\Reseller\Catalog\Markup;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Group\Group;
use HiTechCloud\Reseller\Group\GroupRegistry;
use HiTechCloud\Reseller\Provisioning\OrderResult;
use HiTechCloud\Reseller\Provisioning\Provisioner;

/**
 * Blesta module for one HiTechCloud service group. A generated module only sets GROUP.
 */
abstract class BaseModule extends \Module
{
    use Support;

    public const GROUP = '';

    public function __construct()
    {
        $this->hcBoot();
    }

    public function group(): Group
    {
        return GroupRegistry::get(static::GROUP);
    }

    public function provisioner(?object $row = null): Provisioner
    {
        return new Provisioner($this->api($row), $this->group());
    }

    public function manageModule($module, array &$vars)
    {
        $import = null;
        if (!empty($vars['hitechcloud_import'])) {
            $import = $this->importProducts($module, $vars);
        }

        return $this->hcView('manage', ['module' => $module, 'vars' => (object) $vars, 'import' => $import, 'module_key' => $this->hcKey()]);
    }

    /**
     * Creates inactive Blesta packages from the HiTechCloud catalogue of this group.
     *
     * @param array<string, mixed> $vars package_group_id, markup, fixed, rounding, currency, rate, only, row_id
     * @return array{created: list<string>, errors: list<string>}
     */
    public function importProducts(object $module, array $vars): array
    {
        $out = ['created' => [], 'errors' => []];
        $rowId = (int) ($vars['row_id'] ?? ($module->rows[0]->id ?? 0));
        $row = null;
        foreach ((array) ($module->rows ?? []) as $r) {
            if ((int) $r->id === $rowId) {
                $row = $r;
            }
        }
        if (!$row) {
            $out['errors'][] = 'Add a HiTechCloud account first.';

            return $out;
        }
        try {
            $markup = new Markup((float) ($vars['markup'] ?? 1.0), (float) ($vars['fixed'] ?? 0), (string) ($vars['rounding'] ?? 'integer'));
            $only = array_values(array_filter(array_map('intval', explode(',', (string) ($vars['only'] ?? '')))));
            $rows = PackageImporter::build(
                (new Catalog($this->api($row)))->products($this->group(), $markup),
                (int) $module->id,
                $rowId,
                (int) ($vars['package_group_id'] ?? 0),
                (string) ($vars['currency'] ?? 'VND'),
                (float) ($vars['rate'] ?? 1),
                $only,
                (int) \Configure::get('Blesta.company_id')
            );
        } catch (\Throwable $e) {
            $out['errors'][] = $e->getMessage();

            return $out;
        }
        \Loader::loadModels($this, ['Packages']);
        foreach ($rows as $pkg) {
            $this->Packages->add($pkg);
            if (($errors = $this->Packages->errors())) {
                $out['errors'][] = $pkg['names'][0]['name'] . ': ' . json_encode($errors);
            } else {
                $out['created'][] = $pkg['names'][0]['name'];
            }
        }

        return $out;
    }

    public function getPackageFields($vars = null)
    {
        $vars = (object) ($vars ?? []);
        $meta = (array) ($vars->meta ?? []);
        $fields = new \ModuleFields();
        $options = [];
        try {
            $row = isset($vars->module_row) && $vars->module_row ? $this->getModuleRow($vars->module_row) : $this->getModuleRow();
            if ($row) {
                foreach ((new Catalog($this->api($row)))->products($this->group(), new Markup(1.0, 0, 'none')) as $p) {
                    $options[(string) $p->id] = $p->categoryName . ' — ' . $p->name . ' (#' . $p->id . ')';
                }
            }
        } catch (\Throwable $e) {
            $options = [];
        }
        $label = $fields->label('HiTechCloud product', 'hc_product');
        $label->attach($options !== []
            ? $fields->fieldSelect('meta[upstream_product_id]', $options, $meta['upstream_product_id'] ?? null, ['id' => 'hc_product'])
            : $fields->fieldText('meta[upstream_product_id]', $meta['upstream_product_id'] ?? null, ['id' => 'hc_product']));
        $fields->setField($label);
        $label = $fields->label('Upstream config options (JSON, optional)', 'hc_custom');
        $label->attach($fields->fieldTextarea('meta[custom]', $meta['custom'] ?? null, ['id' => 'hc_custom']));
        $fields->setField($label);
        $label = $fields->label('Suspension', 'hc_suspend');
        $label->attach($fields->fieldSelect('meta[suspend_mode]', ['api' => 'Suspend upstream (fails if the API cannot)', 'local' => 'Local only (upstream keeps running and is billed)'], $meta['suspend_mode'] ?? 'api', ['id' => 'hc_suspend']));
        $fields->setField($label);
        $label = $fields->label('Cancellation', 'hc_cancel');
        $label->attach($fields->fieldSelect('meta[cancel_mode]', ['immediate' => 'Terminate upstream when Blesta cancels', 'end_of_period' => 'Cancel upstream at the end of its period'], $meta['cancel_mode'] ?? 'immediate', ['id' => 'hc_cancel']));
        $fields->setField($label);

        return $fields;
    }

    public function addPackage(array $vars = null)
    {
        return $this->packageMeta((array) ($vars['meta'] ?? []));
    }

    public function editPackage($package, array $vars = null)
    {
        return $this->packageMeta((array) ($vars['meta'] ?? []));
    }

    /** @param array<string, mixed> $meta */
    protected function packageMeta(array $meta): ?array
    {
        if ((int) ($meta['upstream_product_id'] ?? 0) <= 0) {
            $this->Input->setErrors(['upstream_product_id' => ['empty' => 'Select the HiTechCloud product.']]);

            return null;
        }
        if (!empty($meta['custom']) && !is_array(json_decode((string) $meta['custom'], true))) {
            $this->Input->setErrors(['custom' => ['json' => 'Upstream config options must be valid JSON.']]);

            return null;
        }

        return [
            ['key' => 'upstream_product_id', 'value' => (string) (int) $meta['upstream_product_id'], 'encrypted' => 0],
            ['key' => 'custom', 'value' => (string) ($meta['custom'] ?? ''), 'encrypted' => 0],
            ['key' => 'suspend_mode', 'value' => ($meta['suspend_mode'] ?? 'api') === 'local' ? 'local' : 'api', 'encrypted' => 0],
            ['key' => 'cancel_mode', 'value' => ($meta['cancel_mode'] ?? 'immediate') === 'end_of_period' ? 'end_of_period' : 'immediate', 'encrypted' => 0],
        ];
    }

    public function getAdminAddFields($package, $vars = null)
    {
        return $this->domainField($vars, true);
    }

    public function getClientAddFields($package, $vars = null)
    {
        return $this->domainField($vars, false);
    }

    public function getAdminEditFields($package, $vars = null)
    {
        return $this->domainField($vars, true);
    }

    private function domainField($vars, bool $admin): \ModuleFields
    {
        $vars = (object) ($vars ?? []);
        $fields = new \ModuleFields();
        $label = $fields->label('Hostname / domain', 'hitechcloud_domain');
        $label->attach($fields->fieldText('hitechcloud_domain', $vars->hitechcloud_domain ?? null, ['id' => 'hitechcloud_domain']));
        $fields->setField($label);
        if ($admin) {
            $label = $fields->label('Existing HiTechCloud service id (only when not provisioning)', 'hitechcloud_service_id');
            $label->attach($fields->fieldText('hitechcloud_service_id', $vars->hitechcloud_service_id ?? null, ['id' => 'hitechcloud_service_id']));
            $fields->setField($label);
        }

        return $fields;
    }

    public function addService($package, array $vars = null, $parent_package = null, $parent_service = null, $status = 'pending')
    {
        $vars ??= [];
        $domain = trim((string) ($vars['hitechcloud_domain'] ?? ''));
        $meta = [
            ['key' => 'hitechcloud_domain', 'value' => $domain, 'encrypted' => 0],
            ['key' => 'hitechcloud_service_id', 'value' => (string) (int) ($vars['hitechcloud_service_id'] ?? 0), 'encrypted' => 0],
        ];
        if (($vars['use_module'] ?? 'false') !== 'true') {
            return $meta;
        }
        $result = $this->attempt('order', function () use ($package, $domain, $vars): OrderResult {
            $custom = !empty($package->meta->custom) ? (array) json_decode((string) $package->meta->custom, true) : [];

            return $this->provisioner()->create((int) $package->meta->upstream_product_id, $this->cycleOf($vars, $package), $domain, $custom);
        });
        if (!$result instanceof OrderResult) {
            return null;
        }
        $failed = $result->invoiceId !== null && !$result->invoicePaid && $this->api()->config()->payWithCredit;
        if ($failed) {
            // The upstream order exists: keep its ids so nothing is ordered twice, and say clearly that it is unpaid.
            $this->setMessage('error', (string) $result->paymentNote);
        }

        return [
            ['key' => 'hitechcloud_domain', 'value' => $domain, 'encrypted' => 0],
            ['key' => 'hitechcloud_service_id', 'value' => (string) $result->firstItemId(), 'encrypted' => 0],
            ['key' => 'hitechcloud_order_num', 'value' => (string) $result->orderNumber, 'encrypted' => 0],
            ['key' => 'hitechcloud_invoice_id', 'value' => (string) $result->invoiceId, 'encrypted' => 0],
            ['key' => 'hitechcloud_invoice_paid', 'value' => $failed ? '0' : '1', 'encrypted' => 0],
        ];
    }

    public function editService($package, $service, array $vars = null, $parent_package = null, $parent_service = null)
    {
        return null;
    }

    public function suspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        if (($package->meta->suspend_mode ?? 'api') === 'local') {
            return null;
        }
        $this->attempt('suspend', fn () => $this->provisioner()->suspend($this->serviceId($service)));

        return null;
    }

    public function unsuspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        if (($package->meta->suspend_mode ?? 'api') === 'local') {
            return null;
        }
        $this->attempt('unsuspend', fn () => $this->provisioner()->unsuspend($this->serviceId($service)));

        return null;
    }

    public function cancelService($package, $service, $parent_package = null, $parent_service = null)
    {
        if ((int) ($this->fieldsOf($service)->hitechcloud_service_id ?? 0) <= 0) {
            return null;
        }
        $this->attempt('cancel', function () use ($package, $service) {
            $prov = $this->provisioner();
            $id = $this->serviceId($service);
            if (in_array(strtolower($prov->status($id)), ['cancelled', 'terminated', 'fraud'], true)) {
                return null;
            }

            return ($package->meta->cancel_mode ?? 'immediate') === 'end_of_period'
                ? $prov->cancelAtPeriodEnd($id, 'Cancelled in Blesta')
                : $prov->terminate($id, 'Cancelled in Blesta');
        });

        return null;
    }

    public function uncancelService($package, $service, array $vars = [], $parent_package = null, $parent_service = null)
    {
        $this->Input->setErrors(['hitechcloud' => ['unsupported' => 'The HiTechCloud User API cannot withdraw a cancellation; order the service again instead.']]);

        return false;
    }

    public function renewService($package, $service, $parent_package = null, $parent_service = null)
    {
        $this->attempt('renew', function () use ($service) {
            $r = $this->provisioner()->renew($this->serviceId($service));
            if ($r->invoiceId !== null && !$r->invoicePaid && $this->api()->config()->payWithCredit) {
                throw new ResellerException((string) $r->paymentNote);
            }
        });

        return null;
    }

    public function changeServicePackage($package_from, $package_to, $service, $parent_package = null, $parent_service = null)
    {
        $this->attempt('upgrade', function () use ($package_to, $service) {
            $r = $this->provisioner()->changePackage($this->serviceId($service), (int) $package_to->meta->upstream_product_id, $this->cycleOf([], $package_to, $service));
            if ($r->invoiceId !== null && !$r->invoicePaid && $this->api()->config()->payWithCredit) {
                throw new ResellerException((string) $r->paymentNote);
            }
        });

        return null;
    }

    public function getAdminServiceInfo($service, $package)
    {
        return $this->info($service, true);
    }

    public function getClientServiceInfo($service, $package)
    {
        return $this->info($service, false);
    }

    private function info(object $service, bool $admin): string
    {
        $f = $this->fieldsOf($service);
        if ((int) ($f->hitechcloud_service_id ?? 0) <= 0) {
            return '';
        }
        try {
            $d = $this->provisioner()->details((int) $f->hitechcloud_service_id);
            $keep = ['status', 'domain', 'next_due', 'billingcycle', 'name', 'ip', 'dedicated_ip'];
            $show = array_intersect_key($d, array_flip($keep));
            if ($admin) {
                $show = ['service id' => $f->hitechcloud_service_id, 'invoice paid' => ($f->hitechcloud_invoice_paid ?? '1') === '1' ? 'yes' : 'NO — invoice ' . ($f->hitechcloud_invoice_id ?? '')] + $show;
            }

            return self::table($show);
        } catch (\Throwable $e) {
            return '<p>' . self::esc('HiTechCloud: ' . $e->getMessage()) . '</p>';
        }
    }

    public function getAdminServiceTabs($service)
    {
        return ['tabActions' => ['name' => 'HiTechCloud', 'icon' => 'bi bi-hdd-network']];
    }

    public function getClientServiceTabs($service)
    {
        return (new ServiceActions($this->api(), $this->group()))->available() === [] ? [] : ['tabClientActions' => ['name' => 'HiTechCloud', 'icon' => 'fas fa-server']];
    }

    public function tabActions($package, $service, array $get = null, array $post = null, array $files = null)
    {
        if (($post['hitechcloud_action'] ?? '') === 'pay_invoice') {
            $f = $this->fieldsOf($service);
            $this->attempt('pay', function () use ($f) {
                $r = $this->provisioner()->payIfConfigured(new OrderResult(null, (int) ($f->hitechcloud_invoice_id ?? 0), [], false, null, []));
                if (!$r->invoicePaid) {
                    throw new ResellerException((string) $r->paymentNote);
                }
                $this->setMessage('success', (string) $r->paymentNote);
            });
        }

        return $this->actionsTab($service, $post ?? [], true);
    }

    public function tabClientActions($package, $service, array $get = null, array $post = null, array $files = null)
    {
        return $this->actionsTab($service, $post ?? [], false);
    }

    /** @param array<string, mixed> $post */
    private function actionsTab(object $service, array $post, bool $admin): string
    {
        $id = (int) ($this->fieldsOf($service)->hitechcloud_service_id ?? 0);
        $actions = new ServiceActions($this->api(), $this->group());
        $available = $actions->available();
        $key = (string) ($post['hitechcloud_action'] ?? '');
        if ($id > 0 && isset($available[$key]) && $available[$key]['write']) {
            $this->attempt('action ' . $key, function () use ($available, $key, $id) {
                if ($available[$key]['needs_vm']) {
                    $prov = $this->provisioner();
                    foreach ($prov->listVms($id) as $vm) {
                        $prov->vmAction($id, (string) $vm['id'], substr($key, 3));
                    }
                } else {
                    (new ServiceActions($this->api(), $this->group()))->run($key, $id);
                }
                $this->setMessage('success', 'Done: ' . $key);
            });
        }
        $read = [];
        if ($id > 0) {
            foreach ($available as $k => $def) {
                if (!$def['write']) {
                    try {
                        $read[$def['label_en']] = self::table($actions->run($k, $id));
                    } catch (\Throwable $e) {
                        $read[$def['label_en']] = '<p>' . self::esc($e->getMessage()) . '</p>';
                    }
                }
            }
        }
        $f = $this->fieldsOf($service);

        return $this->hcView('tab_actions', [
            'admin' => $admin,
            'buttons' => array_filter($available, static fn (array $d): bool => $d['write']),
            'read' => $read,
            'unpaid' => $admin && ($f->hitechcloud_invoice_paid ?? '1') === '0' ? (string) ($f->hitechcloud_invoice_id ?? '') : null,
            'provisioned' => $id > 0,
        ]);
    }

    /** @param array<string, mixed> $vars */
    protected function cycleOf(array $vars, object $package, ?object $service = null): string
    {
        $pricing = $service->package_pricing ?? null;
        if ($pricing === null && isset($vars['pricing_id'])) {
            foreach ((array) ($package->pricing ?? []) as $p) {
                if ((int) $p->id === (int) $vars['pricing_id']) {
                    $pricing = $p;
                }
            }
        }
        if ($pricing === null) {
            throw new ResellerException('Cannot determine the billing term of this service.');
        }

        return Cycle::fromTerm((int) $pricing->term, (string) $pricing->period);
    }
}
