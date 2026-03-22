<?php
/**
 * NKD_VS_Core — Singleton bootstrap for NKD Variation Swatches plugin.
 * Loads frontend and settings classes after WooCommerce is ready.
 */

defined('ABSPATH') || exit;

class NKD_VS_Core {

    private static ?self $instance = null;

    public static function instance(): self {
        if (null === self::$instance) {
            self::$instance = new self();
            self::$instance->init();
        }
        return self::$instance;
    }

    private function init(): void {
        add_action('woocommerce_init', [$this, 'bootstrap']);
        add_action('init', [$this, 'load_textdomain']);
    }

    public function bootstrap(): void {
        require_once NKD_VS_PLUGIN_DIR . 'includes/class-nkd-vs-settings.php';
        require_once NKD_VS_PLUGIN_DIR . 'includes/class-nkd-vs-frontend.php';

        NKD_VS_Settings::instance();
        NKD_VS_Frontend::instance();
    }

    public function load_textdomain(): void {
        load_plugin_textdomain(
            'nkd-variation-swatches',
            false,
            dirname(plugin_basename(NKD_VS_PLUGIN_FILE)) . '/languages'
        );
    }

    public static function activate(): void {
        // Nothing to do on activation
    }

    public static function deactivate(): void {
        // Nothing to do on deactivation
    }
}
