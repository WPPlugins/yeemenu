/**
 * YeeMenu Product Add-ons Admin Panel
 *
 * Handles add/remove of addon groups, options, and sizes
 * in the WooCommerce product edit screen.
 */
(function ($) {
    'use strict';
    $(document).ready(function () {
        var groupIndex = parseInt($('#yeemenu-addon-groups').data('group-count'), 10) || 0;
        // The next free index among rows: the highest one in use + 1. (Counting the rows gave an index that
        // was already taken after a row in the middle had been removed, and two rows then shared one name.)
        function nextIndex($rows, key) {
            var max = -1;
            $rows.each(function () {
                var value = parseInt($(this).data(key), 10);
                if (!isNaN(value) && value > max) {
                    max = value;
                }
            });
            return max + 1;
        }
        // Add Group
        $(document).on('click', '#yeemenu-add-group', function (e) {
            e.preventDefault();
            if (typeof wp.template === 'undefined') {
                return;
            }
            var template = wp.template('yeemenu-addon-group');
            $('#yeemenu-addon-groups').append(template({
                group_index: groupIndex
            }));
            groupIndex++;
        });
        // Remove Group
        $(document).on('click', '.yeemenu-remove-group', function (e) {
            e.preventDefault();
            if (confirm(yeemenuAddonsL10n.confirmRemove)) {
                $(this).closest('.yeemenu-addon-group').remove();
            }
        });
        // Add Option
        $(document).on('click', '.yeemenu-add-option', function (e) {
            e.preventDefault();
            var $group = $(this).closest('.yeemenu-addon-group');
            var gIndex = $group.data('index');
            var oIndex = nextIndex($group.find('.yeemenu-addon-option-wrapper'), 'option-index');
            if (typeof wp.template === 'undefined') {
                return;
            }
            var template = wp.template('yeemenu-addon-option');
            $group.find('.yeemenu-addon-options-list').append(template({
                group_index: gIndex,
                option_index: oIndex
            }));
        });
        // Remove Option
        $(document).on('click', '.yeemenu-remove-option', function (e) {
            e.preventDefault();
            // The option row with its sizes.
            var $wrapper = $(this).closest('.yeemenu-addon-option-wrapper');
            if ($wrapper.length) {
                $wrapper.remove();
            } else {
                $(this).closest('.yeemenu-addon-option').remove();
            }
        });
        // Add Size
        $(document).on('click', '.yeemenu-add-size', function (e) {
            e.preventDefault();
            var $option = $(this).closest('.yeemenu-addon-option-wrapper');
            var gIndex = $option.data('group-index');
            var oIndex = $option.data('option-index');
            var sIndex = nextIndex($option.find('.yeemenu-addon-size'), 'size-index');
            if (typeof wp.template === 'undefined') {
                return;
            }
            var template = wp.template('yeemenu-addon-size');
            $option.find('.yeemenu-addon-sizes').show();
            $option.find('.yeemenu-addon-sizes-list').append(template({
                group_index: gIndex,
                option_index: oIndex,
                size_index: sIndex
            }));
        });
        // Remove Size
        $(document).on('click', '.yeemenu-remove-size', function (e) {
            e.preventDefault();
            var $sizes = $(this).closest('.yeemenu-addon-sizes');
            $(this).closest('.yeemenu-addon-size').remove();
            if ($sizes.find('.yeemenu-addon-size').length === 0) {
                $sizes.hide();
            }
        });
    });
})(jQuery);
