/**
 * YeeMenu Public JS
 */
(function ($) {
    'use strict';
    $(document).ready(function () {
        // Tag the body so we can scope global CSS overrides (like hiding WC checkout drawers)
        if ($('.yeemenu-container').length > 0) {
            $('body').addClass('yeemenu-page-active');
        }
        // Sync localStorage with preferences provided by the server if they exist
        if (typeof yeemenu_ajax !== 'undefined' && yeemenu_ajax.preferences) {
            var prefs = yeemenu_ajax.preferences;
            if (prefs.service_type) localStorage.setItem('yeemenu_service_type', prefs.service_type);
            if (prefs.branch) localStorage.setItem('yeemenu_branch', prefs.branch);
            if (prefs.slot) localStorage.setItem('yeemenu_preorder_slot', prefs.slot);
            if (prefs.guest_count) localStorage.setItem('yeemenu_guest_count', prefs.guest_count);
        }
        // Move WC mini cart to the end of categories list when scrolling down
        var $miniCart = $('.wc-block-mini-cart');
        var isLayoutRight = $('.yeemenu-layout-right').length > 0;
        // Auto-select first service type if none is stored
        var storedServiceType = localStorage.getItem('yeemenu_service_type');
        if (!storedServiceType) {
            var $firstTab = $('.yeemenu-cart-service-selector .yeemenu-service-tab').first();
            if ($firstTab.length === 0) {
                $firstTab = $('.yeemenu-service-tab').first(); // fallback to any service tab
            }
            if ($firstTab.length) {
                storedServiceType = $firstTab.data('service') || '';
                if (storedServiceType) {
                    localStorage.setItem('yeemenu_service_type', storedServiceType);
                    $(document.body).trigger('yeemenu_service_changed', [storedServiceType]);
                }
            }
        }
        if ($miniCart.length && !isLayoutRight) {
            var $header = $('.yeemenu-header');
            var $cartWrapper = $('<div class="yeemenu-category-item yeemenu-cart-wrapper" style="justify-content: center;"></div>');
            $(window).on('scroll', function () {
                var $catSection = $('.yeemenu-categories-section');
                if ($catSection.length) {
                    var rect = $catSection[0].getBoundingClientRect();
                    // The CSS for .yeemenu-categories-section has top: 0 (or 32/46px with admin bar)
                    var threshold = parseInt($catSection.css('top'), 10) || 0;
                    if (rect.top <= threshold + 1) {
                        if (!$miniCart.parent().hasClass('yeemenu-cart-wrapper')) {
                            $miniCart.appendTo($cartWrapper);
                            $('.yeemenu-categories-list').append($cartWrapper);
                        }
                    } else {
                        if ($miniCart.parent().hasClass('yeemenu-cart-wrapper')) {
                            $miniCart.appendTo($header);
                            $cartWrapper.detach();
                        }
                    }
                }
            });
            // Trigger once on load to handle initial scroll position
            $(window).trigger('scroll');
        }
        // --- RESTAURANT TIMINGS TOGGLE ---
        $(document.body).on('click', '.yeemenu-timings-list-more', function () {
            var $this = $(this);
            var $list = $this.siblings('.yeemenu-timings-list');
            // Toggle classes for animation and visibility
            $this.toggleClass('is-expanded');
            $list.toggleClass('is-expanded');
        });
        // When add to cart starts loading
        $(document.body).on('adding_to_cart', function (event, $button, data) {
            if ($button && $button.hasClass('yeemenu-product-add-btn')) {
                // Change icon to loading (e.g. sync or hourglass_empty)
                $button.find('.material-icons-outlined').text('sync');
                $button.addClass('yeemenu-btn-loading');
            }
        });
        // When add to cart finishes successfully
        $(document.body).on('added_to_cart', function (event, fragments, cart_hash, $button) {
            if ($button && $button.hasClass('yeemenu-product-add-btn')) {
                if (window.wp && wp.data && wp.data.dispatch) {
                    wp.data.dispatch('wc/store/cart').receiveCart({});
                    wp.data.dispatch('wc/store/cart').invalidateResolutionForStore();
                }
                // Remove loading state class
                $button.removeClass('yeemenu-btn-loading');
                // Change icon to checkmark
                $button.find('.material-icons-outlined').text('done');
                // Add success animation class
                $button.addClass('yeemenu-add-success');
                // Revert button back to original state after 3 seconds
                setTimeout(function () {
                    $button.removeClass('yeemenu-add-success');
                    $button.find('.material-icons-outlined').text('add');
                }, 3000);
            }
        });
        // AJAX Category Filtering
        $('.yeemenu-category-item').on('click', function (e) {
            e.preventDefault();
            var $this = $(this);
            var categorySlug = $this.data('category-slug');
            var categoryName = $this.find('.yeemenu-category-name').text();
            var $grid = $('.yeemenu-products-grid');
            var limit = $grid.data('limit') || 10;
            // Handle active class state
            $('.yeemenu-category-icon').removeClass('yeemenu-category-active');
            $this.find('.yeemenu-category-icon').addClass('yeemenu-category-active');
            // Update section title dynamically
            $('.yeemenu-section-title-products').text(categoryName);
            // Add basic loading state
            $grid.css('opacity', '0.5');
            $.ajax({
                url: yeemenu_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'yeemenu_filter_products',
                    nonce: yeemenu_ajax.nonce,
                    category: categorySlug,
                    limit: limit
                },
                success: function (response) {
                    if (response.success && response.data.html) {
                        $grid.html(response.data.html);
                    }
                },
                complete: function () {
                    $grid.css('opacity', '1');
                }
            });
        });
        // AJAX Global Search with Debounce
        var searchTimeout = null;
        $('.yeemenu-search-input').on('input', function (e) {
            var searchQuery = $(this).val();
            var $grid = $('.yeemenu-products-grid');
            var limit = $grid.data('limit') || 10;
            // Optional: get current active category to filter *within* it, or clear it.
            // We'll clear the category visual state if searching globally, or keep it if business logic requires.
            // Let's keep the category if it's active so we search inside the category.
            //var activeCategory = $('.yeemenu-category-active').closest('.yeemenu-category-item').data('category-slug') || '';
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function () {
                $grid.css('opacity', '0.5');
                // If it's a global search you might want to change the title
                if (searchQuery.trim().length > 0) {
                    $('.yeemenu-section-title-products').text(yeemenu_ajax.i18n.search_results);
                } else {
                    var oldCatName = $('.yeemenu-category-active').closest('.yeemenu-category-item').find('.yeemenu-category-name').text();
                    $('.yeemenu-section-title-products').text(oldCatName || yeemenu_ajax.i18n.top_selling);
                }
                $.ajax({
                    url: yeemenu_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'yeemenu_filter_products',
                        nonce: yeemenu_ajax.nonce,
                        //category: activeCategory,
                        search: searchQuery,
                        limit: limit
                    },
                    success: function (response) {
                        if (response.success && response.data.html) {
                            $grid.html(response.data.html);
                        }
                    },
                    complete: function () {
                        $grid.css('opacity', '1');
                    }
                });
            }, 500); // 500ms debounce
        });
        // Quick View Logic
        $(document).on('click', '.yeemenu-quickview-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var productId = $(this).data('product_id');
            var $modal = $('#yeemenu-quickview-modal');
            var $overlay = $('.yeemenu-quickview-overlay');
            var $body = $('.yeemenu-quickview-body');
            // Show loading state
            $body.html('<div style="text-align: center; padding: 40px;"><span class="material-icons-outlined" style="font-size: 32px; animation: yeemenu-spin 1s linear infinite;">sync</span></div>');
            $overlay.show();
            $modal.show();
            $('body').css('overflow', 'hidden'); // Prevent background scrolling
            $.ajax({
                url: yeemenu_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'yeemenu_quickview',
                    nonce: yeemenu_ajax.nonce,
                    product_id: productId
                },
                success: function (response) {
                    if (response.success && response.data.html) {
                        $body.html(response.data.html);
                        // Initialize WooCommerce variable product scripts if they exist
                        if (typeof $.fn.wc_variation_form !== 'undefined') {
                            $body.find('.variations_form').wc_variation_form();
                            $body.find('.variations_form .variations select').change();
                        }
                        // Custom event to initialize Add-ons after HTML is rendered
                        $(document).trigger('yeemenu_quickview_loaded', [$body]);
                    } else {
                        $body.html('<p>' + (response.data.message || yeemenu_ajax.i18n.error_loading) + '</p>');
                    }
                },
                error: function () {
                    $body.html('<p>' + yeemenu_ajax.i18n.error_server + '</p>');
                }
            });
        });
        // Close Quick View
        $('.yeemenu-quickview-close, .yeemenu-quickview-overlay').on('click', function (e) {
            e.preventDefault();
            $('#yeemenu-quickview-modal, .yeemenu-quickview-overlay').hide();
            $('body').css('overflow', ''); // Restore scrolling
        });
        // Custom Quantity Buttons
        $(document).on('click', '.yeemenu-qty-btn.plus', function (e) {
            e.preventDefault();
            var $input = $(this).siblings('.yeemenu-qty-input');
            $input.val(parseInt($input.val()) + 1);
        });
        $(document).on('click', '.yeemenu-qty-btn.minus', function (e) {
            e.preventDefault();
            var $input = $(this).siblings('.yeemenu-qty-input');
            var val = parseInt($input.val()) - 1;
            if (val >= 1) {
                $input.val(val);
            }
        });
        // Grid/List View Toggle
        $('.yeemenu-view-btn').on('click', function () {
            var view = $(this).data('view');
            $('.yeemenu-view-btn').removeClass('active');
            $(this).addClass('active');
            var $grid = $('.yeemenu-products-grid');
            if (view === 'list') {
                $grid.addClass('yeemenu-products-list');
                // Optional: Save preference to localStorage or cookie
                localStorage.setItem('yeemenu_view_preference', 'list');
            } else {
                $grid.removeClass('yeemenu-products-list');
                localStorage.setItem('yeemenu_view_preference', 'grid');
            }
        });
        // Initialize view from saved preference
        var savedView = localStorage.getItem('yeemenu_view_preference');
        if (savedView === 'list') {
            $('.yeemenu-view-btn[data-view="list"]').click();
        }
        // Custom Variation Radio Selection
        $(document).on('change', '.yeemenu-variation-selectors input[type="radio"]', function () {
            var $radio = $(this);
            var $container = $radio.closest('.yeemenu-custom-addons');
            // UI styling
            $radio.closest('.yeemenu-variation-list').find('.yeemenu-addon-option-item').removeClass('active');
            $radio.closest('.yeemenu-addon-option-item').addClass('active');
            matchVariation($container);
            updateAvailableAttributes($container);
            updateAddonsPrice($container);
        });
        // Function to find matching variation and update base price
        function matchVariation($container) {
            var $selectors = $container.find('.yeemenu-variation-selectors');
            var variations = $selectors.data('variations') || [];
            if (!variations.length) return;
            // Collect selected attributes
            var selectedAttrs = {};
            var allSelected = true;
            $selectors.find('.yeemenu-variation-group').each(function () {
                var attrName = $(this).data('attribute-name');
                var val = $(this).find('input:checked').val() || '';
                selectedAttrs[attrName] = val;
                if (val === '') {
                    allSelected = false;
                }
            });
            // Find matching variation
            var matchedVariation = null;
            if (allSelected) {
                // Find variation where all non-wildcard attributes match
                matchedVariation = variations.find(function (variation) {
                    var match = true;
                    for (var attr in selectedAttrs) {
                        // variation.attributes[attr] might be "" for "Any {Attribute}"
                        if (variation.attributes[attr] !== "" && variation.attributes[attr] !== selectedAttrs[attr]) {
                            match = false;
                            break;
                        }
                    }
                    return match;
                });
            }
            if (matchedVariation) {
                $container.find('input[name="yeemenu_variation_id"]').val(matchedVariation.variation_id);
                // Use display_price or min_price from variation data
                var price = matchedVariation.display_price;
                $container.data('base-price', price);
            } else {
                $container.find('input[name="yeemenu_variation_id"]').val(0);
                // Optionally reset to product min price if no match
            }
        }
        // Function to grey out/disable attribute values that don't match current selections
        function updateAvailableAttributes($container) {
            var $selectors = $container.find('.yeemenu-variation-selectors');
            var variations = $selectors.data('variations') || [];
            if (!variations.length) return;
            $selectors.find('.yeemenu-variation-group').each(function () {
                var $group = $(this);
                var currentAttrName = $group.data('attribute-name');
                $group.find('.yeemenu-addon-option-item input[type="radio"]').each(function () {
                    var $radio = $(this);
                    var radioVal = $radio.val();
                    // Check if there is ANY variation that matches this radio's value AND other selected attributes
                    var isPossible = variations.some(function (v) {
                        // 1. Matches this radio's value (or variation is wildcard for this attr)
                        if (v.attributes[currentAttrName] !== "" && v.attributes[currentAttrName] !== radioVal) {
                            return false;
                        }
                        // 2. Matches other selections in other groups
                        var matchOthers = true;
                        $selectors.find('.yeemenu-variation-group').not($group).each(function () {
                            var otherAttrName = $(this).data('attribute-name');
                            var otherVal = $(this).find('input:checked').val();
                            if (otherVal && v.attributes[otherAttrName] !== "" && v.attributes[otherAttrName] !== otherVal) {
                                matchOthers = false;
                                return false; // break loop
                            }
                        });
                        return matchOthers;
                    });
                    if (isPossible) {
                        $radio.prop('disabled', false).closest('.yeemenu-addon-option-item').removeClass('yeemenu-out-of-stock');
                    } else {
                        // If it's already checked but now impossible, uncheck it (should rarely happen with radios)
                        if ($radio.is(':checked')) {
                            $radio.prop('checked', false).closest('.yeemenu-addon-option-item').removeClass('active');
                        }
                        $radio.prop('disabled', true).closest('.yeemenu-addon-option-item').addClass('yeemenu-out-of-stock');
                    }
                });
                // Hide the group if it has 0 or only 1 available option (no choice to be made)
                var $availableOptions = $group.find('.yeemenu-addon-option-item:not(.yeemenu-out-of-stock)');
                if ($availableOptions.length <= 1) {
                    $group.hide();
                    // If only one, ensure it's selected in the background if nothing is checked
                    if ($availableOptions.length === 1 && $group.find('input:checked').length === 0) {
                        var $onlyRadio = $availableOptions.find('input');
                        $onlyRadio.prop('checked', true);
                        $onlyRadio.closest('.yeemenu-addon-option-item').addClass('active');
                    }
                } else {
                    $group.show();
                }
            });
        }
        // Custom Add-ons: Live Price Calculation
        function updateAddonsPrice($container) {
            var basePrice = parseFloat($container.data('base-price')) || 0;
            var addonsPrice = 0;
            // Calculate total from selected radios and checkboxes
            $container.find('.yeemenu-addon-group-frontend').each(function () {
                var $group = $(this);
                // Only select the parent-level inputs (inside .yeemenu-addon-label)
                $group.find('.yeemenu-addon-option-item > .yeemenu-addon-label > input:checked').each(function () {
                    var $optionInput = $(this);
                    addonsPrice += parseFloat($optionInput.data('price')) || 0;
                    // If it has a selected size, add that too
                    var $wrapper = $optionInput.closest('.yeemenu-addon-option-item');
                    var $sizeInput = $wrapper.find('.yeemenu-addon-sizes-frontend input[type="radio"]:checked');
                    if ($sizeInput.length > 0) {
                        addonsPrice += parseFloat($sizeInput.data('price')) || 0;
                    }
                });
            });
            var totalPrice = basePrice + addonsPrice;
            var totalPriceHtml = yeemenu_format_money(totalPrice);
            $container.find('.yeemenu-calculated-price').html(totalPriceHtml);
            // Validation check to enable/disable button
            var allRequiredMet = true;
            // Check variations if present (check hidden input value instead of :checked)
            var $varIdInput = $container.find('input[name="yeemenu_variation_id"]');
            if ($varIdInput.length > 0 && ($varIdInput.val() === '0' || $varIdInput.val() === '')) {
                allRequiredMet = false;
            }
            // Check addons
            $container.find('.yeemenu-addon-group-frontend[data-required="1"]').each(function () {
                var $group = $(this);
                var $checkedOptions = $group.find('.yeemenu-addon-label input:checked');
                if ($checkedOptions.length === 0) {
                    allRequiredMet = false;
                } else {
                    // Check if selected options with sizes have a size selected
                    $checkedOptions.each(function () {
                        var $wrapper = $(this).closest('.yeemenu-addon-option-item');
                        var $sizes = $wrapper.find('.yeemenu-addon-sizes-frontend');
                        if ($sizes.length > 0 && $sizes.find('input:checked').length === 0) {
                            allRequiredMet = false;
                        }
                    });
                }
            });
            var $addBtn = $container.find('.yeemenu-custom-add-to-cart');
            // Also target standard WooCommerce add to cart button on single product pages
            var $form = $container.closest('form.cart');
            if ($form.length) {
                var $standardBtn = $form.find('.single_add_to_cart_button');
                $addBtn = $addBtn.add($standardBtn);
            }
            if (allRequiredMet) {
                $addBtn.prop('disabled', false).removeClass('yeemenu-btn-disabled');
            } else {
                $addBtn.prop('disabled', true).addClass('yeemenu-btn-disabled');
            }
        }
        // Extremely basic JS formatter matching WooCommerce defaults
        function yeemenu_format_money(amount) {
            var symbol = yeemenu_ajax.currency_symbol || '$';
            var pos = yeemenu_ajax.currency_pos || 'left';
            var formatted = parseFloat(amount).toFixed(2);
            if (pos === 'left') return symbol + formatted;
            if (pos === 'right') return formatted + symbol;
            if (pos === 'left_space') return symbol + ' ' + formatted;
            if (pos === 'right_space') return formatted + ' ' + symbol;
            return symbol + formatted;
        }
        $(document).on('change', '.yeemenu-addon-label input', function () {
            var $container = $(this).closest('.yeemenu-custom-addons');
            var $optionWrapper = $(this).closest('.yeemenu-addon-option-frontend-wrapper');
            var $sizes = $optionWrapper.find('.yeemenu-addon-sizes-frontend');
            // Stylistic updates
            if ($(this).attr('type') === 'radio') {
                $(this).closest('.yeemenu-addon-options-list').find('.yeemenu-addon-option-item').removeClass('active');
                $(this).closest('.yeemenu-addon-options-list').find('.yeemenu-addon-sizes-frontend').slideUp(200);
                if ($(this).is(':checked')) {
                    $(this).closest('.yeemenu-addon-option-item').addClass('active');
                    if ($sizes.length) $sizes.slideDown(200);
                }
            } else {
                if ($(this).is(':checked')) {
                    $(this).closest('.yeemenu-addon-option-item').addClass('active');
                    if ($sizes.length) $sizes.slideDown(200);
                } else {
                    $(this).closest('.yeemenu-addon-option-item').removeClass('active');
                    if ($sizes.length) {
                        $sizes.slideUp(200);
                        $sizes.find('input').prop('checked', false);
                    }
                }
            }
            updateAddonsPrice($container);
        });
        $(document).on('change', '.yeemenu-size-label input', function () {
            var $container = $(this).closest('.yeemenu-custom-addons');
            $(this).closest('.yeemenu-addon-sizes-list-frontend').find('.yeemenu-size-label').removeClass('active');
            $(this).closest('.yeemenu-size-label').addClass('active');
            updateAddonsPrice($container);
        });
        // Initialize Add-ons on modal load (checks required states)
        $(document).on('yeemenu_quickview_loaded', function (e, $body) {
            var $addonsContainer = $body.find('.yeemenu-custom-addons');
            if ($addonsContainer.length) {
                // Auto-select if only one option in a group
                $addonsContainer.find('.yeemenu-variation-group').each(function () {
                    var $radios = $(this).find('input[type="radio"]:not(:disabled)');
                    if ($radios.length === 1) {
                        $radios.prop('checked', true);
                        $radios.closest('.yeemenu-addon-option-item').addClass('active');
                    }
                });
                matchVariation($addonsContainer);
                updateAvailableAttributes($addonsContainer);
                updateAddonsPrice($addonsContainer);
            }
        });
        // Initialize Add-ons on Single Product Page
        var $singleAddons = $('.yeemenu-single-product-addons');
        if ($singleAddons.length) {
            updateAddonsPrice($singleAddons);
        }
        // Intercept standard WooCommerce form submit to inject add-on data
        $(document).on('submit', 'form.cart', function (e) {
            var $form = $(this);
            var $btn = $form.find('.single_add_to_cart_button');
            // Prevent submission if the add to cart button was disabled by our validation
            if ($btn.prop('disabled') || $btn.hasClass('yeemenu-btn-disabled')) {
                e.preventDefault();
                return false;
            }
            var $addonsContainer = $form.find('.yeemenu-single-product-addons');
            if (!$addonsContainer.length) {
                return;
            }
            var addonData = [];
            $addonsContainer.find('.yeemenu-addon-group-frontend').each(function () {
                var $group = $(this);
                var groupName = $group.find('.yeemenu-addon-group-title').text().trim();
                $group.find('.yeemenu-addon-option-item > .yeemenu-addon-label > input:checked').each(function () {
                    var $optionInput = $(this);
                    var $wrapper = $optionInput.closest('.yeemenu-addon-option-frontend-wrapper');
                    var $sizeInput = $wrapper.find('.yeemenu-addon-sizes-frontend input[type="radio"]:checked');
                    var item = {
                        id: $optionInput.val(),
                        price: parseFloat($optionInput.data('price')) || 0,
                        name: $optionInput.data('name'),
                        group_name: groupName
                    };
                    if ($sizeInput.length > 0) {
                        item.size = {
                            id: $sizeInput.val(),
                            name: $sizeInput.data('name'),
                            price: parseFloat($sizeInput.data('price')) || 0
                        };
                    }
                    addonData.push(item);
                });
            });
            $addonsContainer.find('input[name="yeemenu_addons_json"]').val(JSON.stringify(addonData));
        });
        $(document).on("click", '.yeemenu-header .wc-block-mini-cart', function (e) {
            $('body').addClass('yeemenu-cart-open');
        })
        $(document).on("click", '.wc-block-components-drawer__screen-overlay', function (e) {
            $('body').removeClass('yeemenu-cart-open');
        })
        // Unified Custom Add to Cart AJAX
        $(document).on('click', '.yeemenu-custom-addons .yeemenu-custom-add-to-cart', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $container = $btn.closest('.yeemenu-custom-addons');
            var productId = $container.data('product-id');
            var variationId = $container.find('input[name="yeemenu_variation_id"]').val() || 0;
            var quantity = $container.find('input[name="quantity"]').val() || 1;
            // Gather Add-on Data
            var addonData = [];
            $container.find('.yeemenu-addon-group-frontend').each(function () {
                var $group = $(this);
                var groupName = $group.find('.yeemenu-addon-group-title').text().trim();
                $group.find('.yeemenu-addon-option-item > .yeemenu-addon-label > input:checked').each(function () {
                    var $optionInput = $(this);
                    var $wrapper = $optionInput.closest('.yeemenu-addon-option-frontend-wrapper');
                    var $sizeInput = $wrapper.find('.yeemenu-addon-sizes-frontend input[type="radio"]:checked');
                    var item = {
                        id: $optionInput.val(),
                        price: parseFloat($optionInput.data('price')) || 0,
                        name: $optionInput.data('name'),
                        group_name: groupName
                    };
                    if ($sizeInput.length > 0) {
                        item.size = {
                            id: $sizeInput.val(),
                            name: $sizeInput.data('name'),
                            price: parseFloat($sizeInput.data('price')) || 0
                        };
                    }
                    addonData.push(item);
                });
            });
            $btn.prop('disabled', true).addClass('yeemenu-btn-loading');
            $btn.find('.material-icons-outlined').text('sync').css('animation', 'yeemenu-spin 1s linear infinite');
            var ajaxData = {
                action: 'yeemenu_add_to_cart',
                nonce: yeemenu_ajax.nonce,
                product_id: productId,
                variation_id: variationId,
                quantity: quantity,
                addons: JSON.stringify(addonData),
                // Include service info to ensure it persists or syncs during add-to-cart
                service_type: localStorage.getItem('yeemenu_service_type') || '',
                branch: localStorage.getItem('yeemenu_branch') || '',
                slot: localStorage.getItem('yeemenu_preorder_slot') || '',
                guest_count: localStorage.getItem('yeemenu_guest_count') || '1'
            };
            // Inject selected attributes for WooCommerce validation (crucial for "Any Size" wildcards)
            $container.find('.yeemenu-variation-selectors .yeemenu-variation-group').each(function () {
                var attrName = $(this).data('attribute-name');
                var val = $(this).find('input:checked').val() || '';
                if (attrName && val) {
                    ajaxData[attrName] = val;
                }
            });
            $.ajax({
                url: yeemenu_ajax.ajax_url,
                type: 'POST',
                data: ajaxData,
                success: function (response) {
                    if (response.success) {
                        $btn.removeClass('yeemenu-btn-loading');
                        $btn.find('.material-icons-outlined').text('done').css('animation', 'none');
                        $(document.body).trigger('wc_fragment_refresh');
                        $(document.body).trigger('wc_fragments_refreshed');
                        if (window.wp && wp.data && wp.data.dispatch) {
                            wp.data.dispatch('wc/store/cart').receiveCart({});
                            wp.data.dispatch('wc/store/cart').invalidateResolutionForStore();
                        }
                        if (response.data.fragments) {
                            $.each(response.data.fragments, function (key, value) {
                                $(key).replaceWith(value);
                            });
                        }
                        setTimeout(function () {
                            $('#yeemenu-quickview-modal, .yeemenu-quickview-overlay').hide();
                            $('body').css('overflow', '');
                        }, 1000);
                    } else {
                        alert(response.data.message || yeemenu_ajax.i18n.error_add_cart);
                        $btn.prop('disabled', false).removeClass('yeemenu-btn-loading');
                        $btn.find('.material-icons-outlined').text('add_shopping_cart').css('animation', 'none');
                    }
                },
                error: function () {
                    alert(yeemenu_ajax.i18n.server_error);
                    $btn.prop('disabled', false).removeClass('yeemenu-btn-loading');
                    $btn.find('.material-icons-outlined').text('add_shopping_cart').css('animation', 'none');
                }
            });
        });
        // Service Type Modal Logic
        var storedServiceType = localStorage.getItem('yeemenu_service_type');
        var modalDismissed = localStorage.getItem('yeemenu_modal_dismissed');
        var $serviceModal = $('#yeemenu-service-modal');
        var $serviceOverlay = $('#yeemenu-service-overlay');
        if ($serviceModal.length) {
            if (!modalDismissed && !storedServiceType) {
                // Show modal if never dismissed and no service chosen
                $serviceOverlay.show();
                $serviceModal.show();
                $('body').css('overflow', 'hidden');
            }
        }
        // Close button on modal
        $(document).on('click', '.yeemenu-service-close', function () {
            $serviceModal.hide();
            $serviceOverlay.hide();
            $('body').css('overflow', '');
            localStorage.setItem('yeemenu_modal_dismissed', '1');
        });
        // Helper to sync service state to WooCommerce session
        function yeemenuSyncSession() {
            var service = localStorage.getItem('yeemenu_service_type') || '';
            var branch = localStorage.getItem('yeemenu_branch') || '';
            var slot = localStorage.getItem('yeemenu_preorder_slot') || '';
            return $.ajax({
                url: yeemenu_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'yeemenu_sync_session',
                    nonce: yeemenu_ajax.nonce,
                    service_type: service,
                    branch: branch,
                    slot: slot,
                    guest_count: localStorage.getItem('yeemenu_guest_count') || '1',
                    order_note: $('#yeemenu-note-input').val() || ''
                },
                success: function (response) {
                    if (response.success && typeof $(document.body).trigger === 'function') {
                        // Refresh checkout if we are on the checkout page
                        if ($('form.checkout').length) {
                            $(document.body).trigger('update_checkout');
                        }
                    }
                }
            });
        }
        // Handle tab selection (both in modal and mini-cart)
        $(document).on('click', '.yeemenu-service-tab', function () {
            var selectedService = $(this).data('service');
            // If it's inside the mini cart, sync the main modal tabs and just save state
            var isMiniCart = $(this).closest('.yeemenu-cart-service-selector').length > 0;
            if (isMiniCart) {
                // Update UI in mini cart
                $('.yeemenu-cart-service-selector .yeemenu-service-tab').removeClass('active');
                $(this).addClass('active');
                // Save to local storage directly without confirming
                localStorage.setItem('yeemenu_service_type', selectedService);
                // Sync main modal to match
                $('.yeemenu-service-modal .yeemenu-service-tab').removeClass('active');
                $('.yeemenu-service-modal .yeemenu-service-tab[data-service="' + selectedService + '"]').addClass('active');
                // Trigger a custom event in case other things need to react
                $(document.body).trigger('yeemenu_service_changed', [selectedService]);
                // Show/hide branch select
                if (selectedService === 'takeaway' || selectedService === 'dine_in') {
                    $('.yeemenu-cart-service-branch').slideDown(200);
                } else {
                    $('.yeemenu-cart-service-branch').slideUp(200);
                }
                // Show/hide guest count selector
                if (selectedService === 'dine_in') {
                    $('.yeemenu-guest-count-wrapper').slideDown(200);
                } else {
                    $('.yeemenu-guest-count-wrapper').slideUp(200);
                }
                // Show delivery notice only for Delivery
                if (selectedService === 'delivery') {
                    $('.yeemenu-delivery-notice').slideDown(200);
                } else {
                    $('.yeemenu-delivery-notice').slideUp(200);
                }
                yeemenuSyncSession();
            } else {  // Inside modal behavior
                var $modal = $('#yeemenu-service-modal');
                $modal.find('.yeemenu-service-tab').removeClass('active');
                $(this).addClass('active');
                var $branchWrapper = $modal.find('.yeemenu-service-branch');
                var $deliveryNotice = $modal.find('.yeemenu-modal-delivery-notice');
                var $storeDetails = $modal.find('#yeemenu-modal-store-address');
                if (selectedService === 'takeaway' || selectedService === 'dine_in') {
                    $branchWrapper.slideDown(200);
                    $deliveryNotice.slideUp(200);
                    if ($modal.find('#yeemenu-branch-select').val()) {
                        $storeDetails.slideDown(200);
                    }
                } else {
                    $branchWrapper.slideUp(200);
                    $deliveryNotice.slideDown(200);
                    $storeDetails.slideUp(200);
                }
            }
        });
        // Update branch details display when branch selector changes in modal
        $(document).on('change', '#yeemenu-branch-select', function () {
            var $option = $(this).find('option:selected');
            if ($option.length && $option.val() !== '') {
                var name = $option.data('name') || '';
                var address = $option.data('address') || '';
                var phone = $option.data('phone') || '';
                var email = $option.data('email') || '';
                var $addrDiv = $('#yeemenu-modal-store-address');
                $addrDiv.find('.name-text').text(name);
                $addrDiv.find('.branch-card-address').html(address.replace(/\n/g, '<br>'));
                if (phone) {
                    $addrDiv.find('.phone-text').text(phone);
                    $addrDiv.find('.branch-card-phone').css('display', 'flex');
                } else {
                    $addrDiv.find('.branch-card-phone').hide();
                }
                if (email) {
                    $addrDiv.find('.email-text').text(email);
                    $addrDiv.find('.branch-card-email').css('display', 'flex');
                } else {
                    $addrDiv.find('.branch-card-email').hide();
                }
                $addrDiv.slideDown(200);
            } else {
                $('#yeemenu-modal-store-address').slideUp(200);
            }
        });
        // Whenever cart fragments update, make sure the right service tab is visually active if it exists
        $(document.body).on('wc_fragments_refreshed wc_fragments_loaded updated_wc_div', function () {
            var savedService = localStorage.getItem('yeemenu_service_type');
            if (!savedService) {
                var $firstTab = $('.yeemenu-cart-service-selector .yeemenu-service-tab').first();
                if ($firstTab.length) {
                    savedService = $firstTab.data('service') || '';
                    if (savedService) {
                        localStorage.setItem('yeemenu_service_type', savedService);
                        $(document.body).trigger('yeemenu_service_changed', [savedService]);
                    }
                }
            }
            if (savedService) {
                $('.yeemenu-cart-service-selector .yeemenu-service-tab').removeClass('active');
                $('.yeemenu-cart-service-selector .yeemenu-service-tab[data-service="' + savedService + '"]').addClass('active');
                if (savedService === 'takeaway' || savedService === 'dine_in') {
                    $('.yeemenu-cart-service-branch').show();
                    var savedBranch = localStorage.getItem('yeemenu_branch');
                    if (savedBranch) {
                        var $selects = $('.yeemenu-cart-branch-select');
                        if ($selects.length) {
                            $selects.val(savedBranch);
                            // Also restore address display and card details
                            var $option = $selects.find('option:selected').first();
                            var name = $option.data('name') || '';
                            var address = $option.data('address') || '';
                            var phone = $option.data('phone') || '';
                            var email = $option.data('email') || '';
                            var $addrDivs = $('.yeemenu-single-store-display');
                            if ($addrDivs.length && address) {
                                $addrDivs.find('.name-text').text(name);
                                $addrDivs.find('.branch-card-address').html(address.replace(/\n/g, '<br>'));
                                if (phone) {
                                    $addrDivs.find('.phone-text').text(phone);
                                    $addrDivs.find('.branch-card-phone').css('display', 'flex');
                                } else {
                                    $addrDivs.find('.branch-card-phone').hide();
                                }
                                if (email) {
                                    $addrDivs.find('.email-text').text(email);
                                    $addrDivs.find('.branch-card-email').css('display', 'flex');
                                } else {
                                    $addrDivs.find('.branch-card-email').hide();
                                }
                                $addrDivs.show();
                            }
                        }
                    } else {
                        $('.yeemenu-cart-service-branch').hide();
                    }
                }
                // Restore delivery notice visibility
                if (savedService === 'delivery') {
                    $('.yeemenu-delivery-notice').show();
                } else {
                    $('.yeemenu-delivery-notice').hide();
                }
                // Restore guest count visibility
                if (savedService === 'dine_in') {
                    $('.yeemenu-guest-count-wrapper').show();
                    var savedCount = localStorage.getItem('yeemenu_guest_count');
                    if (savedCount) {
                        $('.yeemenu-guest-count').val(savedCount);
                    }
                } else {
                    $('.yeemenu-guest-count-wrapper').hide();
                }
            }
        });
        // Handle branch selection in mini cart and checkout
        $(document).on('change', '.yeemenu-cart-branch-select', function () {
            var selectedBranch = $(this).val();
            // Sync all branch selects
            $('.yeemenu-cart-branch-select').val(selectedBranch);
            var $option = $(this).find('option:selected');
            var name = $option.data('name') || '';
            var address = $option.data('address') || '';
            var phone = $option.data('phone') || '';
            var email = $option.data('email') || '';
            if (selectedBranch) {
                localStorage.setItem('yeemenu_branch', selectedBranch);
                // Sync main modal to match
                $('#yeemenu-branch-select').val(selectedBranch);
                // Update Card Details
                var $addrDivs = $('.yeemenu-single-store-display');
                if ($addrDivs.length) {
                    if (address) {
                        $addrDivs.find('.name-text').text(name);
                        $addrDivs.find('.branch-card-address').html(address.replace(/\n/g, '<br>'));
                        if (phone) {
                            $addrDivs.find('.phone-text').text(phone);
                            $addrDivs.find('.branch-card-phone').css('display', 'flex');
                        } else {
                            $addrDivs.find('.branch-card-phone').hide();
                        }
                        if (email) {
                            $addrDivs.find('.email-text').text(email);
                            $addrDivs.find('.branch-card-email').css('display', 'flex');
                        } else {
                            $addrDivs.find('.branch-card-email').hide();
                        }
                        $addrDivs.slideDown(200);
                    } else {
                        $addrDivs.slideUp(200);
                    }
                }
                yeemenuSyncSession();
            } else {
                $('.yeemenu-single-store-display').slideUp(200);
                yeemenuSyncSession();
            }
        });
        // Guest count buttons
        $(document).on('click', '.yeemenu-guest-btn', function (e) {
            e.preventDefault();
            var $input = $(this).closest(".yeemenu-guest-controls").find('#yeemenu-checkout-guest-count');
            var val = parseInt($input.val()) || 1;
            var min = parseInt($input.attr('min')) || 1;
            var max = parseInt($input.attr('max')) || 20;
            if ($(this).hasClass('yeemenu-guest-plus')) {
                if (val < max) val++;
            } else if ($(this).hasClass('yeemenu-guest-minus')) {
                if (val > min) val--;
            }
            $input.val(val);
            localStorage.setItem('yeemenu_guest_count', val);
            yeemenuSyncSession();
        });
        // Handle pre-order time slot saving
        $(document).on('change', '.yeemenu-cart-slot-select', function () {
            var selectedSlot = $(this).val();
            // Sync all slot selects
            $('.yeemenu-cart-slot-select').val(selectedSlot);
            if (selectedSlot) {
                localStorage.setItem('yeemenu_preorder_slot', selectedSlot);
                yeemenuSyncSession();
            }
        });
        // Handle confirmation
        $('.yeemenu-service-confirm').on('click', function () {
            var selectedService = $('.yeemenu-service-tab.active').data('service');
            var selectedBranch = $('#yeemenu-branch-select').val();
            if (selectedService) {
                localStorage.setItem('yeemenu_service_type', selectedService);
                localStorage.setItem('yeemenu_modal_dismissed', '1');
                if (selectedService === 'takeaway' || selectedService === 'dine_in') {
                    localStorage.setItem('yeemenu_branch', selectedBranch);
                }
                $serviceModal.hide();
                $serviceOverlay.hide();
                $('body').css('overflow', '');
                yeemenuSyncSession();
            }
        });
        // Handle collapsable panels in mini-cart
        $(document).on('click', '.yeemenu-sidebar-cart .wc-block-components-panel__button', function () {
            var $button = $(this);
            var $panel = $button.closest('.wc-block-components-panel');
            var $content = $panel.find('.wc-block-components-panel__content');
            var isExpanded = $button.attr('aria-expanded') === 'true';
            if (isExpanded) {
                $button.attr('aria-expanded', 'false');
                $content.slideUp(200);
            } else {
                $button.attr('aria-expanded', 'true');
                $content.slideDown(200);
            }
        });
        // Tip input focus → add is-active to wrapper div
        $(document).on('click', '.wc-block-components-totals-coupon__input label', function () {
            $(this).closest('.wc-block-components-text-input').addClass('is-active');
            $(this).closest('.wc-block-components-text-input').find("input").focus();
            $('.wc-block-components-totals-coupon__button').prop('disabled', true).css('pointer-events', 'none');
        });
        $(document).on('focus', '.wc-block-components-totals-coupon__input input', function () {
            $(this).closest('.wc-block-components-text-input').addClass('is-active');
            if (!$(this).val()) {
                $('.wc-block-components-totals-coupon__button').prop('disabled', true).css('pointer-events', 'none');
            }
        });
        // Use 'input' event to enable button immediately when user types
        $(document).on('input', '.wc-block-components-totals-coupon__input input', function () {
            var $btn = $(this).closest('.wc-block-components-totals-coupon__form').find('.wc-block-components-totals-coupon__button');
            if ($(this).val() !== '') {
                $btn.prop('disabled', false).css('pointer-events', 'auto');
            } else {
                if (!$btn.hasClass('yeemenu-btn-remove-tip')) {
                    $btn.prop('disabled', true).css('pointer-events', 'none');
                }
            }
        });
        $(document).on('blur', '.wc-block-components-totals-coupon__input input', function () {
            if ($(this).val() === '') {
                $(this).closest('.wc-block-components-text-input').removeClass('is-active');
            }
        });
        // Tip Form Submission
        $(document).on('submit', '#yeemenu-tip-form', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $form.find('button[type="submit"]');
            // If it's a "REMOVE" button action
            if ($btn.hasClass('yeemenu-btn-remove-tip')) {
                $form.find('#yeemenu-tip-input').val('').attr('data-raw-value', ''); // Clear the input visually
                var tipAmount = 0; // Send 0 to server to remove
            } else {
                var tipInput = $form.find('#yeemenu-tip-input');
                var tipAmount = tipInput.attr('data-raw-value') && tipInput.attr('data-raw-value') !== '' ? tipInput.attr('data-raw-value') : tipInput.val();
                // fallback to value if they just typed it
                if (!tipAmount) tipAmount = tipInput.val();
            }
            $btn.addClass('wc-block-components-totals-coupon__button--loading');
            $btn.prop('disabled', true);
            $.ajax({
                url: yeemenu_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'yeemenu_add_tip',
                    nonce: yeemenu_ajax.nonce,
                    tip_amount: tipAmount
                },
                success: function (response) {
                    if (response.success) {
                        // Refresh cart fragments to update totals
                        $(document.body).trigger('wc_fragment_refresh');
                        $(document.body).trigger('update_checkout'); // if on checkout page
                        $btn.removeClass('wc-block-components-totals-coupon__button--loading');
                        // Manually update the UI state immediately so spinner stops and text changes
                        // The cart fragment refresh will also run in the background to update totals
                        if (tipAmount > 0) {
                            $btn.addClass('yeemenu-btn-remove-tip');
                            $btn.find('.wc-block-components-button__text').text((yeemenu_ajax.i18n && yeemenu_ajax.i18n.remove) ? yeemenu_ajax.i18n.remove : 'REMOVE');
                            $btn.prop('disabled', false);
                            var $inputWrapper = $form.find('.yeemenu-tip-input-wrapper');
                            var $displayWrapper = $form.find('.yeemenu-tip-display-wrapper');
                            $inputWrapper.hide();
                            // Format currency loosely for manual UI update
                            var currencySymbol = $form.find('#yeemenu-tip-input').attr('placeholder') || '';
                            $displayWrapper.find('.yeemenu-tip-applied-amount').text(currencySymbol + tipAmount);
                            $displayWrapper.css('display', 'flex');
                            // Set success notice
                            sessionStorage.setItem('yeemenu_tip_notice', (yeemenu_ajax.i18n && yeemenu_ajax.i18n.tip_added) ? yeemenu_ajax.i18n.tip_added : 'Tip added successfully!');
                        } else {
                            $btn.removeClass('yeemenu-btn-remove-tip');
                            $btn.find('.wc-block-components-button__text').text((yeemenu_ajax.i18n && yeemenu_ajax.i18n.add) ? yeemenu_ajax.i18n.add : 'ADD');
                            $btn.prop('disabled', true);
                            $form.find('.yeemenu-tip-input-wrapper').css('display', 'block');
                            $form.find('.yeemenu-tip-display-wrapper').hide();
                            $form.find('.wc-block-components-text-input').removeClass('is-active');
                            $form.find('#yeemenu-tip-input').prop('readonly', false).val('').attr('data-raw-value', '');
                            sessionStorage.setItem('yeemenu_tip_notice', (yeemenu_ajax.i18n && yeemenu_ajax.i18n.tip_removed) ? yeemenu_ajax.i18n.tip_removed : 'Tip removed successfully.');
                        }
                    } else {
                        $btn.removeClass('wc-block-components-totals-coupon__button--loading');
                        $btn.prop('disabled', false);
                    }
                },
                error: function () {
                    $btn.removeClass('wc-block-components-totals-coupon__button--loading');
                    $btn.prop('disabled', false);
                }
            });
        });
        // ─── Order Notes ────────────────────────────────────────
        $(document).on('input', '#yeemenu-note-input', function () {
            var $form = $(this).closest('#yeemenu-note-form');
            var $btn = $form.find('button[type="submit"]');
            if (!$btn.hasClass('yeemenu-btn-remove-note')) {
                if ($(this).val().trim().length > 0) {
                    $btn.prop('disabled', false).css('pointer-events', '');
                } else {
                    $btn.prop('disabled', true).css('pointer-events', 'none');
                }
            }
        });
        $(document).on('submit', '#yeemenu-note-form', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $form.find('button[type="submit"]');
            var isRemove = $btn.hasClass('yeemenu-btn-remove-note');
            var noteText = isRemove ? '' : $form.find('#yeemenu-note-input').val().trim();
            $btn.addClass('wc-block-components-totals-coupon__button--loading');
            $btn.prop('disabled', true);
            $.ajax({
                url: yeemenu_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'yeemenu_save_note',
                    nonce: yeemenu_ajax.nonce,
                    order_note: noteText
                },
                success: function (response) {
                    if (response.success) {
                        $(document.body).trigger('wc_fragment_refresh');
                        $btn.removeClass('wc-block-components-totals-coupon__button--loading');
                        if (noteText) {
                            $btn.addClass('yeemenu-btn-remove-note');
                            $btn.find('.wc-block-components-button__text').text('REMOVE');
                            $btn.prop('disabled', false);
                            sessionStorage.setItem('yeemenu_note_notice', 'Note saved successfully!');
                        } else {
                            $btn.removeClass('yeemenu-btn-remove-note');
                            $btn.find('.wc-block-components-button__text').text('SAVE');
                            $btn.prop('disabled', true).css('pointer-events', 'none');
                            $form.find('#yeemenu-note-input').val('');
                            sessionStorage.setItem('yeemenu_note_notice', 'Note removed.');
                        }
                        var $notice = $form.closest('.wc-block-components-totals-coupon__content').find('#yeemenu-note-notice');
                        var msg = sessionStorage.getItem('yeemenu_note_notice');
                        if (msg) {
                            $notice.text(msg).slideDown(200);
                            sessionStorage.removeItem('yeemenu_note_notice');
                            setTimeout(function () { $notice.slideUp(200); }, 3000);
                        }
                    } else {
                        $btn.removeClass('wc-block-components-totals-coupon__button--loading');
                        $btn.prop('disabled', false);
                    }
                },
                error: function () {
                    $btn.removeClass('wc-block-components-totals-coupon__button--loading');
                    $btn.prop('disabled', false);
                }
            });
        });
        // Checkout validation: Service Type + Time Slot must be selected
        $(document).on('click', '.yeemenu-btn-checkout', function (e) {
            var $sidebar = $(this).closest('.yeemenu-sidebar-cart, .widget_shopping_cart');
            var $panel = $sidebar.find('.wc-block-components-panel').filter(function () {
                return $(this).find('.wc-block-components-panel__button').text().trim().indexOf('Service Type') !== -1;
            });
            var $panelBtn = $panel.find('.wc-block-components-panel__button');
            var $content = $panel.find('.wc-block-components-panel__content');
            var serviceType = localStorage.getItem('yeemenu_service_type') || '';
            var $slotSelect = $sidebar.find('#yeemenu-cart-slot-select');
            var slotVal = $slotSelect.length ? $slotSelect.val() : 'none'; // 'none' means no slot picker present
            var errors = [];
            // Check Service Type
            if (!serviceType) {
                errors.push('service');
            }
            // Check Time Slot only if the slot picker exists
            if ($slotSelect.length && !$slotSelect.val()) {
                errors.push('slot');
            }
            // Check Branch Selection for Takeaway/Dine-in
            if (serviceType === 'takeaway' || serviceType === 'dine_in') {
                var $branchSelect = $sidebar.find('#yeemenu-cart-branch-select');
                if ($branchSelect.length && !$branchSelect.val()) {
                    errors.push('branch');
                }
            }
            if (errors.length === 0) {
                var checkoutUrl = $(this).attr('href');
                var $btn = $(this);
                e.preventDefault();
                e.stopPropagation();
                $btn.addClass('yeemenu-btn-checkout-loading');
                yeemenuSyncSession().always(function () {
                    window.location.href = checkoutUrl;
                });
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            // Open panel if collapsed
            if ($panelBtn.attr('aria-expanded') !== 'true') {
                $panelBtn.attr('aria-expanded', 'true');
                $content.slideDown(200);
            }
            // Scroll panel into view
            $panel[0] && $panel[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            // Remove old error messages
            $sidebar.find('.yeemenu-validation-msg').remove();
            // Build error UI
            if (errors.indexOf('service') !== -1) {
                var $serviceWrap = $sidebar.find('.yeemenu-service-tabs');
                $serviceWrap.addClass('yeemenu-shake');
                setTimeout(function () { $serviceWrap.removeClass('yeemenu-shake'); }, 600);
                var msgService = (yeemenu_ajax.i18n && yeemenu_ajax.i18n.select_service)
                    ? yeemenu_ajax.i18n.select_service
                    : 'Please select a service type.';
                $serviceWrap.after('<p class="yeemenu-validation-msg" style="color:#c0392b;font-size:12px;margin:6px 0 0;display:flex;align-items:center;gap:4px;"><span class="material-icons-outlined" style="font-size:14px;">error_outline</span>' + msgService + '</p>');
            }
            if (errors.indexOf('branch') !== -1) {
                var $branchWrap = $sidebar.find('.yeemenu-cart-service-branch');
                $branchWrap.addClass('yeemenu-shake');
                setTimeout(function () { $branchWrap.removeClass('yeemenu-shake'); }, 600);
                var msgBranch = (yeemenu_ajax.i18n && yeemenu_ajax.i18n.select_branch)
                    ? yeemenu_ajax.i18n.select_branch
                    : 'Please select a store location.';
                $sidebar.find('.yeemenu-cart-branch-select').after('<p class="yeemenu-validation-msg" style="color:#ef4444;font-size:12px;margin-top:5px;font-weight:500;">' + msgBranch + '</p>');
            }
            if (errors.indexOf('slot') !== -1) {
                $slotSelect.addClass('yeemenu-shake');
                setTimeout(function () { $slotSelect.removeClass('yeemenu-shake'); }, 600);
                var msgSlot = (yeemenu_ajax.i18n && yeemenu_ajax.i18n.select_slot)
                    ? yeemenu_ajax.i18n.select_slot
                    : 'Please select a preferred time slot.';
                $slotSelect.closest('.yeemenu-cart-slot-time').find('label')
                    .after('<p class="yeemenu-validation-msg" style="color:#c0392b;font-size:12px;margin:4px 0;display:flex;align-items:center;gap:4px;"><span class="material-icons-outlined" style="font-size:14px;">error_outline</span>' + msgSlot + '</p>');
                $slotSelect[0] && $slotSelect[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            // Auto-clear messages on interaction
            $sidebar.on('change', '#yeemenu-cart-slot-select, .yeemenu-service-tab', function () {
                $sidebar.find('.yeemenu-validation-msg').fadeOut(200, function () { $(this).remove(); });
            });
        });
        // Listen for fragment refresh to show tip notices
        $(document.body).on('wc_fragments_refreshed', function () {
            var notice = sessionStorage.getItem('yeemenu_tip_notice');
            if (notice) {
                var $noticeEl = $('#yeemenu-tip-notice');
                if ($noticeEl.length) {
                    $noticeEl.text(notice).fadeIn(300);
                    setTimeout(function () {
                        $noticeEl.fadeOut(300);
                    }, 4000); // Hide after 4 seconds
                }
                sessionStorage.removeItem('yeemenu_tip_notice');
            }
        });
        // Checkout Edit/Cancel Toggle
        $(document).on('click', '.yeemenu-checkout-edit-btn', function (e) {
            e.preventDefault();
            $('#yeemenu-checkout-summary-view').slideUp(200);
            $('#yeemenu-checkout-edit-view').slideDown(200);
        });
        $(document).on('click', '.yeemenu-checkout-cancel-btn', function (e) {
            e.preventDefault();
            $('#yeemenu-checkout-edit-view').slideUp(200);
            $('#yeemenu-checkout-summary-view').slideDown(200);
        });
        // Clear data on order-received page
        var isOrderReceived = $('body').hasClass('woocommerce-order-received')
            || (typeof yeemenu_ajax !== 'undefined' && yeemenu_ajax.clear_data)
            || window.location.href.indexOf('order-received') !== -1;
        if (isOrderReceived) {
            const keys = [
                'yeemenu_service_type',
                'yeemenu_branch',
                'yeemenu_preorder_slot',
                'yeemenu_guest_count',
                'yeemenu_order_note',
                'yeemenu_tip_amount',
                'yeemenu_modal_dismissed'
            ];
            keys.forEach(key => localStorage.removeItem(key));
        }
        // --- TABLE RESERVATION FORM LOGIC ---
        var $resForm = $('#yeemenu-reservation-form');
        if ($resForm.length) {
            var $resNotice = $('#yeemenu-reservation-notice');
            var $resSuccess = $('#yeemenu-reservation-success');
            var $resDateInput = $resForm.find('#yeemenu-res-date');
            var $resSlotSelect = $resForm.find('#yeemenu-res-slot');
            var $resSubmitBtn = $resForm.find('#yeemenu-res-submit');
            var $resWrapper = $resForm.closest('.yeemenu-reservation-wrapper');
            var availableDays = $resWrapper.data('available-days') || [];
            var dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            // Branch select → show details
            $resForm.on('change', '#yeemenu-res-branch', function () {
                var $sel = $(this).find(':selected');
                var $detail = $('#yeemenu-res-branch-detail');
                if (!$sel.val()) {
                    $detail.slideUp(200);
                    return;
                }
                var name = $sel.data('name') || '';
                var addr = $sel.data('address') || '';
                var phone = $sel.data('phone') || '';
                var email = $sel.data('email') || '';
                $detail.find('.branch-card-name .name-text').text(name);
                $detail.find('.branch-card-address').html(addr ? addr.replace(/\n/g, '<br>') : '');
                $detail.find('.branch-card-phone').css('display', phone ? 'flex' : 'none').find('.phone-text').text(phone);
                $detail.find('.branch-card-email').css('display', email ? 'flex' : 'none').find('.email-text').text(email);
                $detail.slideDown(200);
            });
            // Guest count controls
            $resForm.on('click', '.yeemenu-res-guest-btn', function () {
                var $controls = $(this).closest('.yeemenu-res-guest-controls');
                var maxGuests = parseInt($controls.data('guest-max')) || 10;
                var $input = $controls.find('#yeemenu-res-guests');
                var val = parseInt($input.val()) || 1;
                var action = $(this).data('action');
                if (action === 'plus' && val < maxGuests) {
                    $input.val(val + 1);
                } else if (action === 'minus' && val > 1) {
                    $input.val(val - 1);
                }
            });
            // Date change → fetch slots via AJAX
            $resDateInput.on('change', function () {
                var dateVal = $(this).val();
                if (!dateVal) return;
                var d = new Date(dateVal + 'T00:00:00');
                var dayName = dayNames[d.getDay()];
                if (availableDays.indexOf(dayName) === -1) {
                    var msgClosed = (yeemenu_ajax.i18n && yeemenu_ajax.i18n.closed_on_day) ? yeemenu_ajax.i18n.closed_on_day : 'Closed on this day';
                    $resSlotSelect.html('<option value="">' + msgClosed + '</option>').prop('disabled', true);
                    return;
                }
                var msgLoading = (yeemenu_ajax.i18n && yeemenu_ajax.i18n.loading) ? yeemenu_ajax.i18n.loading : 'Loading...';
                $resSlotSelect.html('<option value="">' + msgLoading + '</option>').prop('disabled', true);
                $.ajax({
                    url: yeemenu_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'yeemenu_get_slots_for_date',
                        nonce: yeemenu_ajax.nonce,
                        date: dateVal
                    },
                    success: function (res) {
                        if (res.success && res.data.slots) {
                            var msgSelect = (yeemenu_ajax.i18n && yeemenu_ajax.i18n.select_time) ? yeemenu_ajax.i18n.select_time : '-- Select a time --';
                            var opts = '<option value="">' + msgSelect + '</option>';
                            $.each(res.data.slots, function (val, label) {
                                opts += '<option value="' + val + '">' + label + '</option>';
                            });
                            $resSlotSelect.html(opts).prop('disabled', false);
                        } else {
                            var msgNoSlots = (yeemenu_ajax.i18n && yeemenu_ajax.i18n.no_slots) ? yeemenu_ajax.i18n.no_slots : 'No slots available';
                            $resSlotSelect.html('<option value="">' + msgNoSlots + '</option>').prop('disabled', true);
                        }
                    }
                });
            });
            // Form Submit
            $resForm.on('submit', function (e) {
                e.preventDefault();
                $resNotice.hide();
                var $btnText = $resSubmitBtn.find('.yeemenu-res-btn-text');
                var $spinner = $resSubmitBtn.find('.wc-block-components-spinner');
                $btnText.hide();
                $spinner.show();
                $resSubmitBtn.prop('disabled', true);
                $.ajax({
                    url: yeemenu_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'yeemenu_submit_reservation',
                        nonce: yeemenu_ajax.nonce,
                        first_name: $resForm.find('#yeemenu-res-first-name').val(),
                        last_name: $resForm.find('#yeemenu-res-last-name').val(),
                        phone: $resForm.find('#yeemenu-res-phone').val(),
                        email: $resForm.find('#yeemenu-res-email').val(),
                        branch: $resForm.find('[name="branch"]').val(),
                        slot: $resSlotSelect.val(),
                        guests: $resForm.find('#yeemenu-res-guests').val(),
                        notes: $resForm.find('#yeemenu-res-notes').val()
                    },
                    success: function (res) {
                        $btnText.show();
                        $spinner.hide();
                        $resSubmitBtn.prop('disabled', false);
                        if (res.success) {
                            $resForm.hide();
                            $resSuccess.find('.yeemenu-success-message').text(res.data.message);
                            $resSuccess.fadeIn(300);
                        } else {
                            showResNotice(res.data.message, 'error');
                        }
                    },
                    error: function () {
                        $btnText.show();
                        $spinner.hide();
                        $resSubmitBtn.prop('disabled', false);
                        var msgError = (yeemenu_ajax.i18n && yeemenu_ajax.i18n.server_error) ? yeemenu_ajax.i18n.server_error : 'Server error. Please try again.';
                        showResNotice(msgError, 'error');
                    }
                });
            });
            // Make Another Reservation
            $(document).on('click', '.yeemenu-reservation-new-btn', function () {
                $resSuccess.hide();
                $resForm[0].reset();
                var msgSelectFirst = (yeemenu_ajax.i18n && yeemenu_ajax.i18n.select_date_first) ? yeemenu_ajax.i18n.select_date_first : 'Select date first';
                $resSlotSelect.html('<option value="">' + msgSelectFirst + '</option>').prop('disabled', true);
                $resForm.fadeIn(300);
            });
            function showResNotice(msg, type) {
                $resNotice.text(msg)
                    .removeClass('notice-success notice-error')
                    .addClass('notice-' + type)
                    .slideDown(200);
            }
        }
    });
})(jQuery);
