<?php

namespace SimPay\WooCommerce\Update;

/**
 * Feeds new releases to the WordPress updater, so the shop updates the plugin like any other one.
 */
final class PluginUpdater
{
    private const API_URL = 'https://api.simpay.pl/ecommerce/plugin/woocommerce/version';
    private const RELEASES_URL = 'https://github.com/SimPaypl/simpay-payment-woocommerce/releases';
    private const AUTO_UPDATE_OPTION = 'simpay_auto_update_enabled_once';

    public static function register(): void
    {
        // The hook name ends with the host of the "Update URI" plugin header.
        add_filter('update_plugins_simpay.pl', [self::class, 'latestRelease'], 10, 3);
        add_filter('plugins_api', [self::class, 'details'], 10, 3);
        add_action('admin_init', [self::class, 'enableAutoUpdateOnce']);
    }

    /**
     * @param array|false $update
     * @return array|false
     */
    public static function latestRelease($update, array $pluginData, string $pluginFile)
    {
        if ($pluginFile !== WC_SIMPAY_BASENAME) {
            return $update;
        }

        $response = wp_remote_get(self::API_URL, [
            'timeout' => 10,
            'headers' => ['Accept' => 'application/json'],
        ]);
        if (wp_remote_retrieve_response_code($response) !== 200) {
            return $update;
        }

        $release = json_decode(wp_remote_retrieve_body($response), true)['data'] ?? [];
        $version = (string) ($release['version'] ?? '');
        $package = (string) ($release['zip_url'] ?? '');

        // A source archive (/archive/refs/tags/) has no vendor directory and would break the shop.
        if ($version === '' || !str_starts_with($package, self::RELEASES_URL . '/download/')) {
            return $update;
        }

        return [
            'slug' => dirname(WC_SIMPAY_BASENAME),
            'version' => $version,
            'url' => self::RELEASES_URL,
            'package' => $package,
        ];
    }

    /**
     * Fills the "View details" window, which WordPress would otherwise look up on wordpress.org.
     *
     * @param object|array|false $result
     * @param object $args
     * @return object|array|false
     */
    public static function details($result, string $action, $args)
    {
        if ($action !== 'plugin_information' || ($args->slug ?? '') !== dirname(WC_SIMPAY_BASENAME)) {
            return $result;
        }

        $update = get_site_transient('update_plugins')->response[WC_SIMPAY_BASENAME] ?? null;

        return (object) [
            'name' => 'SimPay Online Payments for WooCommerce',
            'slug' => $args->slug,
            'version' => $update->new_version ?? WC_SIMPAY_VERSION,
            'homepage' => 'https://simpay.pl',
            'sections' => [
                'changelog' => sprintf(
                    '<p><a href="%s" target="_blank">%s</a></p>',
                    esc_url(self::RELEASES_URL),
                    esc_html__('See the list of changes on GitHub', 'simpay')
                ),
            ],
        ];
    }

    /**
     * Turns auto-updates on a single time, so an administrator can still turn them off on the plugins page.
     */
    public static function enableAutoUpdateOnce(): void
    {
        if (get_site_option(self::AUTO_UPDATE_OPTION)) {
            return;
        }

        $plugins = (array) get_site_option('auto_update_plugins', []);
        $plugins[] = WC_SIMPAY_BASENAME;
        update_site_option('auto_update_plugins', array_values(array_unique($plugins)));
        update_site_option(self::AUTO_UPDATE_OPTION, '1');
    }
}
