=== WPC Product Options for WooCommerce ===
Contributors: wpclever
Donate link: https://wpclever.net
Tags: woocommerce, wpc, options, product options, product addons
Requires at least: 5.9
Tested up to: 7.2
Stable tag: 4.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WPC Product Options brings about the power of adjusting prices with highly customizable additional fields for products.

== Description ==

**WPC Product Options for WooCommerce** will become another essential plugin for any kind of online stores, which brings about the power of adjusting prices with highly customizable additional fields for simple products.

Users can insert up to 18+ different types of custom add-ons to simple products so that customers can easily configure their preferences. Online stores that emphasize personalization & customized designs, take in on-demand orders, and have sophisticated products with complex configurations will benefit from this plugin the most.

Three modes are available: Global, Override, and Disable. Users can configure as many premade fields as they want and use them as global add-ons to insert to multiple products at a time using product types, categories, tags, brands, attributes, etc. In Override, custom add-ons for individual products can be specified easily in the same way as Global add-ons.

Especially, users can use the Shortcode field to insert anything they want using short-code, for example, a Countdown Timer for flash sale counting or size chart. Another special thing about WPC Product Options for WooCommerce is that users can define a new custom price formula that suits their products well. There are some special goods and services requiring special pricing for add-ons, and this is available right in our plugin.

= Live demo =

