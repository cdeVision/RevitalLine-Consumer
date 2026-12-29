<?php

/////////////////////////////////////////////////
// Woocommerce


// Woocommerce - Add theme support
function my_theme_add_woocommerce_support() {
	add_theme_support('woocommerce');
}
add_action('after_setup_theme', 'my_theme_add_woocommerce_support');


// Woocommerce - Force to use WooCommerce's archive-product.php
add_filter('template_include', function($template) {
	if (is_shop()) {
			// Use WooCommerce's archive-product.php
			$shop_template = locate_template('woocommerce/archive-product.php');
			if ($shop_template) {
					return $shop_template;
			}
	}
	return $template;
});

// Woocommerce - Force to use WooCommerce's single-product.php
add_filter('template_include', function($template) {
  if (is_singular('product')) {
      $custom_template = locate_template('woocommerce/single-product-custom.php');
      if ($custom_template) {
          return $custom_template;
      }
  }
  return $template;
});


/////////////////////////////////////////////////
// Woocommerce - Product lines
//
// Each product line is a top-level product category (revitalline, revitalline-xl).
// Its sub-categories are the sections of the order table, and the page with the
// same slug as the category is where that line is ordered. There are no single
// product pages.

if ( ! defined( 'CDEV_MAX_PART_QTY' ) ) {
	define( 'CDEV_MAX_PART_QTY', 999 );
}

// Order page for a line (or one of its sections)
function cdev_get_line_url( $term ) {
	$parent = $term->parent ? get_term( $term->parent, 'product_cat' ) : $term;
	$page   = $parent && ! is_wp_error( $parent ) ? get_page_by_path( $parent->slug ) : null;
	if ( ! $page || 'publish' !== $page->post_status ) {
		return wc_get_page_permalink( 'shop' );
	}
	$anchor = $term->parent ? '#' . cdev_get_group_anchor( $term, $parent ) : '';
	return get_permalink( $page ) . $anchor;
}

// revitalline-end-caps => end-caps
function cdev_get_group_anchor( $term, $line ) {
	return str_replace( $line->slug . '-', '', $term->slug );
}

// Sections of a line, each with its products in menu order
function cdev_get_line_groups( $line ) {
	$groups = array();
	$terms  = get_terms( array(
		'taxonomy'   => 'product_cat',
		'parent'     => $line->term_id,
		'hide_empty' => true,
	) );
	if ( is_wp_error( $terms ) ) {
		return $groups;
	}
	foreach ( $terms as $term ) {
		$products = wc_get_products( array(
			'status'   => 'publish',
			'category' => array( $term->slug ),
			'limit'    => -1,
			'orderby'  => 'menu_order',
			'order'    => 'ASC',
		) );
		$products = array_filter( $products, function ( $product ) {
			return $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock();
		} );
		if ( $products ) {
			$groups[] = array(
				'term'     => $term,
				'anchor'   => cdev_get_group_anchor( $term, $line ),
				'products' => $products,
			);
		}
	}
	return $groups;
}

// Lines a product belongs to
function cdev_get_product_lines( $product_id ) {
	$lines = array();
	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return $lines;
	}
	foreach ( $terms as $term ) {
		$line = $term->parent ? get_term( $term->parent, 'product_cat' ) : $term;
		if ( $line && ! is_wp_error( $line ) ) {
			$lines[ $line->term_id ] = $line;
		}
	}
	ksort( $lines );
	return $lines;
}

// "RevitalLine Standard, Brite White"
function cdev_get_product_line_label( $product ) {
	$names = wp_list_pluck( cdev_get_product_lines( $product->get_id() ), 'name' );
	return implode( ', ', array_filter( array( implode( ' and ', $names ), $product->get_attribute( 'finish' ) ) ) );
}

// Order-page link for a product, down to its section of the table
function cdev_get_product_order_url( $product_id ) {
	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return wc_get_page_permalink( 'shop' );
	}
	usort( $terms, function ( $a, $b ) {
		return array( ! $a->parent, $a->term_id ) <=> array( ! $b->parent, $b->term_id );
	} );
	return cdev_get_line_url( $terms[0] );
}

// Send product and product category addresses to the order pages
add_action( 'template_redirect', function () {
	if ( is_singular( 'product' ) && ! is_preview() ) {
		wp_safe_redirect( cdev_get_product_order_url( get_queried_object_id() ), 301 );
		exit;
	}
	if ( is_product_category() ) {
		wp_safe_redirect( cdev_get_line_url( get_queried_object() ), 301 );
		exit;
	}
} );


/////////////////////////////////////////////////
// Woocommerce - Add all parts to the cart (blocks/parts-order)
//
// No nonce, the same as WooCommerce's own add to cart: it only changes the
// visitor's cart, and a nonce would fail on cached pages.

