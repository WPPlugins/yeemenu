(function ($) {
    'use strict';
    $(function () {
        $('#yeemenu_timeslot_filter').on('change', function () {
            $('#yeemenu_timeslot_date').css('display', ($(this).val() === 'custom') ? 'inline-block' : 'none');
        });
        $('.yeemenu-edit-btn').on('click', function () {
            $('#yeemenu-admin-display-box').slideUp(200);
            $('#yeemenu-admin-edit-box').slideDown(200);
        });
        // Toggle to display mode
        $('.yeemenu-cancel-btn').on('click', function () {
            $('#yeemenu-admin-edit-box').slideUp(200);
            $('#yeemenu-admin-display-box').slideDown(200);
        });
        // Service type conditional guest field
        $('#_yeemenu_service_type').on('change', function () {
            if ($(this).val() === 'dine_in') {
                $('.yeemenu-guest-field').fadeIn(200);
            } else {
                $('.yeemenu-guest-field').fadeOut(200);
            }
        });
        // --- Global Settings / Shipping Method Instance Settings ---
        function checkFreeShippingRequirement() {
            // Use attribute selector to match any instance (woocommerce_yeekit_shipping_{instance_id}_free_shipping_requirement)
            var $requirement = $('select[id$="_free_shipping_requirement"]');
            var requirement = $requirement.val();
            // Find the base ID prefix (e.g., woocommerce_yeekit_shipping_8_)
            var baseId = '';
            if ($requirement.length) {
                baseId = $requirement.attr('id').replace('free_shipping_requirement', '');
            }
            // Check if enable_free_shipping is checked
            var $enableCheckbox = $('[id^="' + baseId + 'enable_free_shipping"]');
            var isEnabled = $enableCheckbox.is(':checked');
            // Hide all dependent fields by default
            $('[id^="' + baseId + 'free_shipping_requirement"]').closest('tr').hide();
            $('[id^="' + baseId + 'min_amount"]').closest('tr').hide();
            $('[id^="' + baseId + 'min_item_quantity"]').closest('tr').hide();
            $('[id^="' + baseId + 'ignore_discounts"]').closest('tr').hide();
            $('[id^="' + baseId + 'free_shipping_label"]').closest('tr').hide();
            $('[id^="' + baseId + 'enable_lffs_notice"]').closest('tr').hide();
            $('[id^="' + baseId + 'lffs_notice_text"]').closest('tr').hide();
            $('[id^="' + baseId + 'show_lffs_progress"]').closest('tr').hide();
            $('[id^="' + baseId + 'lffs_display_locations"]').closest('tr').hide();
            // If enable_free_shipping is not checked, hide everything and return
            if (!isEnabled) {
                return;
            }
            // Show the requirement select if enabled
            $('[id^="' + baseId + 'free_shipping_requirement"]').closest('tr').show();
            if (requirement) {
                // Always show label and LFFS fields if a requirement is selected
                $('[id^="' + baseId + 'free_shipping_label"]').closest('tr').show();
                $('[id^="' + baseId + 'enable_lffs_notice"]').closest('tr').show();
                // Show LFFS sub-fields if LFFS is enabled
                var lffsEnabled = $('[id^="' + baseId + 'enable_lffs_notice"]').is(':checked');
                if (lffsEnabled) {
                    $('[id^="' + baseId + 'lffs_notice_text"]').closest('tr').show();
                    $('[id^="' + baseId + 'show_lffs_progress"]').closest('tr').show();
                    $('[id^="' + baseId + 'lffs_display_locations"]').closest('tr').show();
                }
            }
            if (requirement === 'order_amount' || requirement === 'order_amount_or_coupon' || requirement === 'order_amount_and_coupon') {
                $('[id^="' + baseId + 'min_amount"]').closest('tr').show();
                $('[id^="' + baseId + 'ignore_discounts"]').closest('tr').show();
            } else if (requirement === 'item_quantity') {
                $('[id^="' + baseId + 'min_item_quantity"]').closest('tr').show();
            }
        }
        // Bind to free_shipping_requirement field
        if ($('select[id$="_free_shipping_requirement"]').length) {
            $('select[id$="_free_shipping_requirement"]').on('change', checkFreeShippingRequirement);
            checkFreeShippingRequirement();
        }
        // Also bind to LFFS enable checkbox to show/hide sub-fields
        $(document).on('change', 'input[id$="_enable_lffs_notice"]', checkFreeShippingRequirement);
        // Bind to enable_free_shipping checkbox to show/hide entire section
        $(document).on('change', 'input[id$="_enable_free_shipping"]', checkFreeShippingRequirement);
        // --- Rules Table ---
        // Initialize rule index based on existing rows
        var ruleIndex = $('#yeekit-rules-list .yeekit-rule-row').length;
        $('#yeekit-add-rule').on('click', function () {
            var template = $('#yeekit-rule-template').html();
            // Replace placeholder with index
            var row = template.replace(/{{INDEX}}/g, ruleIndex);
            var $row = $(row);
            $('#yeekit-rules-list').append($row);
            ruleIndex++;
            // Trigger change to set initial visibility states for the new row
            $row.find('.yeekit-condition-select').trigger('change');
            // Initialize enhanced selects (Select2) for new row
            $(document.body).trigger('wc-enhanced-select-init');
        });
        $(document).on('click', '.yeekit-remove-rule', function () {
            $(this).closest('.yeekit-rule-row').remove();
        });
        // Helper to get unit suffix
        function getYeekitUnit(val) {
            var units = {
                'price': '$',
                'value': '$', // Repeater Price
                'item': 'qty',
                'cart_line_item': 'lines',
                'weight': 'kg',
                'dimensional_weight': 'kg',
                'product_length': 'cm',
                'product_width': 'cm',
                'product_height': 'cm',
                'max_dimension': 'cm',
                'total_overall_dimensions': 'cm',
                'volume': 'cm³',
                'shipping_cost': '$',
                'product_stock_quantity': 'qty'
            };
            return units[val] || '';
        }
        $(document).on('change', '.yeekit-condition-select', function () {
            var val = $(this).val();
            // Find wrapper
            var $wrapper = $(this).closest('.yeekit-condition-wrapper');
            var $settings = $wrapper.find('.yeekit-condition-settings');
            if (val === 'none') {
                $settings.hide();
            } else {
                $settings.css('display', 'flex');
                // Toggle Field Types
                var $min = $settings.find('.yeekit-ctrl-min');
                var $max = $settings.find('.yeekit-ctrl-max');
                var $prod = $settings.find('.yeekit-ctrl-products');
                var $cat = $settings.find('.yeekit-ctrl-categories');
                var $tag = $settings.find('.yeekit-ctrl-tags');
                var $class = $settings.find('.yeekit-ctrl-shipping-classes');
                var $stock = $settings.find('.yeekit-ctrl-stock-status');
                var $role = $settings.find('.yeekit-ctrl-user-roles');
                var $day = $settings.find('.yeekit-ctrl-days');
                var $time = $settings.find('.yeekit-ctrl-time');
                var $opSelect = $settings.find('.yeekit-operator-select');
                // Reset all specific controls hidden
                $min.hide(); $max.hide();
                $prod.hide(); $cat.hide(); $tag.hide(); $class.hide(); $stock.hide();
                $role.hide(); $day.hide(); $time.hide();
                if (val === 'product') {
                    $prod.show();
                    updateOpToList($opSelect);
                    $(document.body).trigger('wc-enhanced-select-init');
                } else if (val === 'product_category') {
                    $cat.show();
                    updateOpToList($opSelect);
                    $(document.body).trigger('wc-enhanced-select-init');
                } else if (val === 'product_tag') {
                    $tag.show();
                    updateOpToList($opSelect);
                    $(document.body).trigger('wc-enhanced-select-init');
                } else if (val === 'shipping_class') {
                    $class.show();
                    updateOpToList($opSelect);
                    $(document.body).trigger('wc-enhanced-select-init');
                } else if (val === 'user_role') {
                    $role.show();
                    updateOpToList($opSelect);
                    $(document.body).trigger('wc-enhanced-select-init');
                } else if (val === 'day_of_the_week') {
                    $day.show();
                    updateOpToList($opSelect);
                    $(document.body).trigger('wc-enhanced-select-init');
                } else if (val === 'time_of_the_day') {
                    $time.css('display', 'flex'); // Flex for two inputs
                    if ($opSelect.find('option[value="is"]').length === 0) {
                        $opSelect.html('<option value="is">is</option><option value="is_not">is not</option>');
                    }
                } else if (val === 'product_stock_status') {
                    $stock.show();
                    if ($opSelect.find('option[value="is"]').length === 0) {
                        $opSelect.html('<option value="is">is</option><option value="is_not">is not</option>');
                    }
                } else {
                    $min.show();
                    $max.show();
                    if ($opSelect.find('option[value="is"]').length === 0) {
                        $opSelect.html('<option value="is">is</option><option value="is_not">is not</option>');
                    }
                }
                function updateOpToList($select) {
                    if ($select.find('option[value="any"]').length === 0) {
                        $select.html('<option value="any">Any</option><option value="all">All</option><option value="none">None</option>');
                    }
                }
                // Update Unit Suffix
                var unit = getYeekitUnit(val);
                var $suffixes = $settings.find('.yeekit-input-suffix');
                $suffixes.each(function () {
                    var $s = $(this);
                    var $g = $s.parent();
                    if (unit) {
                        $s.text(unit);
                        $g.addClass('has-suffix');
                    } else {
                        $g.removeClass('has-suffix');
                    }
                });
            }
        });
        // Trigger change on load for existing rows to set correct states
        $('.yeekit-condition-select').trigger('change');
        // --- Additional Costs Repeater ---
        // Handle Based On change to update Per suffix
        $(document).on('change', '.yeekit-ac-based-on', function () {
            var val = $(this).val();
            var $row = $(this).closest('.yeekit-ac-row');
            var $perGroup = $row.find('.yeekit-ac-per-group');
            var $suffix = $perGroup.find('.yeekit-input-suffix');
            var unit = getYeekitUnit(val);
            if (unit) {
                $suffix.text(unit);
                $perGroup.addClass('has-suffix');
            } else {
                $perGroup.removeClass('has-suffix');
            }
        });
        // Initial trigger for existing AC rows
        $('.yeekit-ac-based-on').trigger('change');
        $(document).on('click', '.yeekit-add-ac', function () {
            var $btn = $(this);
            var $ruleRow = $btn.closest('.yeekit-rule-row');
            var $acList = $ruleRow.find('.yeekit-ac-list');
            // Determine Rule Index by regex on the Cost input
            // Name format: woocommerce_yeekit_rules[INDEX][cost]
            var costInputName = $ruleRow.find('input[name*="[cost]"]').first().attr('name');
            var ruleIndex = 0;
            if (costInputName) {
                var match = costInputName.match(/woocommerce_yeekit_rules\[(\d+)\]/);
                if (match) {
                    ruleIndex = match[1];
                }
            }
            // Determine next AC Index
            var acIndex = $acList.find('.yeekit-ac-row').length;
            var template = $('#yeekit-ac-row-template').html();
            var row = template.replace(/{{INDEX}}/g, ruleIndex).replace(/{{AC_INDEX}}/g, acIndex);
            var $newRow = $(row);
            $acList.append($newRow);
            // Trigger change to set default suffix
            $newRow.find('.yeekit-ac-based-on').trigger('change');
        });
        $(document).on('click', '.yeekit-remove-ac', function () {
            $(this).closest('.yeekit-ac-row').remove();
        });
        // Import Rules
        $(document).on('click', '.yeekit-import-btn', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var instanceId = $btn.data('instance-id');
            var nonce = $btn.data('nonce');
            var $fileInput = $('#yeekit-import-file-' + instanceId);
            var $spinner = $btn.siblings('.yeekit-import-spinner');
            var file = $fileInput[0].files[0];
            if (!file) {
                alert('Please select a JSON file to import.');
                return;
            }
            if (!confirm('Are you sure you want to import rules? This will overwrite existing rules.')) {
                return;
            }
            var formData = new FormData();
            formData.append('action', 'yeekit_import_rules');
            formData.append('instance_id', instanceId);
            formData.append('nonce', nonce);
            formData.append('import_file', file);
            $btn.prop('disabled', true);
            $spinner.addClass('is-active');
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function (response) {
                    if (response.success) {
                        alert('Import successful!');
                        location.reload();
                    } else {
                        alert('Import failed: ' + (response.data.message || 'Unknown error'));
                        $btn.prop('disabled', false);
                        $spinner.removeClass('is-active');
                    }
                },
                error: function () {
                    alert('Import failed: Server error');
                    $btn.prop('disabled', false);
                    $spinner.removeClass('is-active');
                }
            });
        });

        // --- CPT Settings (Menu Settings) ---
        // Initialization for selectWoo is now handled automatically by WooCommerce 
        // via the 'wc-enhanced-select' class on the select elements.


        // --- Store Branches Settings ---
        var branchIndex = $('#yeemenu-branch-rows .yeemenu-branch-card').length;
        $('#yeemenu-add-branch').on('click', function (e) {
            e.preventDefault();
            if (typeof wp.template === 'undefined') {
                return;
            }
            var template = wp.template('yeemenu-branch-row');
            var row = template({
                index: branchIndex
            });
            $('#yeemenu-branch-rows').append(row);
            branchIndex++;
        });

        $(document).on('click', '.yeemenu-remove-branch', function () {
            $(this).closest('.yeemenu-branch-card').remove();
        });

        // --- Restaurant Timings Settings ---
        // Toggle closed
        $(document).on('change', '.yeemenu-closed-toggle', function () {
            var $block = $(this).closest('.yeemenu-day-block');
            if ($(this).is(':checked')) {
                $block.find('.yeemenu-slots-container').slideUp(150);
                $block.find('.yeemenu-add-slot').hide();
                $block.css('background', '#f9f9f9');
                $block.addClass('is-closed');
            } else {
                $block.find('.yeemenu-slots-container').slideDown(150);
                $block.find('.yeemenu-add-slot').show();
                $block.css('background', '#fff');
                $block.removeClass('is-closed');
            }
        });

        // Add slot
        $(document).on('click', '.yeemenu-add-slot', function () {
            var day = $(this).data('day');
            var $container = $(this).closest('.yeemenu-day-block').find('.yeemenu-slots-container');
            var idx = $container.find('.yeemenu-slot-row').length;
            var row = '<div class="yeemenu-slot-row">' +
                '<input type="time" name="yeemenu_restaurant_timings[' + day + '][slots][' + idx + '][open]" value="" />' +
                '<span>→</span>' +
                '<input type="time" name="yeemenu_restaurant_timings[' + day + '][slots][' + idx + '][close]" value="" />' +
                '<button type="button" class="button yeemenu-remove-slot" title="Remove Slot"><span class="dashicons dashicons-no-alt"></span></button>' +
                '</div>';
            $container.append(row);
        });

        // Remove slot
        $(document).on('click', '.yeemenu-remove-slot', function () {
            $(this).closest('.yeemenu-slot-row').remove();
        });

        // --- Top Selling Products Customization Toggle ---
        function toggleTopSellingSettings() {
            var $showCheck = $('#yeemenu_show_top_selling');
            var $customCheck = $('#yeemenu_custom_top_selling');
            var $prodsRow = $('#yeemenu-top-selling-prods-row');

            console.log('YeeMenu Admin: showCheck length', $showCheck.length, 'customCheck length', $customCheck.length);

            if ($showCheck.length === 0) return;

            var $customRow = $customCheck.closest('tr');

            if ($showCheck.is(':checked')) {
                $customRow.show();
                if ($customCheck.is(':checked')) {
                    $prodsRow.show();
                } else {
                    $prodsRow.hide();
                }
            } else {
                $customRow.hide();
                $prodsRow.hide();
            }
        }
        $(document).on('change', '#yeemenu_show_top_selling, #yeemenu_custom_top_selling', function () {
            toggleTopSellingSettings();
        });
        // Initial check
        toggleTopSellingSettings();

        // --- Layout Notice ---
        function toggleLayoutNotice() {
            var $layout = $('#yeemenu_layout');
            var $notice = $('#yeemenu-layout-full-notice');
            if ($layout.val() === 'top') {
                $notice.show();
            } else {
                $notice.hide();
            }
        }
        $(document).on('change', '#yeemenu_layout', toggleLayoutNotice);
        toggleLayoutNotice();
    });
})(jQuery);
