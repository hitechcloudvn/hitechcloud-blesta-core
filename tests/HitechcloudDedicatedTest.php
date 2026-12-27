<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta\Tests;

use HiTechCloud\Blesta\BaseModule;
use HiTechCloud\Blesta\Testing\ModuleTestCase;

final class HitechcloudDedicated extends BaseModule
{
    public const GROUP = 'dedicated';
}

final class HitechcloudDedicatedTest extends ModuleTestCase
{
    protected function moduleClass(): string
    {
        return HitechcloudDedicated::class;
    }
}
