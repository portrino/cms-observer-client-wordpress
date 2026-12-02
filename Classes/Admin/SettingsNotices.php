<?php

declare(strict_types=1);

namespace Portrino\CmsObserverClient\Admin;

use Portrino\CmsObserverClient\Configuration;
use Portrino\CmsObserverClient\LastPushError;

/**
 * The notices of SettingsPage.
 */
final class SettingsNotices
{
    private const SEVERAL_ENVIRONMENTS_DOCS = 'https://github.com/portrino/cms-observer-client-wordpress#several-environments-production-staging-';

    /**
     * The notice for the result the redirect after saving or pushing carries.
     */
    public static function renderResult(): void
    {
        $notices = [
            'updated' => ['success', __('Settings saved.', 'cms-observer-client')],
            'https-required' => ['error', __('The API URL must use https. It was not saved.', 'cms-observer-client')],
            'pushed' => ['success', __('The report was sent to the CMS Observer.', 'cms-observer-client')],
        ];
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects one of the fixed notices, changes nothing
        $result = isset($_GET['result']) ? sanitize_key(wp_unslash($_GET['result'])) : '';
        if (isset($notices[$result])) {
            [$type, $message] = $notices[$result];
            printf('<div class="notice notice-%s"><p>%s</p></div>', esc_attr($type), esc_html($message));
        }
    }

    public static function renderLastPushError(): void
    {
        $error = LastPushError::get();
        if ($error !== '') {
            /* translators: %s: error message */
            $message = sprintf(__('The last report to the CMS Observer failed: %s', 'cms-observer-client'), $error);
            echo '<div class="notice notice-error"><p>' . esc_html($message) . '</p></div>';
        }
    }

    /**
     * Only for a token saved on the settings page: one from the environment doesn't travel with the database.
     */
    public static function renderTokenWarning(Configuration $configuration): void
    {
        if ($configuration->getSource(Configuration::TOKEN) !== Configuration::SOURCE_SETTINGS) {
            return;
        }
        // "inline" keeps WordPress from moving the notice up below the page title
        printf(
            '<div class="notice notice-warning inline"><p>%s <a href="%s" target="_blank" rel="noopener">%s</a></p></div>',
            esc_html__('Prefer the environment variable or the constant in each environment: a token saved here lives in the database and travels with it, e.g. when staging gets a copy of the production database.', 'cms-observer-client'),
            esc_url(self::SEVERAL_ENVIRONMENTS_DOCS),
            esc_html__('How to set up several environments', 'cms-observer-client'),
        );
    }
}
