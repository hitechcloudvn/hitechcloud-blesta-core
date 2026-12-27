<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta\Tests;

use HiTechCloud\Blesta\BaseModule;
use HiTechCloud\Blesta\Testing\ModuleTestCase;

final class HitechcloudCloudserver extends BaseModule
{
    public const GROUP = 'cloudserver';
}

final class HitechcloudCloudserverTest extends ModuleTestCase
{
    protected function moduleClass(): string
    {
        return HitechcloudCloudserver::class;
    }
}
