<?php
/**
 * Plugin Name: NKD Variation Swatches
 * Plugin URI:  https://nguyenkhoi.dev/
 * Description: Converts WooCommerce variation dropdowns to pill/button selectors
 * Version:     1.0.0
 * Author:      Nguyên Khôi
 * Author URI:  https://nguyenkhoi.dev/
 * Text Domain: nkd-variation-swatches
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 */

defined('ABSPATH') || exit;

define('NKD_VS_VERSION', '1.0.0');
define('NKD_VS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('NKD_VS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('NKD_VS_PLUGIN_FILE', __FILE__);

require_once NKD_VS_PLUGIN_DIR . 'includes/class-nkd-vs-core.php';

register_activation_hook(__FILE__, ['NKD_VS_Core', 'activate']);
register_deactivation_hook(__FILE__, ['NKD_VS_Core', 'deactivate']);

add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function () {
            echo '<div class="error"><p>'
                . esc_html__('NKD Variation Swatches requires WooCommerce.', 'nkd-variation-swatches')
                . '</p></div>';
        });
        return;
    }
    NKD_VS_Core::instance();
});
