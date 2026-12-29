<?php
/*
 * Plugin Name: SimPay Online Payments for WooCommerce
 * Requires Plugins: woocommerce
 * Plugin URI: https://simpay.pl
 * GitHub Plugin URI: https://github.com/SimPaypl/simpay-payment-woocommerce
 * Description: Accept fast and secure online payments with SimPay – BLIK, online transfers and instant payments. Easy integration and smooth checkout for your customers.
 * Version: 1.5.0
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * Update URI: https://simpay.pl/woocommerce
 * Author: Payments Solution Sp. z o.o.
 * Author URI: https://simpay.pl
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: simpay
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WC_SIMPAY_VERSION', '1.5.0' );
define( 'WC_SIMPAY_PATH', plugin_dir_path( __FILE__ ) );
define( 'WC_SIMPAY_URL', plugin_dir_url( __FILE__ ) );
define( 'WC_SIMPAY_FILE', __FILE__ );
define( 'WC_SIMPAY_BASENAME', plugin_basename( __FILE__ ) );

require WC_SIMPAY_PATH . 'vendor/autoload.php';

// Install/upgrade database tables on activation
register_activation_hook( __FILE__, function () {
    \SimPay\WooCommerce\Database\Installer::install();
});

add_action( 'plugins_loaded', function () {
    // Check DB version on every load (handles manual updates without re-activation)
    \SimPay\WooCommerce\Database\Installer::install();
    \SimPay\WooCommerce\Plugin::run();
});