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
            var oIndex = $group.find('.yeemenu-addon-option').length;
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
            $(this).closest('.yeemenu-addon-option').remove();
        });
        // Add Size
        $(document).on('click', '.yeemenu-add-size', function (e) {
            e.preventDefault();
            var $option = $(this).closest('.yeemenu-addon-option-wrapper');
            var gIndex = $option.data('group-index');
            var oIndex = $option.data('option-index');
            var sIndex = $option.find('.yeemenu-addon-size').length;
            var template = wp.template('yeemenu-addon-size');
            $option.find('.yeemenu-addon-sizes-list').append(template({
                group_index: gIndex,
                option_index: oIndex,
                size_index: sIndex
            }));
        });
        // Remove Size
        $(document).on('click', '.yeemenu-remove-size', function (e) {
            e.preventDefault();
            $(this).closest('.yeemenu-addon-size').remove();
        });
    });
})(jQuery);
