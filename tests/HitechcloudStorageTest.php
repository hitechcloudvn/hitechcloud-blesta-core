<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta\Tests;

use HiTechCloud\Blesta\BaseModule;
use HiTechCloud\Blesta\Testing\ModuleTestCase;

final class HitechcloudStorage extends BaseModule
{
    public const GROUP = 'storage';
}

final class HitechcloudStorageTest extends ModuleTestCase
{
    protected function moduleClass(): string
    {
        return HitechcloudStorage::class;
    }
}
