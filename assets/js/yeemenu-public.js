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
        // The "choose a service type" popup is still to be shown: it asks, nothing is preselected behind it.
        // (Before 1.2.0 the first service type was stored right here, so the popup never opened.)
        function yeemenuServiceModalPending() {
            return $('#yeemenu-service-modal').length > 0
                && !localStorage.getItem('yeemenu_modal_dismissed')
                && !localStorage.getItem('yeemenu_service_type');
        }
        // Auto-select first service type if none is stored
        function yeemenuAutoSelectService() {
            var stored = localStorage.getItem('yeemenu_service_type');
            if (stored || yeemenuServiceModalPending()) {
                return stored || '';
            }
            var $firstTab = $('.yeemenu-cart-service-selector .yeemenu-service-tab').first();
            if ($firstTab.length === 0) {
                $firstTab = $('.yeemenu-service-tab').first(); // fallback to any service tab
            }
            if ($firstTab.length) {
                stored = $firstTab.data('service') || '';
                if (stored) {
                    localStorage.setItem('yeemenu_service_type', stored);
                    $(document.body).trigger('yeemenu_service_changed', [stored]);
                }
            }
            return stored || '';
        }
        // Tell WooCommerce (cart fragments, the Mini-Cart block) that the cart changed.
        function yeemenuCartChanged(fragments, cartHash) {
            if (fragments) {
                $(document.body).trigger('added_to_cart', [fragments, cartHash || '', null]);
            }
            try {
                if (window.wp && wp.data && wp.data.select && wp.data.dispatch && wp.data.select('wc/store/cart')) {
                    wp.data.dispatch('wc/store/cart').invalidateResolutionForStore();
                }
            } catch (err) { /* the block cart store is not on this page */ }
        }
        var storedServiceType = yeemenuAutoSelectService();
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
                yeemenuCartChanged(null);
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
            var limit = $grid.data('limit') || -1;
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
                    base_category: $grid.data('category') || '',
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
            var limit = $grid.data('limit') || -1;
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
                        // An empty search shows the active tab again.
                        category: searchQuery.trim().length > 0 ? '' : ($('.yeemenu-category-active').closest('.yeemenu-category-item').data('category-slug') || ''),
                        base_category: $grid.data('category') || '',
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
                        $body.empty().append($('<p></p>').text((response.data && response.data.message) || yeemenu_ajax.i18n.error_loading));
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
            $input.val((parseInt($input.val(), 10) || 0) + 1).trigger('change');
        });
        $(document).on('click', '.yeemenu-qty-btn.minus', function (e) {
            e.preventDefault();
            var $input = $(this).siblings('.yeemenu-qty-input');
            var val = parseInt($input.val()) - 1;
            if (val >= 1) {
                $input.val(val).trigger('change');
            }
        });
        // The button shows the price of the chosen quantity
        $(document).on('change input', '.yeemenu-custom-addons .yeemenu-qty-input', function () {
            updateAddonsPrice($(this).closest('.yeemenu-custom-addons'));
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
        // Custom Variation Radio Selection (flat variation list)
        $(document).on('change', '.yeemenu-variation-selectors input[name="yeemenu_variation_select"]', function () {
            var $radio = $(this);
            var $container = $radio.closest('.yeemenu-custom-addons');
            // UI styling
            $radio.closest('.yeemenu-variation-list').find('.yeemenu-addon-option-item').removeClass('active');
            $radio.closest('.yeemenu-addon-option-item').addClass('active');
            // Set variation ID and base price directly from the selected radio
            var variationId = $radio.val();
            var variationPrice = parseFloat($radio.data('price')) || 0;
            $container.find('input[name="yeemenu_variation_id"]').val(variationId);
            $container.data('base-price', variationPrice);
            updateAddonsPrice($container);
        });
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
            var quantity = parseInt($container.find('.yeemenu-qty-input').val(), 10);
            if (!quantity || quantity < 1) {
                quantity = 1;
            }
            var totalPrice = (basePrice + addonsPrice) * quantity;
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
            // Decimals and separators of WooCommerce > Settings > General > Currency options.
            var decimals = parseInt(yeemenu_ajax.currency_decimals, 10);
            if (isNaN(decimals) || decimals < 0) decimals = 2;
            var decimalSep = (typeof yeemenu_ajax.currency_decimal_sep === 'string') ? yeemenu_ajax.currency_decimal_sep : '.';
            var thousandSep = (typeof yeemenu_ajax.currency_thousand_sep === 'string') ? yeemenu_ajax.currency_thousand_sep : ',';
            var parts = (parseFloat(amount) || 0).toFixed(decimals).split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousandSep);
            var formatted = parts.length > 1 ? parts[0] + decimalSep + parts[1] : parts[0];
            // Text, not HTML: the result is put into the page with .html().
            symbol = $('<span></span>').text(symbol).html();
            formatted = $('<span></span>').text(formatted).html();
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
                // Auto-select variation if only one available
                var $variationRadios = $addonsContainer.find('input[name="yeemenu_variation_select"]:not(:disabled)');
                if ($variationRadios.length === 1) {
                    $variationRadios.prop('checked', true).trigger('change');
                }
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
                $group.find('.yeemenu-addon-option-item > .yeemenu-addon-label > input:checked').each(function () {
                    var $optionInput = $(this);
                    var $wrapper = $optionInput.closest('.yeemenu-addon-option-frontend-wrapper');
                    var $sizeInput = $wrapper.find('.yeemenu-addon-sizes-frontend input[type="radio"]:checked');
                    // Only the ids are sent: the server reads names and prices from the product.
                    var item = {
                        id: $optionInput.val()
                    };
                    if ($sizeInput.length > 0) {
                        item.size = {
                            id: $sizeInput.val()
                        };
                    }
                    addonData.push(item);
                });
            });
            $addonsContainer.find('input[name="yeemenu_addons_json"]').val(JSON.stringify(addonData));
        });
        // The cart button stands in the header, or next to the categories in the Full Width layout.
        $(document).on("click", '.yeemenu-header .wc-block-mini-cart, .yeemenu-cart-wrapper .wc-block-mini-cart', function (e) {
            $('body').addClass('yeemenu-cart-open');
        })
        // Closing the cart drawer: a click beside it, its close button, or the Escape key.
        $(document).on("click", '.wc-block-components-drawer__screen-overlay', function (e) {
            if ($(e.target).closest('.wc-block-components-drawer').length === 0 || $(e.target).closest('.wc-block-components-drawer__close').length > 0) {
                $('body').removeClass('yeemenu-cart-open');
            }
        })
        $(document).on("keydown", function (e) {
            if (e.key === 'Escape') {
                $('body').removeClass('yeemenu-cart-open');
            }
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
                $group.find('.yeemenu-addon-option-item > .yeemenu-addon-label > input:checked').each(function () {
                    var $optionInput = $(this);
                    var $wrapper = $optionInput.closest('.yeemenu-addon-option-frontend-wrapper');
                    var $sizeInput = $wrapper.find('.yeemenu-addon-sizes-frontend input[type="radio"]:checked');
                    // Only the ids are sent: the server reads names and prices from the product.
                    var item = {
                        id: $optionInput.val()
                    };
                    if ($sizeInput.length > 0) {
                        item.size = {
                            id: $sizeInput.val()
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
            // Inject selected attributes for WooCommerce validation
            var $selectedVariation = $container.find('input[name="yeemenu_variation_select"]:checked');
            if ($selectedVariation.length) {
                var attrs = $selectedVariation.data('attributes');
                if (attrs && typeof attrs === 'object') {
                    for (var attrName in attrs) {
                        if (attrs[attrName]) {
                            ajaxData[attrName] = attrs[attrName];
                        }
                    }
                }
            }
            $.ajax({
                url: yeemenu_ajax.ajax_url,
                type: 'POST',
                data: ajaxData,
                success: function (response) {
                    if (response.success) {
                        $btn.removeClass('yeemenu-btn-loading');
                        $btn.find('.material-icons-outlined').text('done').css('animation', 'none');
                        if (response.data.fragments) {
                            $.each(response.data.fragments, function (key, value) {
                                $(key).replaceWith(value);
                            });
                        }
                        // The standard WooCommerce event (cart fragments, Mini-Cart block), then our own UI refresh.
                        yeemenuCartChanged(response.data.fragments || {}, response.data.cart_hash);
                        $(document.body).trigger('wc_fragments_refreshed');
                        setTimeout(function () {
                            $('#yeemenu-quickview-modal, .yeemenu-quickview-overlay').hide();
                            $('body').css('overflow', '');
                        }, 1000);
                    } else {
                        alert((response.data && response.data.message) || yeemenu_ajax.i18n.error_add_cart);
                        $btn.prop('disabled', false).removeClass('yeemenu-btn-loading');
                        $btn.find('.material-icons-outlined').text('add_shopping_cart').css('animation', 'none');
                    }
                },
                error: function () {
                    alert(yeemenu_ajax.i18n.server_error || yeemenu_ajax.i18n.error_server);
                    $btn.prop('disabled', false).removeClass('yeemenu-btn-loading');
                    $btn.find('.material-icons-outlined').text('add_shopping_cart').css('animation', 'none');
                }
            });
        });
        // Service Type Modal Logic
        storedServiceType = localStorage.getItem('yeemenu_service_type');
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
            // Closed without choosing: fall back to the first service type, as the cart shows it.
            if (yeemenuAutoSelectService()) {
                yeemenuRestoreServiceUI();
                yeemenuSyncSession();
            }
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
        // WooCommerce first shows the copy of the cart it keeps in the browser. The cart of the menu page has parts
        // that depend on the hour (open or closed, the time slots still free), so ask for a fresh copy once per page load.
        var yeemenuFreshCart = function () {
            if ($('.yeemenu-sidebar-cart').length && $('.yeemenu-sidebar-cart .wc-block-components-order-summary-item, .yeemenu-sidebar-cart .woocommerce-mini-cart-item').length) {
                $(document.body).trigger('wc_fragment_refresh');
            }
        };
        if (document.readyState === 'complete') {
            // This code can run after the page has finished loading (a late or deferred script).
            setTimeout(yeemenuFreshCart, 50);
        } else {
            $(window).on('load', yeemenuFreshCart);
        }
        // Whenever cart fragments update, make sure the right service tab is visually active if it exists
        $(document.body).on('wc_fragments_refreshed wc_fragments_loaded updated_wc_div', function () {
            yeemenuRestoreServiceUI();
        });
        function yeemenuRestoreServiceUI() {
            var savedService = yeemenuAutoSelectService();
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
                        $('.yeemenu-guest-count-input').val(savedCount);
                    }
                } else {
                    $('.yeemenu-guest-count-wrapper').hide();
                }
            }
        }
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
            // The field of the cart sidebar and the one of the checkout page (they have different ids).
            var $input = $(this).closest(".yeemenu-guest-controls").find('.yeemenu-guest-count-input');
            var val = parseInt($input.val(), 10) || 1;
            var min = parseInt($input.attr('min')) || 1;
            var max = parseInt($input.attr('max')) || 20;
            if ($(this).hasClass('yeemenu-guest-plus')) {
                if (val < max) val++;
            } else if ($(this).hasClass('yeemenu-guest-minus')) {
                if (val > min) val--;
            }
            $('.yeemenu-guest-count-input').val(val);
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
        $('.yeemenu-service-confirm').on('click', function (e) {
            e.preventDefault();
            // The tab chosen in the popup (not the one of the cart sidebar, which comes first in the page).
            var selectedService = $serviceModal.find('.yeemenu-service-tab.active').data('service');
            var $branchSelect = $serviceModal.find('#yeemenu-branch-select');
            var selectedBranch = $branchSelect.val() || '';
            if (selectedService) {
                if ((selectedService === 'takeaway' || selectedService === 'dine_in') && $branchSelect.length && !selectedBranch) {
                    // A store must be chosen for Takeaway and Dine-In.
                    $branchSelect.addClass('yeemenu-shake').trigger('focus');
                    setTimeout(function () { $branchSelect.removeClass('yeemenu-shake'); }, 600);
                    return;
                }
                localStorage.setItem('yeemenu_service_type', selectedService);
                localStorage.setItem('yeemenu_modal_dismissed', '1');
                if (selectedService === 'takeaway' || selectedService === 'dine_in') {
                    localStorage.setItem('yeemenu_branch', selectedBranch);
                }
                $serviceModal.hide();
                $serviceOverlay.hide();
                $('body').css('overflow', '');
                // Show the choice in the cart sidebar too.
                yeemenuRestoreServiceUI();
                $(document.body).trigger('yeemenu_service_changed', [selectedService]);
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
                            $btn.find('.wc-block-components-button__text').text((yeemenu_ajax.i18n && yeemenu_ajax.i18n.remove) ? yeemenu_ajax.i18n.remove : 'REMOVE');
                            $btn.prop('disabled', false);
                            sessionStorage.setItem('yeemenu_note_notice', (yeemenu_ajax.i18n && yeemenu_ajax.i18n.note_saved) ? yeemenu_ajax.i18n.note_saved : 'Note saved successfully!');
                        } else {
                            $btn.removeClass('yeemenu-btn-remove-note');
                            $btn.find('.wc-block-components-button__text').text((yeemenu_ajax.i18n && yeemenu_ajax.i18n.save) ? yeemenu_ajax.i18n.save : 'SAVE');
                            $btn.prop('disabled', true).css('pointer-events', 'none');
                            $form.find('#yeemenu-note-input').val('');
                            sessionStorage.setItem('yeemenu_note_notice', (yeemenu_ajax.i18n && yeemenu_ajax.i18n.note_removed) ? yeemenu_ajax.i18n.note_removed : 'Note removed.');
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
            // Found by its class: the title is translated, so it cannot be found by the English text.
            var $panel = $sidebar.find('.yeemenu-service-panel');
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
                            var count = 0;
                            $resSlotSelect.html(opts);
                            $.each(res.data.slots, function (val, label) {
                                $resSlotSelect.append($('<option></option>').attr('value', val).text(label));
                                count++;
                            });
                            $resSlotSelect.prop('disabled', count === 0);
                            if (count > 0) {
                                return;
                            }
                        }
                        // No slot left on that day, or the date cannot be booked (the server says why).
                        var msgNoSlots = (res.data && res.data.message) ? res.data.message
                            : ((yeemenu_ajax.i18n && yeemenu_ajax.i18n.no_slots) ? yeemenu_ajax.i18n.no_slots : 'No slots available');
                        $resSlotSelect.empty().append($('<option value=""></option>').text(msgNoSlots)).prop('disabled', true);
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
                            if (res.data.title) {
                                $resSuccess.find('.yeemenu-success-title').text(res.data.title);
                            }
                            $resSuccess.find('.yeemenu-success-message').text(res.data.message);
                            $resSuccess.fadeIn(300);
                        } else {
                            showResNotice((res.data && res.data.message) || yeemenu_ajax.i18n.server_error, 'error');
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