Visit our [live demo](https://demo.wpclever.net/wpcpo/ "live demo") here to see how this plugin works.

= Key Features =

- 23+ type of custom add-ons and fields: text, date & time, file upload, etc.
- Global add-ons for product types, categories, tags, brands, attributes, etc.
- Customize individual product add-ons or disable global add-ons completely
- Add-on pricing: Flat fee (amount or %), quantity synced & custom formula
- Nice picker for date, time, date & time, data range and colors
- Drag and drop builder - easy to move the add-on fields around
- Shortcode supported for inserting anything, i.e. countdown clock, size chart
- Highly configurable fields: title, required, description, price, default value, limits
- Compatible with most common WordPress themes and WooCommerce plugins

= Field Types =

- Text
- Textarea
- Email
- Number
- File Upload
- Radio (single selection)
- Image Radio (single selection)
- Color Radio (single selection)
- Checkbox (multiple selection)
- Image Checkbox (multiple selection)
- Color Checkbox (multiple selection)
- Dimensions (multiple dimensions, e.g., width, height, length, etc.)
- Select (single selection)
- Color Picker
- Date Picker
- Date Time Picker
- Date Range Picker
- Timer Picker
- Heading
- Paragraph
- Separator
- Spacer
- Shortcode

= Additional Prices =

There are three types of prices for add-ons: flat fee, quantity synced, and custom formula.

- **Flat fee**: Users can use a number to set a fixed price for each field or enter a percentage, for example, 10% - the additional price will be 10% of the main price.
- **Quantity synced**: When customers increase or decrease the quantity of the main product, the Quantity synced price means the unit price, so it will be multiplied by the chosen value of the main quantity.
- **Custom formula** (Premium Version): Users can define their own price formula. Use p for price, q for quantity, v for value, and l for length.

= Need more features? =

Please try other plugins from us:

- [WPC Product Timer for WooCommerce](https://wordpress.org/plugins/woo-product-timer/)
- [WPC Product Quantity for WooCommerce](https://wordpress.org/plugins/wpc-product-quantity/)
- [WPC Price by User Role for WooCommerce](https://wordpress.org/plugins/wpc-price-by-user-role/)
- [WPC Price by Quantity for WooCommerce](https://wordpress.org/plugins/wpc-price-by-quantity/)
- [WPC AJAX Add to Cart for WooCommerce](https://wordpress.org/plugins/wpc-ajax-add-to-cart/)

== Installation ==

1. Please make sure that you installed WooCommerce
2. Go to plugins in your dashboard and select "Add New"
3. Search for "WPC Product Options," Install & Activate it
4. Go to WP-admin > Product Options to add global options
5. When adding/editing the product, you can choose the Product Options tab then add some options as you want

== Changelog ==

= 4.1.1 =
* Fixed: Vulnerability issue where users with the Author role could create product option sets, reported by Soumik Misra

= 4.1.0 =
* Added: Font selector option (Premium) - offer Google Fonts with a price for each font and a live preview text
* Fixed: Option price is not applied to the cart item when using WPC Composite Products

= 4.0.9 =
* Fixed: Vulnerability issue where option prices could be manipulated through the add-to-cart request
* Fixed: Escape option values in the cart and order item data

= 4.0.8 =
* Fixed: The required checkbox requires selecting all options

= 4.0.7 =
* Fixed: Minor CSS/JS issues in the backend
* Updated: Compatible with WP 7.1 & Woo 11.2

= 4.0.6 =
* Fixed: Vulnerability issue reported by Sebastian Albrecht

= 4.0.5 =
* Fixed: Vulnerability issue reported by Farid Narimanov

= 4.0.4 =
* Added: Priority for product options

= 4.0.3 =
* Fixed: Requỉred checkbox/radio is not focusable

= 4.0.2 =
* Fixed: Minor CSS/JS issues in the backend
* Updated: Compatible with WP 7.0 & Woo 10.9

= 4.0.1 =
* Updated: Display the name of the selected file for user convenience

= 4.0.0 =
* Fixed: Optimized the code for better performance

= 3.2.2 =
* Fixed: Vulnerability issue reported by NGUYEN DINH HUNG

= 3.2.1 =
* Fixed: Minor CSS/JS issues in the backend
* Updated: Compatible with WP 7.0 & Woo 10.8

= 3.2.0 =
* Fixed: Optimized the code
* Updated: Compatible with WP 6.9 & Woo 10.7

= 3.1.6 =
* Fixed: Data is not recorded when conditional logic is used

= 3.1.5 =
* Added: Filter hook 'wpcpo_cart_item_data_combine' & 'wpcpo_order_item_data_combine'

= 3.1.4 =
* Fixed: Minor CSS/JS issues in the backend
* Updated: Compatible with WP 6.9 & Woo 10.6

= 3.1.3 =
* Fixed: Vulnerability issue reported by Patchstack team

= 3.1.2 =
* Added: Tooltip for image radio and image checkbox

= 3.1.1 =
* Updated: Optimized the code
* Updated: Compatible with WP 6.9 & Woo 10.4

= 3.1.0 =
* Added: "Clear all" button
* Added: Summary of free options
* Added: Change product URL based on the selected options

= 3.0.1 =
* Added: Download link for files

= 3.0.0 =
* Added: Color radio & Color checkbox
* Updated: Compatible with WP 6.9 & Woo 10.3

= 2.1.0 =
* Updated: Move the uploaded file to the secure 'woocommerce_uploads' folder

= 2.0.0 =
* Added: Dimensions (multiple dimensions, e.g., width, height, length, etc.)
* Updated: Optimized the code

= 1.8.6 =
* Updated: Optimized the code
* Updated: Compatible with WP 6.8 & Woo 10.2

= 1.8.5 =
* Added: Filter hook 'wpcpo_cart_item_price_html' & 'wpcpo_cart_item_subtotal_html'
* Updated: Compatible with WP 6.8 & Woo 10.1

= 1.8.4 =
* Updated: Optimized the code

= 1.8.3 =
* Fixed: Minor CSS/JS issues in the backend
* Updated: Compatible with WP 6.8 & Woo 9.9

= 1.8.2 =
* Fixed: Incorrect price calculation when the shopping cart is recalculated multiple times

= 1.8.1 =
* Fixed: Minor JS issue

= 1.8.0 =
* Updated: Optimized the code
* Updated: Compatible with WP 6.8 & Woo 9.8

= 1.7.8 =
* Updated: Optimized the code
* Updated: Compatible with WP 6.7 & Woo 9.7

= 1.7.7 =
* Updated: Compatible with WP 6.7 & Woo 9.4

= 1.7.6 =
* Added: The date to upload folder name
* Added: Filter hook 'wpcpo_upload_folder'

= 1.7.5 =
* Updated: Optimized the code
* Added: Filter hooks: wpcpo_ignore_recalculate_price, wpcpo_clear_request_data

= 1.7.4 =
* Updated: Compatible with WPC Smart Messages

= 1.7.3 =
* Fixed: Minor CSS/JS issues in the backend

= 1.7.2 =
* Updated: Compatible with WP 6.6 & Woo 9.1

= 1.7.1 =
* Fixed: Compatible with WPC Share Cart

= 1.7.0 =
* Added: Define file types for File Update field
* Added: Define min/max file size for File Update field

= 1.6.5 =
* Added: Validate and disable the add-to-cart button

= 1.6.4 =
* Fixed: Decimal value for the number field

= 1.6.3 =
* Added: Filter hook 'wpcpo_cart_item_data_makeup'

= 1.6.2 =
* Added: Prepend or append individual product options to global options

= 1.6.1 =
* Updated: Optimized the code

= 1.6.0 =
* Added: Image Checkbox (multiple selection)

= 1.5.9 =
* Fixed: Zero value wasn't recorded on checkbox/select

= 1.5.8 =
* Added: Limit options for checkbox

= 1.5.7 =
* Updated: Optimized the code
* Updated: Use wp_date() instead of date_i18n()

= 1.5.6 =
* Fixed: Compatible with WPC Product Bundles

= 1.5.5 =
* Fixed: Required notice for select field

= 1.5.4 =
* Added: Label for Image Radio options

= 1.5.3 =
* Fixed: Double price for upload file

= 1.5.2 =
* Fixed: Minor CSS/JS issues in the backend

= 1.5.1 =
* Added: Add link to uploaded file on cart/order

= 1.5.0 =
* Fixed: Compatible with WPC Composite Products & WPC Product Bundles
* Added: Block dates for Date picker

= 1.4.4 =
* Fixed: Minor CSS/JS issues in the backend

= 1.4.3 =
* Fixed: Missing fields when using Quick Edit

= 1.4.2 =
* Updated: Optimized the code

= 1.4.1 =
* Fixed: Minor CSS/JS issues in the backend

= 1.4.0 =
* Added: Settings page to choose the position for product options
* Fixed: Image radio field
* Updated: Optimized the code

= 1.3.2 =
* Updated: Compatible with WPC Composite Products

= 1.3.1 =
* Fixed: Price for Image Radio type

= 1.3.0 =
* Added: Image Radio type

= 1.2.3 =
* Added: Date/time format for the date/time picker fields

= 1.2.2 =
* Fixed: Use the label instead of value for select/checkbox/radio

= 1.2.1 =
* Updated: Optimized the code

= 1.2.0 =
* Fixed: Minor CSS/JS issues in the backend

= 1.1.9 =
* Added: HPOS compatibility

= 1.1.8 =
* Updated: Optimized the code

= 1.1.7 =
* Updated: Optimized the code

= 1.1.6 =
* Added: Filter hook 'wpcpo_cart_item_price', 'wpcpo_cart_item_regular_price', 'wpcpo_cart_item_sale_price'

= 1.1.5 =
* Updated: Optimized the code

= 1.1.4 =
* Fixed: Minor JS issue

= 1.1.3 =
* Updated: Optimized the code

= 1.1.2 =
* Updated: Optimized the code

= 1.1.1 =
* Fixed: Validate before adding to the cart

= 1.1.0 =
* Added: Default value

= 1.0.2 =
* Added: Some appearance fields

= 1.0.1 =
* Added: New fields: Time picker, Date & Time picker, Date range picker

= 1.0.0 =
* Released