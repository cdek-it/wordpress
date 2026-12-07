=== CDEKDelivery ===
Contributors: cdekit, au777
Tags: ecommerce, shipping, delivery, woocommerce
Requires at least: 6.0
Requires PHP: 7.4
Tested up to: 7.0
Stable tag: 4.2.0
License: GPLv3

Integration with CDEK delivery for your WooCommerce store.

== Description ==

CDEKDelivery provides integration with CDEK delivery for your store on the WordPress WooCommerce platform. This plugin allows you to customize delivery settings according to your store requirements and allow customers to choose CDEK shipping when placing orders.

Main plugin features:

* Test mode for checking operation without real data integration.
* Processing of international orders and providing appropriate delivery options.
* Automatically sending orders to CDEK after checkout on the website.
* Selection of various rates for shipment based on customer requirements and product characteristics.
* You can change standard rate names to adapt them to specific needs.
* Multi-seater mode to distribute order items across different packages.
* Creation of a request for courier pickup.
* Parcel actual status on the admin order page.
* Extra days to the estimated delivery days, considering possible delays.
* Default product dimensions for more accurate shipping cost calculation.
* Printing of order receipts and barcodes for shipping.
* Provide a choice of various additional services, such as insurance and fitting, as well as flexible modification of the shipping cost depending on the selected services and order parameters.

## Plugin functions
* Calculation of cost and delivery time
* Selection of the pickup point via the map
* Easy installation, integration into WooCommerce
* Setting up store data: address, choice of tariff and type of shipment
* Possibility of transferring current data on packaging and automatic calculation of the order weight
* Compatible with [High-Performance Order Storage](https://woocommerce.com/document/high-performance-order-storage/)
* Works well with [Block checkout](https://woocommerce.com/checkout-blocks/) and [Classic checkout](https://woocommerce.com/document/woocommerce-shortcodes/page-shortcodes/#checkout)

## Access to third-party services

The CDEKDelivery plugin uses the following third-party services to provide its functionality:

1. **api.cdek.ru**: The CDEK API is used to calculate the cost and delivery time of an order. The privacy policy of this service is available at [site](https://www.cdek.ru/ru/privacy_policy/)

2. **api.edu.cdek.ru**: The CDEK API is used in test mode to calculate the cost and delivery time of an order. The privacy policy of this service is available at [site](https://www.cdek.ru/ru/privacy_policy/)

== Installation ==

1. Install the plugin via the "Plugins" menu in WordPress or upload the archive in the admin panel.
2. Activate the plugin.
3. Go to "WooCommerce" -> "Settings" -> "Delivery" and select "CDEKDelivery".
4. Enter the data to connect to the CDEK API and configure the delivery parameters.
5. Fill in other plugin settings and save the changes.

More detailed instructions are available at [site](https://cdek-it.github.io/wordpress/)

== Frequently Asked Questions ==

= Where can I ask a question about using the plugin? =

All questions and comments on the use of the plugin can be asked at integrator@cdek.ru

= Where can I find more information about the plugin? =

You can check out the plugin documentation at [site](https://cdek-it.github.io/wordpress/)

== Changelog ==

= 5.1 =
* WP-324 New logic for calculating dimensions
* WP-334 Fixed an error when retrieving rates
* WP-337 Optimized adding products to the cart
* WP-330 Updated instructions
* WP-290 Displaying fields for international delivery
* WP-292 Fixed WooCommerce delivery settings
* WP-311 Creating a waybill creation task before order payment
* WP-362 Optimize pickup point code handling in block checkout
* WP-369 Improved compatibility with the latest PHP versions
* WP-353 Added shipping cost rounding functionality
* WP-375 Improved compatibility with WordPress 7.2

= 5.0 =
* CMS-1327 Add support WordPress 7.0
* WP-301 Fixed validation fields on order update
* WP-303 Update docs
* WP-318 Fixed the pickup point selection reset (classic checkout)
* WP-331 Added compatibility with WooCommerce 11

= 4.2 =
* WP-167 Add tool to set Uin for gold items in order
* WP-200 Fixed errors with shipments detection
* WP-201 Fixed error with shipment auto creation due to vat calculation
* WP-203 Fixed vat calculation for waybills
* WP-211 Fixed error with shipment creation on new checkout due to missing office
* WP-214 Fixed critical error on plugin activation and checkout
* WP-230 Fixed error with deleted from stock items
* WP-282 Fixed the pickup point selection reset
* WP-289 Fixed error on barcode printing
* WP-273 Fixed the pickup point selection button

= 4.1 =
* WP-97 Cdek delivery logger
* WP-148 Fixed 500 error when no available shipments detected
* WP-150 React version downgraded to save compatibility with WP React components
* WP-153 Fix error settings city migration
* WP-163 Fix error if no shipping methods found
* WP-159 Fix error for paid on delivery with zero price
* WP-156 Restore plugin settings on delivery zone page
* WP-158 Fixed missing delivery invoice information on order page
* WP-173 Fixed save plugin settings with WP cache plugins
* WP-160 Product tax settings now set in delivery invoice
* WP-183 Fixed errors or warnings on admin pages
* WP-184 Fixed set PVZ code to order after checkout payment
* WP-186 Fixes with item build in order creation
* WP-190 Fixed set item tax value without NDS
* WP-192 Avoid conflicts with other delivery plugins

= 4.0 =
* WP-40 Replaced the map in the plugin settings with address input fields
* WP-57 Changed used API paths
* WP-55 Changed the logic of automatic order creation (subscription to the payment hook)
* WP-73 Added refresh of security tokens upon request from the API
* WP-74 Added functionality for validating incoming requests from the API
* WP-81 Fixed 500 error when registering an order
* WP-85 Updated the version of the used map to prevent blocking the key from Yandex
* WP-90 Fixed 500 error when sending an order via API
* WP-96 Fixed translations in the plugin
* WP-100 Fixed creation of duplicate tasks from the API
* WP-114 Fixed autocomplete cities in settings
* WP-115 Fixed work with yookassa acquiring
* WP-117 Fixed checkout, then post index empty
* WP-118 Fixed bug with settings save
* WP-124 Auto create order fix
* WP-122 Checkout styles for select pick-up button resize for mobile
* WP-129 Fixed empty value for custom tariff name
* WP-130 Settings data updated after changes without screen reload
* WP-131 Fixed bug with print barcode and invoice
* WP-133 Fixed items total in order details for invoice
* WP-136 Ignore create order if order already exists
* WP-138 Token decrypt fix
* WP-143 Fixed 500 error related to response headers array on old Wordpress versions

= 3.22 =
* WP-30 Changed the logic of automatic order creation: added a selector for waiting for payment from payment systems
* WP-50 Reworked the method for loading available payment gateways in the settings
* [#22](https://github.com/cdek-it/wordpress/issues/22) Added processing of an empty phone number
* WP-50 Reworked the method for loading available payment gateways in the settings
* WP-60 Added translations for shipping dates
* WP-67 Fixed a bug with a negative shipping amount due to the applied cost calculation rules
* WP-109 Fixed the migration system for the new storage

You can find full version of changelog at [GitHub](https://github.com/cdek-it/wordpress/releases)

== Upgrade Notice ==

= 4.0 =
Plugin has new storage system and migrations for it. Please check the settings after updating the plugin for correct operation.

= 3.7 =
The map has been replaced by our own development and no longer contains erroneous data from OSM

== Screenshots ==

1. CDEKDelivery Settings Page.
2. Checkout page with choice of CDEK delivery method.
