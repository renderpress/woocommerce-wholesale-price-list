<?php
/**
 * Plugin Name: Packprice – Wholesale Price List PDF & Excel Order Form
 * Description: Make a wholesale price list (PDF) and an Excel order form from your WooCommerce products.
 * Version: 0.3.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: RenderPress
 * Author URI: https://renderpress.dev
 * License: GPLv2 or later
 * Text Domain: packprice-price-list-order-form
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const PACKPRICE_SERVICE = 'https://renderpress.dev/tools/wholesale';
const PACKPRICE_SLUG    = 'packprice';

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', 'Price list & order form', 'Price list', 'manage_woocommerce', PACKPRICE_SLUG, 'packprice_page' );
} );
add_action( 'admin_post_packprice_make', 'packprice_make' );

function packprice_defaults() {
	return array(
		'consent'  => '',
		'licence'  => '',
		'discount' => '40',
		'paper'    => 'A4',
		'shop'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'contact'  => '',
		'terms'    => '',
		'category' => '',
		'photos'   => '1',
	);
}

function packprice_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$o     = wp_parse_args( get_option( 'packprice_settings', array() ), packprice_defaults() );
	$error = get_transient( 'packprice_error_' . get_current_user_id() );
	delete_transient( 'packprice_error_' . get_current_user_id() );
	$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) );
	?>
	<div class="wrap">
		<h1>Wholesale price list &amp; order form</h1>
		<?php if ( $error ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
		<?php endif; ?>
		<p>Make a PDF price list, or an Excel order form that adds up the quantities your buyer types in. Published products with a price are included.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="packprice_make">
			<?php wp_nonce_field( 'packprice_make' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><label for="pp-category">Products</label></th><td><select id="pp-category" name="category"><option value="">All categories</option>
					<?php if ( is_array( $categories ) ) : foreach ( $categories as $c ) : ?>
						<option value="<?php echo esc_attr( $c->slug ); ?>" <?php selected( $o['category'], $c->slug ); ?>><?php echo esc_html( $c->name ); ?></option>
					<?php endforeach; endif; ?>
				</select></td></tr>
				<tr><th><label for="pp-discount">Wholesale discount, %</label></th><td><input id="pp-discount" name="discount" type="number" min="0" max="95" step="any" value="<?php echo esc_attr( $o['discount'] ); ?>" class="small-text"> <span class="description">Taken off the regular price. Use 0 to list your regular prices.</span></td></tr>
				<tr><th><label for="pp-paper">PDF paper size</label></th><td><select id="pp-paper" name="paper"><option <?php selected( $o['paper'], 'A4' ); ?>>A4</option><option <?php selected( $o['paper'], 'Letter' ); ?>>Letter</option></select></td></tr>
				<tr><th>Product photos</th><td><label><input type="checkbox" name="photos" value="1" <?php checked( $o['photos'], '1' ); ?>> Show a small photo next to each product in the PDF</label></td></tr>
				<tr><th><label for="pp-shop">Business name</label></th><td><input id="pp-shop" name="shop" maxlength="80" class="regular-text" value="<?php echo esc_attr( $o['shop'] ); ?>"></td></tr>
				<tr><th><label for="pp-contact">Contact line</label></th><td><input id="pp-contact" name="contact" maxlength="120" class="regular-text" value="<?php echo esc_attr( $o['contact'] ); ?>"></td></tr>
				<tr><th><label for="pp-terms">Terms (optional)</label></th><td><textarea id="pp-terms" name="terms" maxlength="600" rows="3" class="large-text"><?php echo esc_textarea( $o['terms'] ); ?></textarea></td></tr>
				<tr><th><label for="pp-licence">Pro licence key (optional)</label></th><td><input id="pp-licence" name="licence" maxlength="80" class="regular-text" autocomplete="off" value="<?php echo esc_attr( $o['licence'] ); ?>"> <span class="description">Leave empty for the free service. <a href="https://renderpress.dev/woocommerce-wholesale-price-list" target="_blank" rel="noopener">Pro</a> takes up to 1,500 products per file.</span></td></tr>
				<tr><th>Online service</th><td><label><input type="checkbox" name="consent" value="1" <?php checked( $o['consent'], '1' ); ?> required>
					Send my product names, options, SKUs, categories, prices and (if ticked) photo thumbnails, plus the fields above, to renderpress.dev to make the file.</label>
					<p class="description">No customer or order data is sent, and the file is not kept. <a href="https://renderpress.dev/terms" target="_blank" rel="noopener">Terms</a> · <a href="https://renderpress.dev/privacy" target="_blank" rel="noopener">Privacy</a></p></td></tr>
			</table>
			<p>
				<button class="button button-primary" name="format" value="pdf">Download PDF price list</button>
				<button class="button" name="format" value="xlsx">Download Excel order form</button>
			</p>
		</form>
		<p class="description">The free service takes up to 200 products and 1,500 variations per file (Pro: 1,500 products and 12,000 variations). For a bigger catalog, make one file per category. Questions: harold@renderpress.dev</p>
	</div>
	<?php
}

/** One CSV row per simple product or variation, in the column names the service reads. */
function packprice_csv( $category, $photos = false, $pro = false ) {
	$args = array( 'status' => 'publish', 'limit' => 1501, 'orderby' => 'title', 'order' => 'ASC' );
	if ( '' !== $category ) {
		$args['category'] = array( $category );
	}
	$csv  = packprice_csv_line( array( 'Handle', 'Title', 'Type', 'Option', 'SKU', 'Price', 'Image data' ) );
	$rows = 0;
	// The service takes 4 MB per file (Pro: 16 MB); products past this much picture data are listed without a photo.
	$image_budget = $pro ? 14000000 : 3000000;
	foreach ( wc_get_products( $args ) as $product ) {
		if ( $product->get_post_password() || $product->is_type( array( 'grouped', 'external' ) ) ) {
			continue;
		}
		$terms = get_the_terms( $product->get_id(), 'product_cat' );
		$type  = is_array( $terms ) ? $terms[0]->name : '';
		$items = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_children() ) ) : array( $product );
		$image = $photos ? packprice_thumbnail( $product->get_image_id() ) : '';
		if ( strlen( $image ) > $image_budget ) {
			$image = '';
		}
		foreach ( $items as $item ) {
			$price = $item->get_regular_price();
			$price = '' === $price ? $item->get_price() : $price;
			if ( '' === $price || 'publish' !== $item->get_status() ) {
				continue;
			}
			$option = $item->is_type( 'variation' ) ? wc_get_formatted_variation( $item, true, false ) : '';
			$fields = array( $product->get_id(), $product->get_name(), $type, $option, $item->get_sku(), wc_format_decimal( $price ) );
			$fields = array_map( 'packprice_text', $fields );
			// One copy of the picture per product is enough.
			$fields[]      = $image;
			$image_budget -= strlen( $image );
			$csv          .= packprice_csv_line( $fields );
			$image         = '';
			if ( ++$rows > 1500 ) {
				break 2;
			}
		}
	}
	return array( $csv, $rows );
}

