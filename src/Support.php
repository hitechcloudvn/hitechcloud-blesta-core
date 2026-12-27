<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta;

use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Config;
use HiTechCloud\Reseller\Exception\ResellerException;

/** Helpers shared by the Blesta service and registrar modules. */
trait Support
{
    private ?Api $hcApi = null;

    public function setApi(Api $api): void
    {
        $this->hcApi = $api;
    }

    /** API client for a module row (or the current row). */
    public function api(?object $row = null): Api
    {
        if ($this->hcApi !== null) {
            return $this->hcApi;
        }
        $row ??= $this->getModuleRow();
        if (!$row) {
            throw new ResellerException('No HiTechCloud account is configured for this module.');
        }
        $meta = $row->meta;

        return new Api(Config::fromArray([
            'environment' => ($meta->environment ?? 'production') === 'ote' ? 'ote' : 'production',
            'token' => $meta->token ?? null,
            'pay_with_credit' => ($meta->pay_with_credit ?? 'true') === 'true',
            'user_agent' => 'hitechcloud-blesta/' . $this->hcKey() . ' 0.1.0',
        ]));
    }

    /** Runs $fn, turning reseller errors into Blesta Input errors. Returns null on failure. */
    protected function attempt(string $label, callable $fn): mixed
    {
        try {
            $this->log('hitechcloud|' . $label, null, 'input', true);
            $result = $fn();
            $this->log('hitechcloud|' . $label, 'ok', 'output', true);

            return $result;
        } catch (\Throwable $e) {
            $this->log('hitechcloud|' . $label, $e->getMessage(), 'output', false);
            $this->Input->setErrors(['hitechcloud' => ['error' => $e->getMessage()]]);

            return null;
        }
    }

    /** Validates and returns module row meta (token kept encrypted, unchanged when left blank on edit). */
    protected function rowMeta(array &$vars, ?object $existing = null): ?array
    {
        $token = trim((string) ($vars['token'] ?? ''));
        if ($token === '' && $existing !== null) {
            $token = (string) ($existing->meta->token ?? '');
        }
        $env = ($vars['environment'] ?? 'ote') === 'production' ? 'production' : 'ote';
        $errors = [];
        if (trim((string) ($vars['account_name'] ?? '')) === '') {
            $errors['account_name'] = ['empty' => 'Enter a name for this HiTechCloud account.'];
        }
        if ($token === '') {
            $errors['token'] = ['empty' => 'Enter a personal access token (hbuat_...).'];
        }
        if ($errors === []) {
            try {
                $row = (object) ['meta' => (object) ['environment' => $env, 'token' => $token]];
                $this->api($row)->testConnection();
            } catch (\Throwable $e) {
                $errors['token'] = ['connection' => 'my.hitechcloud.vn rejected the connection: ' . $e->getMessage()];
            }
        }
        if ($errors !== []) {
            $this->Input->setErrors($errors);

            return null;
        }
        $vars['token'] = '';

        return [
            ['key' => 'account_name', 'value' => trim((string) $vars['account_name']), 'encrypted' => 0],
            ['key' => 'environment', 'value' => $env, 'encrypted' => 0],
            ['key' => 'token', 'value' => $token, 'encrypted' => 1],
            ['key' => 'pay_with_credit', 'value' => ($vars['pay_with_credit'] ?? 'false') === 'true' ? 'true' : 'false', 'encrypted' => 0],
            ['key' => 'customer_contact', 'value' => ($vars['customer_contact'] ?? 'false') === 'true' ? 'true' : 'false', 'encrypted' => 0],
        ];
    }

    /** Blesta service fields (list of {key, value}) as an object. */
    protected function fieldsOf(object $service): object
    {
        $out = new \stdClass();
        foreach ((array) ($service->fields ?? []) as $f) {
            $out->{$f->key} = $f->value;
        }

        return $out;
    }

    protected function serviceId(object $service): int
    {
        $id = (int) ($this->fieldsOf($service)->hitechcloud_service_id ?? 0);
        if ($id <= 0) {
            throw new ResellerException('This service has no HiTechCloud service id (it was not provisioned by the module).');
        }

        return $id;
    }

    public static function esc(mixed $v): string
    {
        return htmlspecialchars(is_bool($v) ? ($v ? 'yes' : 'no') : (string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<mixed> $data */
    public static function table(array $data, int $depth = 0): string
    {
        if ($depth > 3) {
            return '';
        }
        $rows = '';
        foreach ($data as $k => $v) {
            $cell = is_array($v) ? self::table($v, $depth + 1) : self::esc($v);
            $rows .= '<tr><th>' . self::esc($k) . '</th><td>' . $cell . '</td></tr>';
        }

        return '<table class="table table-sm">' . $rows . '</table>';
    }

    /** Module key = directory name, e.g. hitechcloud_cloudserver. */
    protected function hcKey(): string
    {
        return basename(dirname((string) (new \ReflectionClass(static::class))->getFileName()));
    }

    protected function hcDir(): string
    {
        return dirname((string) (new \ReflectionClass(static::class))->getFileName());
    }

    protected function hcView(string $name, array $vars): string
    {
        $this->view = new \View($name, 'default');
        $this->view->base_uri = $this->base_uri;
        $this->view->setDefaultView('components' . DS . 'modules' . DS . $this->hcKey() . DS);
        \Loader::loadHelpers($this->view, ['Form', 'Html', 'Widget']);
        foreach ($vars as $k => $v) {
            $this->view->set($k, $v);
        }

        return $this->view->fetch();
    }

    protected function hcBoot(): void
    {
        $this->loadConfig($this->hcDir() . DS . 'config.json');
        \Loader::loadComponents($this, ['Input']);
        \Language::loadLang($this->hcKey(), null, $this->hcDir() . DS . 'language' . DS);
    }

    public function manageAddRow(array &$vars)
    {
        return $this->hcView('add_row', ['vars' => (object) $vars, 'module_key' => $this->hcKey()]);
    }

    public function manageEditRow($module_row, array &$vars)
    {
        if (empty($vars)) {
            $vars = (array) $module_row->meta;
            $vars['token'] = '';
        }

        return $this->hcView('edit_row', ['vars' => (object) $vars, 'module_key' => $this->hcKey()]);
    }

    public function addModuleRow(array &$vars)
    {
        return $this->rowMeta($vars);
    }

    public function editModuleRow($module_row, array &$vars)
    {
        return $this->rowMeta($vars, $module_row);
    }
}
