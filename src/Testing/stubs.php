<?php

// Minimal Blesta stubs so modules can be unit tested without Blesta (never loaded by Blesta).

namespace {
    if (!defined('DS')) {
        define('DS', DIRECTORY_SEPARATOR);
    }
    if (!class_exists('Module')) {
        class BlestaStubInput
        {
            private array $errors = [];

            public function setErrors(array $e): void
            {
                $this->errors = $e;
            }

            public function errors()
            {
                return $this->errors === [] ? false : $this->errors;
            }
        }

        #[\AllowDynamicProperties]
        class Module
        {
            public $Input;
            public $view;
            public $Packages;
            public $Clients;
            public $base_uri = '/admin/';
            /** @var object|null row returned by getModuleRow() */
            public static $testRow = null;
            public array $messages = [];
            public array $logs = [];

            public function loadConfig($file): void
            {
            }

            public function getModuleRow($id = null)
            {
                return static::$testRow;
            }

            public function log($url, $data = null, $direction = 'input', $success = false)
            {
                $this->logs[] = [$url, $direction, $success];

                return 'x';
            }

            public function setMessage($type, $text): void
            {
                $this->messages[] = [$type, $text];
            }

            public function errors()
            {
                return $this->Input->errors();
            }
        }

        class RegistrarModule extends Module
        {
        }

        class BlestaStubField
        {
            public array $attached = [];

            public function __construct(public string $name = '')
            {
            }

            public function attach($f): void
            {
                $this->attached[] = $f;
            }
        }

        class ModuleFields
        {
            public array $fields = [];

            public function label($name, $for = null)
            {
                return new BlestaStubField((string) $for);
            }

            public function fieldText($name, $value = null, array $attributes = [])
            {
                return new BlestaStubField((string) $name);
            }

            public function fieldTextarea($name, $value = null, array $attributes = [])
            {
                return new BlestaStubField((string) $name);
            }

            public function fieldSelect($name, $options = [], $selected = null, array $attributes = [])
            {
                return new BlestaStubField((string) $name);
            }

            public function setField($f): void
            {
                $this->fields[] = $f;
            }
        }

        class View
        {
            public $base_uri;
            public array $vars = [];

            public function __construct(public $file = null, public $view = null)
            {
            }

            public function setDefaultView($d): void
            {
            }

            public function set($k, $v): void
            {
                $this->vars[$k] = $v;
            }

            public function fetch(): string
            {
                return 'VIEW:' . $this->file . ':' . json_encode(array_keys($this->vars));
            }
        }

        class Loader
        {
            /** @var array<string, object> model stubs injected by tests */
            public static array $models = [];

            public static function loadComponents($obj, array $names): void
            {
                if (in_array('Input', $names, true)) {
                    $obj->Input = new BlestaStubInput();
                }
            }

            public static function loadHelpers($obj, array $names): void
            {
            }

            public static function loadModels($obj, array $names): void
            {
                foreach ($names as $n) {
                    $obj->{$n} = self::$models[$n] ?? null;
                }
            }
        }

        class Language
        {
            public static function loadLang($a, $b = null, $c = null): void
            {
            }

            public static function _($key, $return = false, ...$args)
            {
                return $key;
            }
        }

        class Configure
        {
            public static function get($k)
            {
                return 1;
            }
        }
    }
}
