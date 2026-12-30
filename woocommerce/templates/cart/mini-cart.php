<?php

/**
 * Mini-cart
 *
 * Contains the markup for the mini-cart, used by the cart widget.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/mini-cart.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.0.0
 */
defined('ABSPATH') || exit;
//phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
do_action('woocommerce_before_mini_cart'); ?>
<?php if (WC()->cart && ! WC()->cart->is_empty()) : ?>
	<div class="yeemenu-container">
		<div class="wc-block-components-order-summary">
			<div class="wc-block-components-order-summary__content <?php echo esc_attr($args['list_class']); ?>">
				<?php
				do_action('woocommerce_before_mini_cart_contents');
				foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
					$_product   = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
					$product_id = apply_filters('woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key);
					if ($_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters('woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key)) {
						/**
						 * This filter is documented in woocommerce/templates/cart/cart.php.
						 *
						 * @since 2.1.0
						 */
						$product_name      = $_product->get_title();
						$thumbnail         = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key);
						$product_price     = apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cart_item, $cart_item_key);
						$product_permalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
				?>
						<div class="wc-block-components-order-summary-item">
							<?php
							echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								'woocommerce_cart_item_remove_link',
								sprintf(
									'<a role="button" href="%s" class="remove remove_from_cart_button" aria-label="%s" data-product_id="%s" data-cart_item_key="%s" data-product_sku="%s" data-success_message="%s">&times;</a>',
									esc_url(wc_get_cart_remove_url($cart_item_key)),
									/* translators: %s is the product name */
									esc_attr(sprintf(__('Remove %s from cart', 'woocommerce'), wp_strip_all_tags($product_name))), //phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
									esc_attr($product_id),
									esc_attr($cart_item_key),
									esc_attr($_product->get_sku()),
									/* translators: %s is the product name */
									esc_attr(sprintf(__('&ldquo;%s&rdquo; has been removed from your cart', 'woocommerce'), wp_strip_all_tags($product_name))) //phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
								),
								$cart_item_key
							);
							?>
							<div class="wc-block-components-order-summary-item__image">
								<div class="wc-block-components-order-summary-item__quantity"><span aria-hidden="true"><?php echo esc_html($cart_item['quantity']) ?></span><span class="screen-reader-text"></span></div>
								<a href="<?php echo esc_url($product_permalink); ?>"><?php echo $thumbnail; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
																						?></a>
							</div>
							<div class="wc-block-components-order-summary-item__description">
								<h3 class="wc-block-components-product-name"><?php echo esc_html($product_name); ?></h3>
								<span class="wc-block-components-order-summary-item__individual-prices price wc-block-components-product-price">
									<span class="wc-block-formatted-money-amount wc-block-components-formatted-money-amount wc-block-components-product-price__value wc-block-components-order-summary-item__individual-price">
										<?php echo $product_price; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
										?>
									</span>
								</span>
								<div class="wc-block-components-product-metadata">
									<div class="wc-block-components-product-details">
										<div class="wc-block-components-product-metadata__description">
											<p><?php echo esc_html(wp_trim_words($_product->get_short_description(), 5)); ?></p>
										</div>
										<?php echo wc_get_formatted_cart_item_data($cart_item); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
										?>
										<?php
										if ($_product->is_type('variable') || $_product->is_type('variation')) {
											$attributes = $_product->get_attributes();
											foreach ($attributes as $attribute_name => $attribute_value) {
												$label = wc_attribute_label($attribute_name, $_product);
												if (taxonomy_exists($attribute_name)) {
													$term = get_term_by('slug', $attribute_value, $attribute_name);
													$value = $term ? $term->name : $attribute_value;
												} else {
													$value = $attribute_value;
												}
										?>
												<div class="wc-block-components-product-details__size">
													<span class="wc-block-components-product-details__name"><?php echo esc_html($label); ?>:</span>
													<span class="wc-block-components-product-details__value"><?php echo esc_html($value); ?></span>
												</div>
										<?php
											}
										}
										?>
									</div>
								</div>
							</div>
							<div class="wc-block-components-order-summary-item__total-price" aria-hidden="true">
								<span class="price wc-block-components-product-price">
									<span class="wc-block-formatted-money-amount wc-block-components-formatted-money-amount wc-block-components-product-price__value">
										<?php echo apply_filters('woocommerce_widget_cart_item_quantity', '<span class="quantity">' . WC()->cart->get_product_subtotal($_product, $cart_item['quantity']) . '</span>', $cart_item, $cart_item_key); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
										?>
									</span>
								</span>
							</div>
						</div>
				<?php
					}
				}
				do_action('woocommerce_mini_cart_contents');
				?>
				<?php if (Yeemenu_Init::is_enabled('yeemenu_enable_tip')) : ?>
					<div class="wp-block-woocommerce-checkout-order-summary-coupon-form-block wc-block-components-totals-wrapper yeemnu-block ">
						<div role="heading" aria-level="2" class="wc-block-components-totals-coupon wc-block-components-panel">
							<div aria-expanded="false" class="wc-block-components-panel__button" tabindex="0" role="button">
								<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="24" height="24" aria-hidden="true" class="wc-block-components-panel__button-icon" focusable="false">
									<path d="M6.5 12.4L12 8l5.5 4.4-.9 1.2L12 10l-4.5 3.6-1-1.2z"></path>
								</svg>
								<?php esc_html_e('Add Tip', 'yeemenu'); ?>
							</div>
							<div class="wc-block-components-panel__content yeemenu-block-panel-content">
								<div class="">
									<div class="" aria-hidden="false">
										<div class="wc-block-components-totals-coupon__content">
											<?php $current_tip = (WC()->session && WC()->session->get('yeemenu_tip_amount')) ? floatval(WC()->session->get('yeemenu_tip_amount')) : ''; ?>
											<form class="wc-block-components-totals-coupon__form" id="yeemenu-tip-form">
												<?php
												$display_value = $current_tip ? html_entity_decode(wp_strip_all_tags(wc_price($current_tip))) : '';
												$raw_value = $current_tip ? $current_tip : '';
												?>
												<div class="yeemenu-tip-input-wrapper" style="<?php echo esc_attr($current_tip ? 'display: none;' : ''); ?>">
													<div class="wc-block-components-text-input wc-block-components-totals-coupon__input">
														<input type="number" id="yeemenu-tip-input" min="0" step="1" autocapitalize="off" autocomplete="off" aria-label="<?php esc_attr_e('Enter tip amount', 'yeemenu'); ?>" placeholder="<?php echo esc_attr(get_woocommerce_currency_symbol()); ?>" value="<?php echo $current_tip ? esc_attr($raw_value) : ''; ?>" data-raw-value="<?php echo esc_attr($raw_value); ?>">
														<label for="yeemenu-tip-input">
															<?php esc_attr_e('Enter tip amount', 'yeemenu'); ?>
														</label>
													</div>
												</div>
												<div class="yeemenu-tip-display-wrapper" style="<?php echo $current_tip ? '' : 'display: none;'; ?>">
													<span class="yeemenu-tip-applied-text">
														<?php esc_html_e('Tip applied:', 'yeemenu'); ?> <span class="yeemenu-tip-applied-amount"><?php echo esc_html($display_value); ?></span>
													</span>
												</div>
												<button type="submit" class="wc-block-components-button wp-element-button wc-block-components-totals-coupon__button contained <?php echo $current_tip ? 'yeemenu-btn-remove-tip' : ''; ?>" <?php echo (empty($current_tip)) ? 'disabled' : ''; ?>>
													<div class="wc-block-components-button__text">
														<?php
														if ($current_tip) {
															esc_html_e('REMOVE', 'yeemenu');
														} else {
															esc_html_e('ADD', 'yeemenu');
														}
														?>
													</div>
													<span class="wc-block-components-spinner"></span>
												</button>
											</form>
											<!-- Notice area for tip actions -->
											<div id="yeemenu-tip-notice" class="yeemenu-tip-notice" style="display:none;"></div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				<?php endif; ?>
				<div class="wp-block-woocommerce-checkout-order-summary-coupon-form-block wc-block-components-totals-wrapper yeemnu-block ">
					<div role="heading" aria-level="2" class="wc-block-components-totals-coupon wc-block-components-panel yeemenu-service-panel">
						<div aria-expanded="true" class="wc-block-components-panel__button" tabindex="0" role="button">
							<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="24" height="24" aria-hidden="true" class="wc-block-components-panel__button-icon" focusable="false">
								<path d="M6.5 12.4L12 8l5.5 4.4-.9 1.2L12 10l-4.5 3.6-1-1.2z"></path>
							</svg>
							<?php esc_html_e('Service Type', 'yeemenu'); ?>
						</div>
						<div class="wc-block-components-panel__content wc-block-components-totals-shipping">
							<div class="">
								<div class="yeemenu-cart-service-selector" aria-hidden="false">
									<div class="wc-block-components-totals-coupon__content ">
										<div class="yeemenu-service-tabs yeemenu-service-tabs-container">
											<?php
											$first_active_set = false;
											$stored_service = (WC()->session) ? WC()->session->get('yeemenu_service_type') : '';
											$stored_branch  = (WC()->session) ? WC()->session->get('yeemenu_branch') : '';
											$stored_slot    = (WC()->session) ? WC()->session->get('yeemenu_preorder_slot') : '';
											$stored_guests  = (WC()->session) ? (WC()->session->get('yeemenu_guest_count') ?: '1') : '1';
											?>
											<?php if (Yeemenu_Init::is_enabled('yeemenu_enable_delivery')) : ?>
												<?php $is_active = ($stored_service === 'delivery' || (empty($stored_service) && !$first_active_set)) ? 'active' : ''; ?>
												<button class="yeemenu-service-tab yeemenu-service-tab-btn <?php echo esc_attr($is_active); ?>" data-service="delivery">
													<span class="material-icons-outlined yeemenu-service-tab-icon">two_wheeler</span>
													<span><?php esc_html_e('Delivery', 'yeemenu'); ?></span>
												</button>
												<?php if ($is_active) $first_active_set = true; ?>
											<?php endif; ?>
											<?php if (Yeemenu_Init::is_enabled('yeemenu_enable_takeaway')) : ?>
												<?php $is_active = ($stored_service === 'takeaway' || (empty($stored_service) && !$first_active_set)) ? 'active' : ''; ?>
												<button class="yeemenu-service-tab yeemenu-service-tab-btn <?php echo esc_attr($is_active); ?>" data-service="takeaway">
													<span class="material-icons-outlined yeemenu-service-tab-icon">shopping_bag</span>
													<span><?php esc_html_e('Takeaway', 'yeemenu'); ?></span>
												</button>
												<?php if ($is_active) $first_active_set = true; ?>
											<?php endif; ?>
											<?php if (Yeemenu_Init::is_enabled('yeemenu_enable_dinein')) : ?>
												<?php $is_active = ($stored_service === 'dine_in' || (empty($stored_service) && !$first_active_set)) ? 'active' : ''; ?>
												<button class="yeemenu-service-tab yeemenu-service-tab-btn <?php echo esc_attr($is_active); ?>" data-service="dine_in">
													<span class="material-icons-outlined yeemenu-service-tab-icon">restaurant</span>
													<span><?php esc_html_e('Dine-In', 'yeemenu'); ?></span>
												</button>
												<?php if ($is_active) $first_active_set = true; ?>
											<?php endif; ?>
										</div>
										<!-- Delivery notice: shown only when Delivery tab is active -->
										<div class="yeemenu-delivery-notice yeemenu-delivery-notice-box" style="<?php echo ($stored_service === 'delivery' || (empty($stored_service) && Yeemenu_Init::is_enabled('yeemenu_enable_delivery'))) ? 'display: block;' : 'display: none;'; ?>">
											<div class="yeemenu-delivery-notice-inner">
												<span class="material-icons-outlined yeemenu-delivery-notice-icon">local_shipping</span>
												<span><?php esc_html_e('Delivery address and shipping cost will be calculated at checkout.', 'yeemenu'); ?></span>
											</div>
										</div>
										<div class="yeemenu-cart-service-branch" style="<?php echo ($stored_service === 'takeaway' || $stored_service === 'dine_in') ? 'display: block;' : 'display: none;'; ?>">
											<label for="yeemenu-cart-branch-select" class="yeemenu-cart-branch-label"><?php esc_html_e('Store Location', 'yeemenu'); ?></label>
											<?php
											$branches = get_option('yeemenu_store_branches', array());
											$enabled_branches = array();
											if (is_array($branches) && !empty($branches)) {
												foreach ($branches as $index => $branch) {
													$is_enabled = isset($branch['enabled']) ? wc_string_to_bool($branch['enabled']) : false;
													if ($is_enabled && !empty($branch['name'])) {
														$branch_val = 'branch_' . esc_attr($index);
														$enabled_branches[$branch_val] = array(
															'name'    => esc_html($branch['name']),
															'address' => isset($branch['address']) ? esc_html($branch['address']) : '',
															'phone'   => isset($branch['phone']) ? esc_html($branch['phone']) : '',
															'email'   => isset($branch['email']) ? esc_html($branch['email']) : ''
														);
													}
												}
											}
											// Fallback
											if (empty($enabled_branches)) {
												$store_city = get_option('woocommerce_store_city', '');
												$store_address = get_option('woocommerce_store_address', '');
												$fallback_addr = trim($store_address . (!empty($store_city) ? ', ' . $store_city : ''));
												$enabled_branches['main_branch'] = array(
													'name'    => esc_html__('Main Branch', 'yeemenu'),
													'address' => $fallback_addr,
													'phone'   => '',
													'email'   => ''
												);
											}
											$branch_count = count($enabled_branches);
											if ($branch_count === 1) :
												// Just 1 store: Show HTML text only
												$single_key = array_key_first($enabled_branches);
												$single_store = $enabled_branches[$single_key];
											?>
												<!-- Hidden input to hold the value so checkout validation still passes -->
												<input type="hidden" id="yeemenu-cart-branch-select" class="yeemenu-cart-branch-select" value="<?php echo esc_attr($single_key); ?>">
												<div class="yeemenu-single-store-display">
													<div class="yeemenu-store-name">
														<span class="material-icons-outlined yeemenu-store-name-icon">storefront</span>
														<?php echo esc_html($single_store['name']); ?>
													</div>
													<?php if (!empty($single_store['address'])) : ?>
														<div class="yeemenu-store-address">
															<?php echo wp_kses_post(nl2br($single_store['address'])); ?>
														</div>
													<?php endif; ?>
													<?php if (!empty($single_store['phone'])) : ?>
														<div class="yeemenu-store-phone">
															<span class="material-icons-outlined yeemenu-slot-info-icon">phone</span>
															<?php echo esc_html($single_store['phone']); ?>
														</div>
													<?php endif; ?>
													<?php if (!empty($single_store['email'])) : ?>
														<div class="yeemenu-store-email">
															<span class="material-icons-outlined yeemenu-slot-info-icon">email</span>
															<?php echo esc_html($single_store['email']); ?>
														</div>
													<?php endif; ?>
												</div>
											<?php else : ?>
												<!-- Multiple stores: Show Select dropdown + Address Display Area -->
												<select id="yeemenu-cart-branch-select" class="yeemenu-cart-branch-select yeemenu-cart-branch-select-box">
													<option value=""><?php esc_html_e('-- Choose a store --', 'yeemenu'); ?></option>
													<?php
													$selected_data = null;
													foreach ($enabled_branches as $val => $data) :
														$is_selected = ($stored_branch === $val);
														if ($is_selected) $selected_data = $data;
													?>
														<option value="<?php echo esc_attr($val); ?>"
															data-name="<?php echo esc_attr($data['name']); ?>"
															data-address="<?php echo esc_attr($data['address']); ?>"
															data-phone="<?php echo esc_attr($data['phone']); ?>"
															data-email="<?php echo esc_attr($data['email']); ?>"
															<?php selected($is_selected); ?>>
															<?php echo esc_html($data['name']); ?>
														</option>
													<?php endforeach; ?>
												</select>
												<!-- Container to show address when selected (Matches .yeemenu-single-store-display style) -->
												<div id="yeemenu-selected-store-address" class="yeemenu-single-store-display yeemenu-selected-store-address-box" style="<?php echo !empty($selected_data) ? 'display: block;' : 'display: none;'; ?>">
													<div class="branch-card-name yeemenu-store-name">
														<span class="material-icons-outlined yeemenu-store-name-icon">storefront</span>
														<span class="name-text"><?php echo $selected_data ? esc_html($selected_data['name']) : ''; ?></span>
													</div>
													<div class="branch-card-address yeemenu-store-address">
														<?php echo $selected_data ? wp_kses_post(nl2br($selected_data['address'])) : ''; ?>
													</div>
													<div class="branch-card-phone yeemenu-store-phone" style="<?php echo (empty($selected_data['phone'])) ? 'display: none;' : 'display: flex;'; ?>">
														<span class="material-icons-outlined yeemenu-slot-info-icon">phone</span>
														<span class="phone-text"><?php echo $selected_data ? esc_html($selected_data['phone']) : ''; ?></span>
													</div>
													<div class="branch-card-email yeemenu-store-email" style="<?php echo (empty($selected_data['email'])) ? 'display: none;' : 'display: flex;'; ?>">
														<span class="material-icons-outlined yeemenu-slot-info-icon">email</span>
														<span class="email-text"><?php echo $selected_data ? esc_html($selected_data['email']) : ''; ?></span>
													</div>
												</div>
											<?php endif; ?>
										</div>
										<?php
										// Get available slots and metadata from core helper
										$slots_data = class_exists('Yeemenu_Init') ? Yeemenu_Init::get_checkout_slots_data() : array('slots' => array(), 'is_future' => false, 'day_string' => '');
										$cart_slots = $slots_data['slots'];
										$is_future_day = $slots_data['is_future'];
										$selected_day_string = $slots_data['day_string'];
										?>
										<?php if (!empty($cart_slots)) : ?>
											<div class="yeemenu-cart-slot-time yeemenu-cart-slot-time-spacing">
												<label for="yeemenu-cart-slot-select" class="yeemenu-cart-slot-label">
													<span class="material-icons-outlined yeemenu-cart-slot-icon">schedule</span>
													<?php esc_html_e('Preferred Time Slot', 'yeemenu'); ?>
												</label>
												<select id="yeemenu-cart-slot-select" class="yeemenu-cart-slot-select yeemenu-cart-slot-select-box">
													<option value=""><?php esc_html_e('-- Select a time slot --', 'yeemenu'); ?></option>
													<?php foreach ($cart_slots as $val => $label) : ?>
														<option value="<?php echo esc_attr($val); ?>" <?php selected($stored_slot, $val); ?>><?php echo esc_html($label); ?></option>
													<?php endforeach; ?>
												</select>
												<?php if ($is_future_day && !empty($selected_day_string)) : ?>
													<div class="yeemenu-slot-future-notice">
														<span class="material-icons-outlined yeemenu-slot-info-icon">info</span>
														<span><?php echo esc_html($selected_day_string); ?></span>
													</div>
												<?php endif; ?>
											</div>
											<?php
											if (Yeemenu_Init::is_enabled('yeemenu_dinein_guest_count')) : ?>
												<div class="yeemenu-guest-count-wrapper" style="<?php echo ($stored_service === 'dine_in') ? 'display: block;' : 'display: none;'; ?>">
													<label for="yeemenu-guest-count" class="yeemenu-guest-count-label">
														<span class="material-icons-outlined yeemenu-cart-slot-icon">groups</span>
														<?php esc_html_e('Number of Guests', 'yeemenu'); ?>
													</label>
													<div class="yeemenu-guest-controls">
														<button type="button" class="yeemenu-guest-btn yeemenu-guest-minus">−</button>
														<input type="number" id="yeemenu-guest-count" class="yeemenu-guest-count yeemenu-guest-count-input" value="<?php echo esc_attr($stored_guests); ?>" min="1" max="20" step="1" readonly>
														<button type="button" class="yeemenu-guest-btn yeemenu-guest-plus">+</button>
													</div>
												</div>
											<?php endif; ?>
										<?php else : ?>
											<div class="yeemenu-cart-slot-time yeemenu-cart-slot-time-spacing">
												<label class="yeemenu-closed-label">
													<span class="material-icons-outlined yeemenu-cart-slot-icon">event_busy</span>
													<?php esc_html_e('Closed for today', 'yeemenu'); ?>
												</label>
												<div class="yeemenu-closed-notice">
													<?php esc_html_e('Sorry, we are not accepting any more orders for today.', 'yeemenu'); ?>
												</div>
											</div>
										<?php endif; ?>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
				<?php if (Yeemenu_Init::is_enabled('yeemenu_enable_order_notes')) : ?>
					<?php $current_note = (WC()->session && WC()->session->get('yeemenu_order_note')) ? WC()->session->get('yeemenu_order_note') : ''; ?>
					<div class="wp-block-woocommerce-checkout-order-summary-coupon-form-block wc-block-components-totals-wrapper yeemnu-block ">
						<div role="heading" aria-level="2" class="wc-block-components-totals-coupon wc-block-components-panel">
							<div aria-expanded="false" class="wc-block-components-panel__button" tabindex="0" role="button">
								<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="24" height="24" aria-hidden="true" class="wc-block-components-panel__button-icon" focusable="false">
									<path d="M6.5 12.4L12 8l5.5 4.4-.9 1.2L12 10l-4.5 3.6-1-1.2z"></path>
								</svg>
								<?php esc_html_e('Order Notes', 'yeemenu'); ?>
							</div>
							<div class="wc-block-components-panel__content yeemenu-block-panel-content">
								<div class="">
									<div class="" aria-hidden="false">
										<div class="wc-block-components-totals-coupon__content">
											<form class="wc-block-components-totals-coupon__form" id="yeemenu-note-form">
												<div class="yeemenu-note-input-wrapper">
													<div class="wc-block-components-text-input wc-block-components-totals-coupon__input">
														<textarea id="yeemenu-note-input" rows="3" autocapitalize="off" autocomplete="off" aria-label="<?php esc_attr_e('Add a note to your order', 'yeemenu'); ?>" placeholder="<?php esc_attr_e('Special requests, allergies, etc.', 'yeemenu'); ?>"><?php echo esc_textarea($current_note); ?></textarea>
													</div>
												</div>
											</form>
											<div id="yeemenu-note-notice" class="yeemenu-note-notice" style="display:none;"></div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				<?php endif; ?>
				<div class="wc-block-components-totals-wrapper yeemnu-block-total">
					<div class="wc-block-components-totals-item wc-block-components-totals-footer-item">
						<span class="wc-block-components-totals-item__label"><?php esc_html_e('Subtotal', 'yeemenu'); ?></span>
						<div class="wc-block-components-totals-item__value">
							<strong class="wc-block-formatted-money-amount wc-block-components-formatted-money-amount wc-block-components-totals-footer-item-tax-value">
								<?php echo wc_price(WC()->cart->get_subtotal()); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
								?></strong>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php do_action('woocommerce_widget_shopping_cart_before_buttons'); ?>
	<div class="woocommerce-mini-cart__buttons buttons">
		<div class="yeemenu-cart-total-wrapper">
			<?php
			$wp_button_class = wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : '';
			echo '<a href="' . esc_url(wc_get_checkout_url()) . '" class="button checkout wc-forward yeemenu-btn-checkout' . esc_attr($wp_button_class) . '"><span class="yeemenu-btn-text">' . esc_html__('Checkout', 'woocommerce') . '</span><span class="material-icons-outlined yeemenu-checkout-arrow">arrow_forward</span><span class="wc-block-components-spinner"></span></a>'; //phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			?>
		</div>
	</div>
	<?php do_action('woocommerce_widget_shopping_cart_after_buttons'); ?>
