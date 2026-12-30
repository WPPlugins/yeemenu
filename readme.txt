=== YeeMenu - Restaurant Menu for WooCommerce ===
Contributors: addonsorg
Tags: woocommerce, restaurant, menu, food ordering, dine-in
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A restaurant menu for WooCommerce: dishes with choices, delivery, takeaway and dine-in, time slots, tips, and table reservations.

== Description ==

**YeeMenu** turns the products of your WooCommerce shop into the menu of a restaurant. Put the shortcode `[yeemenu]` on a page. Your product categories become the sections of the menu, and every product is a dish with a picture, a short description, a price and a plus button. The cart stays on the same page. There, the customer chooses delivery, takeaway or dine-in, a location, a time slot and the number of guests, adds a tip and a note, and goes to the checkout. A second shortcode, `[yeemenu_reservation]`, shows a form to book a table. Orders and reservations are in the order list of WooCommerce, with extra columns, filters and a Chef View for the kitchen.

[youtube https://www.youtube.com/watch?v=-a91gci6lLk]

**Demo:** <https://demo.add-ons.org/restaurant-menu/menu/>  
**Documentation:** <https://add-ons.org/document-restaurant-menu-for-woocommerce/>  
**Pro Version:** <https://add-ons.org/plugin/yeemenu-restaurant-menu-for-woocommerce/>  

= Perfect for =

* A restaurant, a cafe or a bakery that takes orders for pick-up on its own website
* Dishes with a question: which pasta, which sauce, and extras with a price
* A pizza in three sizes, as a variable product
* Two locations, each with its own address and phone number
* Orders for a time slot inside your opening hours, also for the next open day
* Table reservations that you confirm by changing the order status

= Features =

* **The menu page**: the shortcode `[yeemenu]` shows the categories as tabs, a **Top Selling** tab, a search box, and the dishes as a grid or as a list. A dish without options goes into the cart with one click on the plus button.
* **The cart on the same page**: the order summary stands next to the dishes, with the service type, the location, the time slot, the tip, the note and the button **Checkout**.
* **Menu Add-ons**: a tab on the product. A group is a **Single choice** or a **Multiple choice**, and it can be **Required**. Each option can have an extra price, and sizes with their own prices. The customer chooses in a window on the menu page, and the button **Add to Cart** shows the price.
* **Variable products**: the window lists the variations with their prices, for example Small, Medium and Large.
* **Product label**: the field **Label product** on the product puts a small word above the name of the dish, such as Popular or New.
* **Service types**: **Delivery**, **Takeaway** and **Dine-In**, each with its own switch. Dine-In can ask for the number of guests. On the first visit, a window asks how the customer wants the order.
* **Stores**: one or several branches with a name, an address, a phone number and an e-mail address. The customer picks the branch for Takeaway and Dine-In.
* **Opening hours**: one or several periods for each day of the week, and closed days. The **Time Slot Duration** cuts the opening hours into time slots, and the customer chooses one of them. With **Allow Pre-Orders**, customers order for the next open day while the restaurant is closed.
* **Tip and order notes**: a tip is a fee line in the order. The note, the service type, the location, the time slot and the guests are saved with the order, and they stand on the confirmation page and on the order screen.
* **Checkout**: the block checkout has a box **Service** with the choices, and the button **Edit Choice** to change them. The classic checkout has the same fields. Takeaway and Dine-In need no shipping address.
* **Table reservations**: the shortcode `[yeemenu_reservation]` shows a form with the location, the date, the time, the number of guests, the name, the phone number, the e-mail address and special requests. A reservation is an order with the status **Reservation**. Change the status to **Confirmed Booking**, and the customer gets the e-mail **Reservation Confirmed**. **Auto-Confirm** confirms by itself.
* **The order list for the kitchen**: the columns **Service**, **Branch**, **Guests**, **Time Slot** and **Actions**, filters by service, branch and day, and the button **Chef View** for the open orders of today, sorted by time slot. **Served** completes an order, and **Skip** cancels it.
* **New order alert**: while the order list is open, a box with a sound announces a new order.
* **E-mails** under **WooCommerce > Settings > Emails**: **New Table Reservation** for the shop, **Reservation Confirmed** and **Menu Time Slot Reminder** for the customer.
* **Design**: three layouts, **Right Sidebar**, **3 Column** and **Full Width**. The number of dishes per row on a desktop, a tablet and a phone. Lists to include or exclude categories and products. A **Main Color** for the buttons.
* Works with the **cart and checkout blocks** and with High-Performance Order Storage.

= How to use it =

1. Create your dishes as WooCommerce products, with a picture, a short description and a price. Put them into product categories, such as Starters, Mains, Desserts and Drinks.
2. Put the shortcode `[yeemenu]` on a page. This page is your menu.
3. Go to **WooCommerce > Settings > Restaurant Menu**. In the section **Service Types**, switch on what you offer. In the section **Stores**, add your branches.
4. In the section **Timings**, set the opening hours of each day, the **Time Slot Duration**, and **Allow Pre-Orders**.
5. For a dish with choices, open the product, go to the tab **Menu Add-ons**, click on **Add group**, add the options, and update the product.
6. For table reservations, put the shortcode `[yeemenu_reservation]` on a second page. To accept a reservation, open it under **WooCommerce > Orders**, and change the status to **Confirmed Booking**.

== Installation ==

1. In WordPress, go to **Plugins > Add Plugin**, and search for "YeeMenu".
2. Click on **Install Now**, and then on **Activate**. WooCommerce must be active too.
3. Put the shortcode `[yeemenu]` on a page, and open **WooCommerce > Settings > Restaurant Menu**.

== Screenshots ==

1. The menu page: categories, the Top Selling tab, the dishes, and the cart with the opening hours
2. A dish with choices: a required group, extras with a price, and the price on the button
3. The tab Menu Add-ons on the product: groups, options, extra prices and sizes
4. The cart on the menu page: service type, location, time slot and number of guests
5. The block checkout with the box Service and the tip as a line of the order
6. The section Timings: periods for each day, and closed days
7. The reservation form: location, date, time and number of guests
8. The order list: Chef View with the time slots and the buttons Served and Skip

== Frequently Asked Questions ==

= How do I change the opening hours? =

Go to **WooCommerce > Settings > Restaurant Menu > Timings**. Every day has its own periods, for example one for lunch and one for the evening. **+ Add Slot** adds a period, and **Closed** closes the day. The hours follow the time zone of your site, under **Settings > General**.

= Where does the delivery fee come from? =

From WooCommerce. The plugin asks for the address at the checkout, and WooCommerce works out the fee with your shipping zones and shipping methods. For Takeaway and Dine-In, there is no shipping address and no shipping fee.

= How do I add choices and extras to a dish? =

Open the product, and go to the tab **Menu Add-ons** in the product data. Click on **Add group**, type a name, and choose **Single choice** or **Multiple choice**. Tick **Required** if the customer must choose. Then add the options, with an extra price if you want one. **Add size** gives an option several sizes with their own prices.

= Can customers order when the restaurant is closed? =

With **Allow Pre-Orders** switched on, yes. The menu shows the badge Pre-order, and the customer chooses a time slot of the next open day. Without it, the dishes cannot be put in the cart while the restaurant is closed.

= How do I confirm a table reservation? =

A reservation is in **WooCommerce > Orders**, with the status **Reservation** and a total of zero. Open it, change the status to **Confirmed Booking**, and click on **Update**. The customer gets the e-mail **Reservation Confirmed**. With **Auto-Confirm** in the section **Reservations**, every request is confirmed by itself.

= Why don't I see the columns Branch and Guests in the order list? =

They are hidden at first. Open **Screen options** at the top right of the order list, and tick **Branch** and **Guests**.

= What do the buttons Served and Skip do? =

**Served** sets the order to Completed, and WooCommerce sends its normal e-mail for a completed order. **Skip** sets the order to Cancelled. Both orders leave the Chef View.

= What is the Chef View? =

A button above the order list. It shows the open orders of today, sorted by time slot, so the next order to prepare is at the top. Each time slot has a small countdown.

= Where is the cart with the layout Full Width, and on a phone? =

There is no cart column there. The cart opens from the cart button at the top of the menu. The service type, the location and the time slot are asked in the first window and in the box **Service** at the checkout.

= Can I show only some categories on a menu page? =

Yes. In the section **Shortcode Display**, use the fields to include or exclude categories and products. Or write the category into the shortcode, for example `[yeemenu category="lunch"]`. With one parent category, its sub-categories are the tabs of the menu.

= Does it work with the cart and checkout blocks? =

Yes. The block checkout shows the box **Service** above the total, and the classic checkout has the same fields.

== Changelog ==

= 1.2.0 =
* Added: The tab "Menu Add-ons" on the product. There you write the choices and extras of a dish: groups with a single choice or multiple choices, required groups, extra prices, and sizes for an option.
* Fixed: The window "How would you like your order?" did not open on the first visit. Now it opens once, and it asks for the location for Takeaway and Dine-In.
* Fixed: These switches did not switch anything off: Enable Tip, Enable Order Notes, Service Selection Modal, Delivery, Takeaway, Dine-In, Dine-In Guest Count and Show Restaurant Timings.
* Fixed: On a website in another language than English, the restaurant was always closed and had no time slots.
* Fixed: A section of the menu only showed its first 10 dishes. Now it shows all of them.
* Fixed: Security: the plugin reads the price and the name of a choice from the product, on the server. A dish with a required group cannot go into the cart without a choice.
* Fixed: The reservation form checks the date, the time, the number of guests and the location on the server, and it limits the number of requests. "Max Party Size" and "Advance Booking (days)" are used now.
* Fixed: The shop got the e-mail of a new reservation twice.
* Fixed: After an order at the classic checkout, the tip, the time slot and the note stayed for the next order.
* Fixed: A guest who chose Takeaway before the first dish was in the cart was asked for a shipping address at the checkout.
* Fixed: After a reload of the menu page, the cart could show old time slots and an old opening state.
* Fixed: In the window of a dish, the button "Add to Cart" shows the price for the chosen quantity. The live price uses the decimals and separators of the shop.
* Fixed: With the layout Full Width, the cart did not open on a desktop, and it closed with every click inside.
* Fixed: With the search box switched off, the cart button was gone too.
* Fixed: The guest counter in the cart stayed at 1 or 2.
* Fixed: A variation for "Any" value could not be added from the menu.
* Fixed: The buttons Served and Skip and the filter Custom Date did nothing when "New Order Alert" was switched off.
* Fixed: The filters Today and Tomorrow of the order list use the time zone of the site. Reminder e-mails also go out for confirmed reservations.
* Fixed: The location list in the first window cut off its text with some themes. The button "Edit Choice" on the order screen covered the time slot, and "Remove group" was cut off.
* Fixed: Errors when WooCommerce is not active, and with a time slot duration of 0.
* Improved: Security: the window of a dish shows published products only. The tip, the note, the service type, the location and the time slot are checked on the server, also at the checkout. Only users who can edit orders get the new order alert.
* Improved: The shortcode attribute "category" with one parent category shows its sub-categories as tabs.
* Improved: The CSS and JavaScript files have the version of the plugin, and the checkout scripts are no longer loaded on every page.
* Changed: When the plugin is activated, it creates a page "Menu" with the shortcode, once.
* Changed: The file with sample products is no longer part of the plugin.
* Added: Declared compatible with the cart and checkout blocks.
* Tested with WordPress 7.2 and WooCommerce 11.4.

= 1.1.2 =
* Added: **Add-ons & Extensions** section in Settings.
* Added: **YeeExtra** (Free Add-on) for extra features.
* Added: **YeePOS** (Free Add-on) for POS system.

= 1.1.1 =
* Added: **Chef View** quick filter for the admin order list.
* Added: **Quick Action buttons** (Served/Skip) for one-click status updates.
* Added: **Advanced Filters** (Service Type, Branch, Time Slot) to the orders table.
* Added: **Live Timing Countdowns** in the orders list ("In 15 mins", "Now", etc.).
* Improved: Documentation with new guides and FAQs.

= 1.0.0 =
* Initial Release.
* Added support for Full, Left, and Right layouts.
* Implemented multi-slot Restaurant Timings with toggle visibility.
* Integrated WooCommerce Order Summary block aesthetics.
