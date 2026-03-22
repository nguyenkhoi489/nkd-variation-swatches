<?php
/**
 * NKD_VS_Settings — WooCommerce Settings API integration.
 *
 * Adds a "Variation Swatches" tab inside WooCommerce → Settings.
 * Stores 4 options: enabled, selected_color, border_radius, font_size.
 * Injects CSS custom properties on wp_head for frontend consumption.
 * Adds "Settings" action link on the WP Admin plugins list page.
 */

defined('ABSPATH') || exit;

class NKD_VS_Settings {

    private static ?self $instance = null;

    public static function instance(): self {
        if (null === self::$instance) {
            self::$instance = new self();
            self::$instance->init();
        }
        return self::$instance;
    }

    private function init(): void {
        // Register WC settings tab
        add_filter('woocommerce_settings_tabs_array', [$this, 'add_settings_tab'], 50);

        // Render tab content
        add_action('woocommerce_settings_tabs_nkd_vs', [$this, 'render_settings']);

        // Save tab content
        add_action('woocommerce_update_options_nkd_vs', [$this, 'save_settings']);

        // Inject CSS custom properties into <head> on all frontend pages
        add_action('wp_head', [$this, 'inject_css_vars']);

        // Add "Settings" link on WP Admin → Plugins page
        add_filter(
            'plugin_action_links_' . plugin_basename(NKD_VS_PLUGIN_FILE),
            [$this, 'add_plugin_action_links']
        );
    }

    /**
     * Add "Settings" shortcut link on the Plugins list page.
     *
     * @param array $links Existing action links.
     * @return array Modified action links.
     */
    public function add_plugin_action_links(array $links): array {
        $settings_url  = admin_url('admin.php?page=wc-settings&tab=nkd_vs');
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            esc_url($settings_url),
            esc_html__('Settings', 'nkd-variation-swatches')
        );
        array_unshift($links, $settings_link);
        return $links;
    }

    /**
     * Add "Variation Swatches" tab to WooCommerce settings tabs list.
     *
     * @param array $tabs Existing tabs array.
     * @return array Modified tabs array.
     */
    public function add_settings_tab(array $tabs): array {
        $tabs['nkd_vs'] = __('Variation Swatches', 'nkd-variation-swatches');
        return $tabs;
    }

    /**
     * Render settings fields using WooCommerce Settings API.
     */
    public function render_settings(): void {
        woocommerce_admin_fields($this->get_settings());
    }

    /**
     * Save settings fields using WooCommerce Settings API.
     */
    public function save_settings(): void {
        woocommerce_update_options($this->get_settings());
    }

    /**
     * Define the 3 settings fields for this tab.
     *
     * @return array WooCommerce settings fields definition.
     */
    public function get_settings(): array {
        return [
            [
                'title' => __('Variation Swatches', 'nkd-variation-swatches'),
                'type'  => 'title',
                'desc'  => __('Configure the appearance of variation pill selectors on product pages.', 'nkd-variation-swatches'),
                'id'    => 'nkd_vs_section_title',
            ],
            [
                'title'   => __('Enable Swatches', 'nkd-variation-swatches'),
                'desc'    => __('Replace variation dropdowns with pill/button selectors on product pages.', 'nkd-variation-swatches'),
                'type'    => 'checkbox',
                'id'      => 'nkd_vs_enabled',
                'default' => 'yes',
            ],
            [
                'title'   => __('Selected Color', 'nkd-variation-swatches'),
                'desc'    => __('Border and text color of the selected pill.', 'nkd-variation-swatches'),
                'type'    => 'color',
                'id'      => 'nkd_vs_selected_color',
                'default' => '#5B4FCF',
                'css'     => 'width: 6em;',
            ],
            [
                'title'             => __('Border Radius (px)', 'nkd-variation-swatches'),
                'desc'              => __('Set to 999 for fully rounded pills, 4 for square corners.', 'nkd-variation-swatches'),
                'type'              => 'number',
                'id'                => 'nkd_vs_border_radius',
                'default'           => '999',
                'css'               => 'width: 5em;',
                'custom_attributes' => [
                    'min'  => '4',
                    'max'  => '999',
                    'step' => '1',
                ],
            ],
            [
                'title'             => __('Font Size (px)', 'nkd-variation-swatches'),
                'desc'              => __('Pill label font size.', 'nkd-variation-swatches'),
                'type'              => 'number',
                'id'                => 'nkd_vs_font_size',
                'default'           => '14',
                'css'               => 'width: 5em;',
                'custom_attributes' => [
                    'min'  => '10',
                    'max'  => '24',
                    'step' => '1',
                ],
            ],
            [
                'type' => 'sectionend',
                'id'   => 'nkd_vs_section_end',
            ],
        ];
    }

    /**
     * Inject CSS custom properties into <head> so pill CSS can consume them.
     * Values are sanitized before output.
     */
    public function inject_css_vars(): void {
        $color  = sanitize_hex_color(get_option('nkd_vs_selected_color', '#5B4FCF')) ?: '#5B4FCF';
        $radius = absint(get_option('nkd_vs_border_radius', 999));
        $size   = absint(get_option('nkd_vs_font_size', 14));

        // Clamp values to valid ranges
        $radius = max(4, min(999, $radius));
        $size   = max(10, min(24, $size));

        printf(
            '<style id="nkd-vs-vars">:root{--nkd-vs-selected-color:%s;--nkd-vs-border-radius:%dpx;--nkd-vs-font-size:%dpx}</style>' . "\n",
            esc_attr($color),
            $radius,
            $size
        );
    }
}
