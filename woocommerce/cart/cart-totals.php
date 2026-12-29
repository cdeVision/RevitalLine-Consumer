<?php
/**
 * Cart totals
 *
 * Theme copy: shipping and tax are always "Calculated at checkout", so the
 * total shown here is an estimate without them.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 2.3.6
 */

defined( 'ABSPATH' ) || exit;

$cart  = WC()->cart;
$count = $cart->get_cart_contents_count();
$total = (float) $cart->get_total( 'edit' ) - (float) $cart->get_total_tax();
?>
<div class="cart_totals">

	<?php do_action( 'woocommerce_before_cart_totals' ); ?>

	<div class="cart-totals-box">
	<h2><?php esc_html_e( 'Cart totals', 'woocommerce' ); ?></h2>

	<div class="cart-totals-box__body">
	<p class="cart-totals-box__count"><?php echo esc_html( sprintf( _n( '%s item', '%s items', $count, 'woocommerce' ), number_format_i18n( $count ) ) ); ?></p>

	<table cellspacing="0" class="shop_table">

		<tr class="cart-subtotal">
			<th scope="row"><?php esc_html_e( 'Subtotal', 'woocommerce' ); ?></th>
			<td><?php wc_cart_totals_subtotal_html(); ?></td>
		</tr>

		<?php foreach ( $cart->get_coupons() as $code => $coupon ) : ?>
			<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
				<th scope="row"><?php wc_cart_totals_coupon_label( $coupon ); ?></th>
				<td><?php wc_cart_totals_coupon_html( $coupon ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php foreach ( $cart->get_fees() as $fee ) : ?>
			<tr class="fee">
				<th scope="row"><?php echo esc_html( $fee->name ); ?></th>
				<td><?php wc_cart_totals_fee_html( $fee ); ?></td>
			</tr>
		<?php endforeach; ?>

		<tr class="shipping">
			<th scope="row"><?php esc_html_e( 'Shipping', 'woocommerce' ); ?></th>
			<td>Calculated at checkout</td>
		</tr>

		<tr class="tax-total">
			<th scope="row">Estimated tax</th>
			<td>Calculated at checkout</td>
		</tr>

		<?php do_action( 'woocommerce_cart_totals_before_order_total' ); ?>

		<tr class="order-total">
			<th scope="row">Estimated total</th>
			<td><?php echo wp_kses_post( wc_price( $total ) ); ?></td>
		</tr>

		<?php do_action( 'woocommerce_cart_totals_after_order_total' ); ?>

	</table>

	<div class="wc-proceed-to-checkout">
		<?php do_action( 'woocommerce_proceed_to_checkout' ); ?>
	</div>

	<p class="cart-totals-box__note">Everything ships straight to your door.</p>
	</div>
	</div>

	<?php do_action( 'woocommerce_after_cart_totals' ); ?>

</div>