add_action( 'wp_loaded', 'cdev_add_parts_to_cart', 20 );
function cdev_add_parts_to_cart() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if ( empty( $_POST['cdev_parts_line'] ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}

	$line  = get_term( absint( $_POST['cdev_parts_line'] ), 'product_cat' );
	$parts = isset( $_POST['parts'] ) && is_array( $_POST['parts'] ) ? wp_unslash( $_POST['parts'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	// phpcs:enable
	if ( ! $line || is_wp_error( $line ) || $line->parent ) {
		return;
	}

	$added = 0;
	foreach ( $parts as $product_id => $qty ) {
		$product_id = absint( $product_id );
		$qty        = is_scalar( $qty ) ? min( max( (int) $qty, 0 ), CDEV_MAX_PART_QTY ) : 0;
		if ( ! $product_id || ! $qty || ! array_key_exists( $line->term_id, cdev_get_product_lines( $product_id ) ) ) {
			continue;
		}
		// Adds its own error notice when a part can't be bought
		if ( WC()->cart->add_to_cart( $product_id, $qty ) ) {
			$added += $qty;
		}
	}

	if ( ! $added ) {
		// A first-time visitor has no session yet, and the message would be lost
		if ( WC()->session && ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		if ( ! wc_notice_count( 'error' ) ) {
			wc_add_notice( 'Enter a quantity for at least one part, then add your order to the cart.', 'error' );
		}
		wp_safe_redirect( cdev_get_line_url( $line ) );
		exit;
	}

	wc_add_notice( sprintf(
		'<a href="%1$s" class="continue">Continue shopping</a> <span>%2$s</span>',
		esc_url( cdev_get_line_url( $line ) ),
		esc_html( sprintf(
			1 === $added ? '%1$s %2$s part has been added to your cart.' : '%1$s %2$s parts have been added to your cart.',
			number_format_i18n( $added ),
			$line->name
		) )
	) );
	wp_safe_redirect( wc_get_cart_url() );
	exit;
}


/////////////////////////////////////////////////
// Woocommerce - Header account and cart links

function cdev_get_cart_count_html() {
	$count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return '<span class="shop-links__count" data-count="' . esc_attr( $count ) . '">' . esc_html( $count ) . '</span>';
}

// Quantity of each part in the cart, read by blocks/parts-order/parts-order.js
function cdev_get_cart_parts_html() {
	$parts = array();
	if ( function_exists( 'WC' ) && WC()->cart ) {
		foreach ( WC()->cart->get_cart() as $item ) {
			$parts[ $item['product_id'] ] = ( $parts[ $item['product_id'] ] ?? 0 ) + $item['quantity'];
		}
	}
	return '<span class="parts-order__cart-data" data-parts="' . esc_attr( wp_json_encode( (object) $parts ) ) . '" hidden></span>';
}

function cdev_header_shop_links() {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}
	?>
	<div class="shop-links">
		<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><i class="fa-solid fa-user" aria-hidden="true"></i> <span class="shop-links__label"><?php echo is_user_logged_in() ? 'My Account' : 'Sign In'; ?></span></a>
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><span class="shop-links__cart"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i><?php echo cdev_get_cart_count_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span> <span class="shop-links__label">Cart</span></a>
	</div>
	<?php
}

// Keep the counts right after cart updates and on cached pages
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$fragments['.shop-links__count']       = cdev_get_cart_count_html();
	$fragments['.parts-order__cart-data'] = cdev_get_cart_parts_html();
	return $fragments;
} );
add_action( 'wp_enqueue_scripts', function () {
	if ( wp_script_is( 'wc-cart-fragments', 'registered' ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		wp_enqueue_script( 'cdev-cart', get_template_directory_uri() . '/includes/js/cart.js', array( 'jquery' ), filemtime( get_template_directory() . '/includes/js/cart.js' ), true );
	}
}, 20 );


/////////////////////////////////////////////////
// Woocommerce - Cart page

// Whole product image (the default thumbnail is a square crop that cuts off the covers)
add_filter( 'woocommerce_cart_item_thumbnail', function ( $image, $cart_item ) {
	return $cart_item['data']->get_image( 'cdev_callout' );
}, 10, 2 );

add_filter( 'woocommerce_cart_item_permalink', function ( $url, $cart_item ) {
	return $url ? cdev_get_product_order_url( $cart_item['product_id'] ) : $url;
}, 10, 2 );

// Line, finish and SKU under the part name
add_action( 'woocommerce_after_cart_item_name', function ( $cart_item ) {
	$product = $cart_item['data'];
	echo '<span class="cart-item-note">' . esc_html( cdev_get_product_line_label( $product ) ) . '<br>SKU ' . esc_html( $product->get_sku() ) . '</span>';
} );

// Minus and plus buttons around the cart quantities (includes/js/cart.js)
add_action( 'woocommerce_before_quantity_input_field', function () {
	if ( is_cart() ) {
		echo '<button type="button" class="qty-step" data-step="-1" aria-label="Decrease quantity">&minus;</button>';
	}
} );
add_action( 'woocommerce_after_quantity_input_field', function () {
	if ( is_cart() ) {
		echo '<button type="button" class="qty-step" data-step="1" aria-label="Increase quantity">+</button>';
	}
} );

// Shipping and tax are worked out at checkout, so the cart total leaves them out
add_filter( 'woocommerce_cart_ready_to_calc_shipping', function ( $ready ) {
	return is_cart() ? false : $ready;
} );

// No cross-sells
remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );

// Assurances under the totals box
add_action( 'woocommerce_after_cart_totals', function () {
	$returns = get_page_by_path( 'refund_returns' );
	?>
	<ul class="cart-assurances">
		<li><i class="fa-solid fa-lock" aria-hidden="true"></i> Secure checkout</li>
		<li><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Visa, Mastercard, American Express and Discover accepted</li>
		<?php if ( $returns && 'publish' === $returns->post_status ) { ?>
			<li><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> <a href="<?php echo esc_url( get_permalink( $returns ) ); ?>">Return Policy</a></li>
		<?php } ?>
		<li><i class="fa-solid fa-envelope" aria-hidden="true"></i> <span>Questions? <a href="mailto:info@slantfinbaseboard.com">info@slantfinbaseboard.com</a></span></li>
	</ul>
	<?php
} );
