=== Packprice – Wholesale Price List PDF & Excel Order Form ===
Contributors: renderpress
Tags: woocommerce, wholesale, price list, order form, pdf catalog
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Make a wholesale price list (PDF) and an Excel order form from your WooCommerce products.

== Description ==

For shops that also sell to other businesses. Pick a category and a wholesale discount, then download:

* a PDF price list with product photos, SKUs, options, retail and wholesale prices
* an Excel order form: your buyer types quantities and the totals add up

This plugin is a connector to the RenderPress online service, which builds the files. One file takes up to 200 products and 1,500 variations; for a bigger catalog, make one file per category, or use an optional paid Pro licence (up to 1,500 products and 12,000 variations per file, no hourly limit; details at https://renderpress.dev/woocommerce-wholesale-price-list). The free service is complete; Pro only raises the size limit. Photos can be switched off; a product is listed without one if its thumbnail is not stored on your server, is over 55 KB, or the file already holds about 3 MB of photos. Prices are used as entered in WooCommerce (no tax is added or removed), so check them before you send a file out.

== External services ==

The plugin uses the RenderPress service at https://renderpress.dev to build the PDF and Excel files. Data is sent only when you tick the consent box and press a download button. Sent: product names, variation options, SKUs, category names, prices, currency, small product photo thumbnails (PDF only, if the photo box is ticked), and the business name, contact line and terms you type on the plugin page, plus your Pro licence key if you entered one. No customer or order data is sent. The data is used to make the file and is not stored. As with any web request, your server's IP address is visible to the service and is used for rate limits.

Terms: https://renderpress.dev/terms
Privacy: https://renderpress.dev/privacy

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Go to WooCommerce, then Price list.

== Screenshots ==

1. The price list page under WooCommerce.
2. Price list layout (sample data).

== Changelog ==

= 0.3.0 =
* Optional Pro licence key for bigger catalogs.

= 0.2.0 =
* Product photos in the PDF price list.

= 0.1.0 =
* First version.
