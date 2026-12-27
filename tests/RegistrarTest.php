<?php

declare(strict_types=1);

namespace HiTechCloud\Blesta\Tests;

use HiTechCloud\Blesta\BaseRegistrar;
use HiTechCloud\Blesta\Testing\RegistrarTestCase;

final class HitechcloudDomains extends BaseRegistrar
{
}

final class RegistrarTest extends RegistrarTestCase
{
    protected function moduleClass(): string
    {
        return HitechcloudDomains::class;
    }
}
