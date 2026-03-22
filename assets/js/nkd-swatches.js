/**
 * nkd-swatches.js — Pill ↔ WooCommerce select sync + availability detection.
 *
 * Availability is computed directly from data-product_variations JSON
 * (same source WooCommerce uses) rather than reading option.disabled,
 * which avoids timing issues with WooCommerce's async processing.
 *
 * Depends on jQuery (loaded by WooCommerce).
 * Must NOT break wc-add-to-cart-variation.js contract.
 */
(function ($) {
    'use strict';

    // ─── Availability: read from WC variation JSON ────────────────────────────

    /**
     * Compute and apply disabled class to pills based on WooCommerce variation data.
     *
     * A pill is AVAILABLE if at least one active variation matches:
     *  - this attribute = pill's value (or variation wildcard '')
     *  - all OTHER attributes = their currently selected value (or wildcard '')
     *
     * Falls back to reading option.disabled when variation data is not embedded
     * (i.e. products with many variations that use AJAX loading).
     *
     * @param {jQuery} $form .variations_form jQuery object
     */
    function syncAvailabilityInForm($form) {
        var variationsData = $form.data('product_variations');

        if (variationsData && variationsData.length) {
            syncAvailabilityFromData($form, variationsData);
        } else {
            // AJAX mode fallback: mirror option.disabled state set by WooCommerce
            syncAvailabilityFromOptions($form);
        }
    }

    /**
     * Compute availability from embedded JSON variation data.
     * @param {jQuery} $form
     * @param {Array}  variationsData  Array of variation objects from data-product_variations
     */
    function syncAvailabilityFromData($form, variationsData) {
        // Snapshot of ALL attribute selections right now
        var currentSelections = {};
        $form.find('.variations select').each(function () {
            var name = $(this).data('attribute_name') || $(this).attr('name');
            if (name) {
                currentSelections[name] = $(this).val() || '';
            }
        });

        var attrNames = Object.keys(currentSelections);

        $form[0].querySelectorAll('.nkd-vs-swatches').forEach(function (wrapper) {
            var attrName = wrapper.dataset.attribute_name; // e.g. "attribute_pa_kich-thuoc"
            if (!attrName) return;

            wrapper.querySelectorAll('.nkd-vs-pill').forEach(function (pill) {
                var pillValue = pill.dataset.value;

                // A pill is available if at least one active variation satisfies:
                //   - for THIS attribute: variation value = pillValue (or wildcard '')
                //   - for OTHER attributes: variation value = current selection (or wildcard '')
                var isAvailable = variationsData.some(function (v) {
                    if (!v.variation_is_active) return false;
                    if (!v.attributes) return false;

                    return attrNames.every(function (selName) {
                        var varVal = v.attributes[selName] || '';

                        if (selName === attrName) {
                            // Check if variation includes this pill's value
                            return varVal === '' || varVal === pillValue;
                        }

                        // For other attributes: if nothing selected yet, skip check
                        var selectedVal = currentSelections[selName];
                        if (!selectedVal) return true;

                        // Variation must match current selection (or be a wildcard)
                        return varVal === '' || varVal === selectedVal;
                    });
                });

                pill.classList.toggle('disabled', !isAvailable);
            });
        });
    }

    /**
     * Fallback: mirror option.disabled from WooCommerce-managed <select> onto pills.
     * Used when variation data is loaded via AJAX (large catalogs).
     * @param {jQuery} $form
     */
    function syncAvailabilityFromOptions($form) {
        $form[0].querySelectorAll('.nkd-vs-swatches').forEach(function (wrapper) {
            var select = wrapper.querySelector('select');
            if (!select) return;
            wrapper.querySelectorAll('.nkd-vs-pill').forEach(function (pill) {
                var opt = select.querySelector('option[value="' + pill.dataset.value + '"]');
                pill.classList.toggle('disabled', opt ? opt.disabled : false);
            });
        });
    }

    // ─── Selected state sync ──────────────────────────────────────────────────

    /**
     * Sync selected class on all pills from their hidden <select> current value.
     * @param {jQuery} $form
     */
    function syncSelectedInForm($form) {
        $form[0].querySelectorAll('.nkd-vs-swatches').forEach(function (wrapper) {
            var select = wrapper.querySelector('select');
            if (!select) return;
            var currentVal = select.value;
            wrapper.querySelectorAll('.nkd-vs-pill').forEach(function (pill) {
                pill.classList.toggle('selected', pill.dataset.value === currentVal);
            });
        });
    }

    // ─── Pill Click Handler ───────────────────────────────────────────────────

    /**
     * Attach click handler to all pills within a swatches wrapper.
     * @param {jQuery} $form
     * @param {HTMLElement} wrapper .nkd-vs-swatches element
     */
    function attachPillClickHandlers($form, wrapper) {
        wrapper.querySelectorAll('.nkd-vs-pill').forEach(function (pill) {
            pill.addEventListener('click', function () {
                if (pill.classList.contains('disabled')) return;

                var select = wrapper.querySelector('select');
                if (!select) return;

                var val = pill.dataset.value;

                // Clicking an already-selected pill: delegate to WC's reset button
                // so price/image/add-to-cart and all pill states restore correctly.
                if (select.value === val) {
                    var $resetBtn = $form.find('.reset_variations');
                    if ($resetBtn.length) {
                        $resetBtn.trigger('click');
                    } else {
                        // Fallback: no reset button visible, reset manually
                        $form.find('.variations select').val('');
                        $form.trigger('reset_data');
                    }
                    return;
                }

                var newVal = val;

                select.value = newVal;

                // Update selected UI immediately
                wrapper.querySelectorAll('.nkd-vs-pill').forEach(function (p) {
                    p.classList.remove('selected');
                });
                pill.classList.add('selected');

                // Trigger via jQuery so WooCommerce's jQuery .on('change') handlers fire.
                // wc-add-to-cart-variation.js uses jQuery event binding.
                $(select).trigger('change');

                // Re-compute availability immediately using variation data
                // (before WC fires update_variation_values, for instant feedback)
                syncAvailabilityInForm($form);
            });
        });
    }

    // ─── WooCommerce Form Event Listeners ────────────────────────────────────

    /**
     * Bind WooCommerce variation form events to keep pills in sync.
     * @param {jQuery} $form .variations_form jQuery object
     */
    function bindWooCommerceFormEvents($form) {
        // WC resets all selections (e.g. "Clear" button clicked, or partial selection)
        $form.on('reset_data', function () {
            // Clear selected + re-enable all pills (WC has re-enabled all options)
            $form[0].querySelectorAll('.nkd-vs-pill').forEach(function (pill) {
                pill.classList.remove('selected', 'disabled');
            });
            // Recompute availability based on current select values
            syncAvailabilityInForm($form);
            // Re-apply .selected from select values — WC fires reset_data on partial
            // selections (not all attributes chosen yet) WITHOUT clearing select values,
            // so we must re-sync to keep user's current choice visible as active.
            syncSelectedInForm($form);
        });

        // WC has recomputed which options are valid — sync availability
        $form.on('update_variation_values', function () {
            syncAvailabilityInForm($form);
        });

        // WC found a matching variation — keep selected state consistent
        $form.on('found_variation', function () {
            syncSelectedInForm($form);
            syncAvailabilityInForm($form);
        });

        // "Clear" button click: immediately wipe all pill states before WC event chain
        // fires reset_data, so pills feel instantly reset with no visual lag.
        $form.on('click', '.reset_variations', function () {
            $form[0].querySelectorAll('.nkd-vs-pill').forEach(function (pill) {
                pill.classList.remove('selected', 'disabled');
            });
        });
    }

    // ─── Init ─────────────────────────────────────────────────────────────────

    function init() {
        document.querySelectorAll('.variations_form').forEach(function (formEl) {
            var $form = $(formEl);

            formEl.querySelectorAll('.nkd-vs-swatches').forEach(function (wrapper) {
                attachPillClickHandlers($form, wrapper);
            });

            bindWooCommerceFormEvents($form);

            // Initial sync in case a variation is pre-selected (e.g. URL param)
            syncSelectedInForm($form);
            syncAvailabilityInForm($form);
        });
    }

    $(document).ready(init);

})(jQuery);
