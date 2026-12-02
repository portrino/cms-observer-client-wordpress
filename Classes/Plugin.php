<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient;

use Portrino\CmsObserverClient\Admin\SettingsPage;
use Portrino\CmsObserverClient\Command\PushCommand;

final class Plugin
{
    public const CRON_HOOK = 'cms_observer_client_push';

    private function __construct(
        private readonly string $pluginFile,
    ) {}

    public static function register(string $pluginFile): void
    {
        $plugin = new self($pluginFile);

        register_deactivation_hook($pluginFile, [self::class, 'deactivate']);
        add_action('init', $plugin->scheduleCron(...));
        add_action(self::CRON_HOOK, $plugin->pushFromCron(...));

        if (is_admin()) {
            (new SettingsPage(new Configuration()))->register();
            add_action('admin_post_' . SettingsPage::PUSH_ACTION, $plugin->pushFromSettingsPage(...));
        }
        if (defined('WP_CLI') && WP_CLI) {
            \WP_CLI::add_command('cms-observer', new PushCommand($plugin->createReportBuilder(), $plugin->createApiClient()));
        }
    }

    /**
     * Scheduled on init rather than on activation: the activation hook doesn't fire when
     * a plugin gets activated by the database or by Composer-based setups (e.g. Bedrock).
     * Only the main site schedules, so a multisite network sends one report, not one per site.
     */
    public function scheduleCron(): void
    {
        if (is_main_site() && wp_next_scheduled(self::CRON_HOOK) === false) {
            wp_schedule_event(time(), 'daily', self::CRON_HOOK);
        }
    }

    public static function deactivate(): void
    {
        wp_clear_scheduled_hook(self::CRON_HOOK);
    }

    public function pushFromCron(): void
    {
        $this->push();
    }

    private function push(): bool
    {
        try {
            $this->createApiClient()->pushReport($this->createReportBuilder()->build());
        } catch (\Throwable $e) {
            // Also errors other than the rejected push, e.g. a failing report: the settings page is the only output of WP-Cron
            LastPushError::save($e->getMessage());

            return false;
        }

        return true;
    }

    /**
     * The "Send report now" button of the settings page, for sites without WP-CLI access.
     * A failed push needs no own notice: the settings page shows the last push error.
     */
    public function pushFromSettingsPage(): void
    {
        if (!current_user_can(SettingsPage::getCapability())) {
            wp_die(esc_html__('You are not allowed to send the report.', 'cms-observer-client'), '', ['response' => 403]);
        }
        check_admin_referer(SettingsPage::PUSH_ACTION);

        $args = ['page' => SettingsPage::PAGE];
        if ($this->push()) {
            $args['result'] = 'pushed';
        }
        wp_safe_redirect(add_query_arg($args, SettingsPage::getPageUrl()));
        exit;
    }

    private function createReportBuilder(): ReportBuilder
    {
        global $wpdb;

        return new ReportBuilder(
            new EnvironmentService($wpdb instanceof \wpdb ? $wpdb : null),
            new PluginInventoryService(new PluginSlugs(), new ActivePluginFiles()),
            new ThemeInventoryService(),
            new SiteDomains(),
            $this->pluginFile,
        );
    }

    private function createApiClient(): ObserverApiClient
    {
        return new ObserverApiClient(new Configuration());
    }
}
