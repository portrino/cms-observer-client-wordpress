<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient\Tests\Unit;

use Brain\Monkey\Functions;
use Portrino\CmsObserverClient\Admin\SettingsPage;
use Portrino\CmsObserverClient\LastPushError;
use Portrino\CmsObserverClient\Plugin;

final class PluginTest extends TestCase
{
    public function testTheCronPushKeepsAnyErrorForTheSettingsPage(): void
    {
        /** @var array<string, callable> $actions */
        $actions = [];
        $savedOptions = [];
        Functions\when('register_deactivation_hook')->justReturn(true);
        Functions\when('is_admin')->justReturn(false);
        Functions\when('add_action')->alias(static function (string $hook, callable $callback) use (&$actions): bool {
            $actions[$hook] = $callback;

            return true;
        });
        // Building the report fails before the API client is involved
        Functions\when('get_bloginfo')->alias(static function (): never {
            throw new \Error('Report failed');
        });
        Functions\when('update_site_option')->alias(static function (string $option, mixed $value) use (&$savedOptions): bool {
            $savedOptions[$option] = $value;

            return true;
        });

        Plugin::register('/path/to/cms-observer-client.php');
        $actions[Plugin::CRON_HOOK]();

        self::assertSame('Report failed', $savedOptions[LastPushError::OPTION]);
    }

    public function testThePushButtonRedirectsToTheSettingsPageWhichShowsTheError(): void
    {
        $savedOptions = [];
        $actions = $this->registerAdmin();
        Functions\when('current_user_can')->justReturn(true);
        Functions\expect('check_admin_referer')->once()->with(SettingsPage::PUSH_ACTION)->andReturn(1);
        Functions\when('admin_url')->returnArg();
        Functions\when('add_query_arg')->alias(static fn(array $args, string $url): string => $url . '?' . http_build_query($args));
        Functions\when('get_bloginfo')->alias(static function (): never {
            throw new \Error('Report failed');
        });
        Functions\when('update_site_option')->alias(static function (string $option, mixed $value) use (&$savedOptions): bool {
            $savedOptions[$option] = $value;

            return true;
        });
        // Stops the handler where it would redirect and exit
        Functions\when('wp_safe_redirect')->alias(static function (string $url): never {
            throw new \RuntimeException('redirect: ' . $url);
        });

        $this->expectExceptionMessage('redirect: options-general.php?page=cms-observer-client');
        try {
            $actions['admin_post_' . SettingsPage::PUSH_ACTION]();
        } finally {
            self::assertSame('Report failed', $savedOptions[LastPushError::OPTION]);
        }
    }

    public function testThePushButtonRefusesUsersWithoutTheCapability(): void
    {
        $actions = $this->registerAdmin();
        Functions\when('current_user_can')->justReturn(false);
        Functions\when('esc_html__')->returnArg();
        Functions\expect('wp_die')->once()->andThrow(new \RuntimeException('wp_die'));
        Functions\expect('get_bloginfo')->never();

        $this->expectExceptionMessage('wp_die');
        $actions['admin_post_' . SettingsPage::PUSH_ACTION]();
    }

    /**
     * @return array<string, callable>
     */
    private function registerAdmin(): array
    {
        $actions = [];
        Functions\when('register_deactivation_hook')->justReturn(true);
        Functions\when('is_admin')->justReturn(true);
        Functions\when('is_multisite')->justReturn(false);
        Functions\when('add_action')->alias(static function (string $hook, callable $callback) use (&$actions): bool {
            $actions[$hook] = $callback;

            return true;
        });

        Plugin::register('/path/to/cms-observer-client.php');

        return $actions;
    }
}
