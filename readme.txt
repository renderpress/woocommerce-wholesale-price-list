=== Packprice – Wholesale Price List PDF & Excel Order Form ===
Contributors: renderpress
Tags: woocommerce, wholesale, price list, order form, pdf catalog
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Make a wholesale price list (PDF) and an Excel order form from your WooCommerce products.

== Description ==

For shops that also sell to other businesses. Pick a category and a wholesale discount, then download:

* a PDF price list with SKUs, options, retail and wholesale prices
* an Excel order form: your buyer types quantities and the totals add up

This plugin is a connector to the RenderPress online service, which builds the files. One file takes up to 200 products and 1,500 variations; for a bigger catalog, make one file per category. Product photos are not included. Prices are used as entered in WooCommerce (no tax is added or removed), so check them before you send a file out.

== External services ==

The plugin uses the RenderPress service at https://renderpress.dev to build the PDF and Excel files. Data is sent only when you tick the consent box and press a download button. Sent: product names, variation options, SKUs, category names, prices, currency, and the business name, contact line and terms you type on the plugin page. No customer or order data is sent. The data is used to make the file and is not stored. As with any web request, your server's IP address is visible to the service and is used for rate limits.

Terms: https://renderpress.dev/terms
Privacy: https://renderpress.dev/privacy

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Go to WooCommerce, then Price list.

== Screenshots ==

1. The price list page under WooCommerce.
2. Price list layout (sample data).

== Changelog ==

= 0.1.0 =
* First version.
