<?php

declare(strict_types=1);

namespace Tests\Feature;

use Composer\InstalledVersions;
use Tests\TestCase;

class PTAdminPackageInstalledTest extends TestCase
{
    public function test_ptadmin_core_package_is_available(): void
    {
        // 以已安装版本的包声明为准，验证 Laravel 自动发现并加载了 Core 的唯一入口。
        $corePath = InstalledVersions::getInstallPath('ptadmin/core');
        self::assertNotNull($corePath);
        $composer = json_decode(file_get_contents($corePath.'/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $providers = $composer['extra']['laravel']['providers'];
        self::assertCount(1, $providers);
        self::assertTrue($this->app->providerIsLoaded($providers[0]));
        self::assertSame('ptadmin', config('ptadmin.api_prefix'));
        self::assertSame('ptadmin', config('ptadmin.route_prefix'));
        self::assertSame('admin', config('ptadmin.web_prefix'));
    }
}
