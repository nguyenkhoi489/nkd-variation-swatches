<?php
/**
 * NKD_VS_Frontend — Replaces WooCommerce variation <select> dropdowns with pill/button UI.
 *
 * Hook: woocommerce_dropdown_variation_attribute_options_html (priority 100)
 * Keeps original <select> hidden so WooCommerce JS can still read/update values.
 */

defined('ABSPATH') || exit;

class NKD_VS_Frontend {

    private static ?self $instance = null;

    public static function instance(): self {
        if (null === self::$instance) {
            self::$instance = new self();
            self::$instance->init();
        }
        return self::$instance;
    }

    private function init(): void {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        // Priority 100 — runs after Flatsome swatches (also priority 100, registered earlier)
        add_filter('woocommerce_dropdown_variation_attribute_options_html', [$this, 'render_pills'], 100, 2);
    }

    /**
     * Enqueue CSS + JS only on single product pages.
     */
    public function enqueue_assets(): void {
        if (!is_product()) {
            return;
        }

        wp_enqueue_style(
            'nkd-vs-swatches',
            NKD_VS_PLUGIN_URL . 'assets/css/nkd-swatches.css',
            [],
            NKD_VS_VERSION
        );

        wp_enqueue_script(
            'nkd-vs-swatches',
            NKD_VS_PLUGIN_URL . 'assets/js/nkd-swatches.js',
            ['jquery'],
            NKD_VS_VERSION,
            true // load in footer
        );
    }

    /**
     * Replace <select> HTML with pill buttons + hidden <select>.
     *
     * @param string $html  Original WooCommerce <select> HTML.
     * @param array  $args  {
     *   @type string     $attribute  Taxonomy name e.g. 'pa_color'
     *   @type WC_Product $product    Product object
     *   @type string     $selected   Currently selected value (slug)
     *   @type string     $name       Select name attribute
     *   @type string     $id         Select id attribute
     *   @type string     $class      Select class
     *   @type array      $options    Array of option slugs/values
     * }
     * @return string Combined pill wrapper + hidden select HTML.
     */
    public function render_pills(string $html, array $args): string {
        // Skip if plugin is disabled via settings
        if (get_option('nkd_vs_enabled', 'yes') !== 'yes') {
            return $html;
        }

        // Skip if another plugin (e.g. Flatsome swatches) already converted this attribute.
        // WooCommerce default output always starts with <select — if it doesn't, skip.
        if (stripos(trim($html), '<select') !== 0) {
            return $html;
        }

        $options   = $args['options']   ?? [];
        $attribute = $args['attribute'] ?? '';
        $selected  = $args['selected']  ?? '';
        $name      = $args['name']      ?? ('attribute_' . sanitize_title($attribute));
        $product   = $args['product']   ?? null;

        if (empty($options) || empty($attribute)) {
            return $html;
        }

        // Build pills HTML
        $attr_name_escaped = esc_attr($name);
        $data_attr         = esc_attr('attribute_' . sanitize_title($attribute));

        $pills_html = '<div class="nkd-vs-swatches" data-attribute_name="' . $data_attr . '">';

        foreach ($options as $option_slug) {
            $label        = $this->get_option_label($option_slug, $attribute, $product);
            $is_selected  = ($selected === $option_slug) ? ' selected' : '';
            $slug_escaped = esc_attr($option_slug);
            $label_escaped = esc_html($label);

            $pills_html .= sprintf(
                '<button type="button" class="nkd-vs-pill%s" data-value="%s">%s</button>',
                $is_selected,
                $slug_escaped,
                $label_escaped
            );
        }

        // Hide the original <select> — WooCommerce JS depends on it being present
        $hidden_select = str_replace('<select ', '<select style="display:none" ', $html);

        $pills_html .= $hidden_select;
        $pills_html .= '</div>';

        return $pills_html;
    }

    /**
     * Resolve human-readable label for a variation option slug.
     * Taxonomy attributes: fetch term name. Custom attributes: use slug as-is.
     *
     * @param string          $slug      Option slug or raw value.
     * @param string          $attribute Taxonomy name (e.g. 'pa_color') or custom attribute name.
     * @param WC_Product|null $product   Product object (unused but available for extension).
     * @return string Human-readable label.
     */
    private function get_option_label(string $slug, string $attribute, ?object $product): string {
        // Taxonomy attributes start with 'pa_'
        if (taxonomy_exists($attribute)) {
            $term = get_term_by('slug', $slug, $attribute);
            if ($term && !is_wp_error($term)) {
                return $term->name;
            }
        }
        // Custom attribute or fallback: return slug with underscores as spaces
        return ucfirst(str_replace(['-', '_'], ' ', $slug));
    }
}