/** The product's thumbnail as a data: URI, read from this site's uploads folder. Empty if there is no small local copy. */
function packprice_thumbnail( $id ) {
	if ( ! $id ) {
		return '';
	}
	$size = image_get_intermediate_size( $id, 'thumbnail' );
	if ( $size && ! empty( $size['path'] ) ) {
		$uploads = wp_get_upload_dir();
		$file    = trailingslashit( $uploads['basedir'] ) . $size['path'];
	} else {
		// Images smaller than the thumbnail size have no resized copy.
		$file = get_attached_file( $id );
	}
	if ( ! $file || ! is_readable( $file ) || filesize( $file ) > 55000 ) {
		return '';
	}
	$type = wp_check_filetype( $file );
	if ( ! in_array( $type['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return '';
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
	return 'data:' . $type['type'] . ';base64,' . base64_encode( file_get_contents( $file ) );
}

/** Every field quoted, quotes doubled. */
function packprice_csv_line( $fields ) {
	return '"' . implode( '","', str_replace( '"', '""', $fields ) ) . "\"\n";
}

function packprice_text( $value ) {
	return html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' );
}

function packprice_fail( $message ) {
	set_transient( 'packprice_error_' . get_current_user_id(), $message, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=' . PACKPRICE_SLUG ) );
	exit;
}

function packprice_make() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'packprice_make' );

	$o = array();
	foreach ( array( 'consent', 'discount', 'paper', 'shop', 'contact', 'category', 'photos', 'licence' ) as $key ) {
		$o[ $key ] = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}
	$o['terms']    = isset( $_POST['terms'] ) ? sanitize_textarea_field( wp_unslash( $_POST['terms'] ) ) : '';
	$o['discount'] = (string) min( 95, max( 0, (float) $o['discount'] ) );
	$format        = isset( $_POST['format'] ) && 'xlsx' === $_POST['format'] ? 'xlsx' : 'pdf';
	update_option( 'packprice_settings', $o, false );

	if ( '1' !== $o['consent'] ) {
		packprice_fail( 'Tick the "Online service" box to allow the product data to be sent.' );
	}
	list( $csv, $rows ) = packprice_csv( $o['category'], 'pdf' === $format && '1' === $o['photos'], '' !== $o['licence'] );
	if ( ! $rows ) {
		packprice_fail( 'No published products with a price were found.' );
	}

	$query    = array(
		'client'   => 'wc',
		'format'   => $format,
		'currency' => get_woocommerce_currency(),
		'discount' => $o['discount'],
		'paper'    => $o['paper'],
		'shop'     => $o['shop'],
		'contact'  => $o['contact'],
		'terms'    => $o['terms'],
	);
	$headers = array( 'Content-Type' => 'text/csv' );
	if ( '' !== $o['licence'] ) {
		$headers['X-Packprice-Key'] = $o['licence'];
	}
	$response = wp_remote_post(
		PACKPRICE_SERVICE . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ),
		array( 'timeout' => 200, 'headers' => $headers, 'body' => $csv )
	);
	if ( is_wp_error( $response ) ) {
		packprice_fail( 'Could not reach the service: ' . $response->get_error_message() );
	}
	$body = wp_remote_retrieve_body( $response );
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
		$json = json_decode( $body, true );
		packprice_fail( 'The service said: ' . ( isset( $json['error'] ) ? sanitize_text_field( $json['error'] ) : 'request failed' ) );
	}
	// Only pass on what was asked for.
	if ( 0 !== strpos( $body, 'pdf' === $format ? '%PDF' : 'PK' ) ) {
		packprice_fail( 'The service returned an unexpected response.' );
	}

	nocache_headers();
	header( 'Content-Type: ' . ( 'pdf' === $format ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' ) );
	header( 'Content-Disposition: attachment; filename="' . ( 'pdf' === $format ? 'price-list.pdf' : 'order-form.xlsx' ) . '"' );
	header( 'Content-Length: ' . strlen( $body ) );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary file download.
	exit;
}