<?php else : ?>
	<?php
	$timings  = get_option('yeemenu_restaurant_timings', Yeemenu_Init::get_default_restaurant_timings());
	$weekdays = array(
		'Monday'    => __('Monday',    'yeemenu'),
		'Tuesday'   => __('Tuesday',   'yeemenu'),
		'Wednesday' => __('Wednesday', 'yeemenu'),
		'Thursday'  => __('Thursday',  'yeemenu'),
		'Friday'    => __('Friday',    'yeemenu'),
		'Saturday'  => __('Saturday',  'yeemenu'),
		'Sunday'    => __('Sunday',    'yeemenu'),
	);
	// Current open/closed status
	$restaurant_status = class_exists('Yeemenu_Init') ? Yeemenu_Init::get_restaurant_status() : 'closed';
	$today_key   = Yeemenu_Init::day_key(Yeemenu_Init::now()); // always the English name ("Monday"): the timings use English keys
	?>
	<div class="yeemenu-empty-cart-timings">
		<p class="yeemenu-cart-empty-msg"><?php esc_html_e('Your cart is empty.', 'yeemenu'); ?></p>
		<?php
		// "Show Restaurant Timings" (Shortcode Display settings) also switches the hours of the empty cart sidebar.
		if (!empty($timings) && Yeemenu_Init::is_enabled('yeemenu_show_timings')) : ?>
			<div class="yeemenu-timings-card">
				<div class="yeemenu-timings-header">
					<h4 class="yeemenu-timings-title">
						<span class="material-icons-outlined yeemenu-timings-title-icon">schedule</span>
						<?php esc_html_e('Restaurant Timings', 'yeemenu'); ?>
					</h4>
					<?php
					$status_class = 'badge-closed';
					$status_label = __('Closed Now', 'yeemenu');
					if ($restaurant_status === 'open') {
						$status_class = 'badge-open';
						$status_label = __('Open Now', 'yeemenu');
					} elseif ($restaurant_status === 'pre-order') {
						$status_class = 'badge-preorder';
						$status_label = __('Pre-Order', 'yeemenu');
					}
					?>
					<span class="yeemenu-status-badge <?php echo esc_attr($status_class); ?>">
						<span class="yeemenu-status-dot"></span>
						<?php echo esc_html($status_label); ?>
					</span>
				</div>
				<ul class="yeemenu-timings-list">
					<?php foreach ($weekdays as $day_key => $day_label) :
						$day_data  = isset($timings[$day_key]) ? $timings[$day_key] : null;
						$is_closed = empty($day_data) || !empty($day_data['closed']);
						$slots     = (!$is_closed && isset($day_data['slots'])) ? $day_data['slots'] : array();
						// Legacy: direct slots array without 'slots' key
						if (!$is_closed && empty($slots) && isset($day_data[0]['open'])) {
							$slots = $day_data;
						}
					?>
						<li class="yeemenu-timings-row <?php echo $is_closed ? 'is-closed' : 'is-open'; ?> <?php echo ($day_key === $today_key) ? 'is-today' : ''; ?>">
							<span class="yeemenu-timings-day"><?php echo esc_html($day_label); ?></span>
							<span class="yeemenu-timings-hours">
								<?php if ($is_closed) : ?>
									<span class="yeemenu-closed-badge"><?php esc_html_e('Closed', 'yeemenu'); ?></span>
								<?php else : ?>
									<?php foreach ($slots as $i => $slot) :
										if (empty($slot['open']) || empty($slot['close'])) continue;
										if ($i > 0) echo '<br>';
										echo esc_html($slot['open']) . ' – ' . esc_html($slot['close']);
									endforeach; ?>
								<?php endif; ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>
<?php do_action('woocommerce_after_mini_cart');
//phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound 
?>