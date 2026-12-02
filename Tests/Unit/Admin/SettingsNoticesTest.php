<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient\Tests\Unit\Admin;

use Brain\Monkey\Functions;
use Portrino\CmsObserverClient\Admin\SettingsNotices;
use Portrino\CmsObserverClient\Configuration;
use Portrino\CmsObserverClient\Tests\Unit\TestCase;

final class SettingsNoticesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('get_site_option')->justReturn('saved-token');
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_url')->returnArg();
    }

    protected function tearDown(): void
    {
        putenv(Configuration::TOKEN);
        parent::tearDown();
    }

    public function testWarnsAboutATokenSavedOnTheSettingsPage(): void
    {
        $this->expectOutputRegex('/notice-warning inline.*#several-environments/');

        SettingsNotices::renderTokenWarning(new Configuration());
    }

    public function testDoesNotWarnWhenTheEnvironmentSetsTheToken(): void
    {
        putenv('CMS_OBSERVER_TOKEN=env-token');
        $this->expectOutputString('');

        SettingsNotices::renderTokenWarning(new Configuration());
    }
}
