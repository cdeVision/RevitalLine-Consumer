<?php
/**
 * Parts Order Block Template.
 *
 * Lists every part of one product line in a single form. The form posts to
 * cdev_add_parts_to_cart() in includes/functions/woocommerce.php, so ordering
 * works without JavaScript; parts-order.js adds the steppers, the live order
 * box and the larger-image pop-up.
 *
 * @param   array $block The block settings and attributes.
 * @param   string $content The block inner HTML (empty).
 * @param   bool $is_preview True during backend preview render.
 * @param   int $post_id The post ID the block is rendering content against.
 * @param   array $context The context provided to the block by the post or it's parent block.
 */

// Get the preview image if it exists
if (display_preview_image()) {
    return;
}

if (!function_exists('wc_get_products')) {
    return;
}

// Get Vars
$line_id = (int) get_field('product_line');
$line = $line_id ? get_term($line_id, 'product_cat') : null;
$order_note = get_field('order_note');

if (!$line || is_wp_error($line)) {
    if ($is_preview) {
        echo '<p>Choose a product line for this block.</p>';
    }
    return;
}

$groups = cdev_get_line_groups($line);
$finish = '';
foreach ($groups as $group) {
    foreach ($group['products'] as $product) {
        $finish = $finish ?: $product->get_attribute('finish');
    }
}
$line_label = implode(', ', array_filter(array($line->name, $finish)));
?>

<div class="parts-order <?php get_block_options('block_size_wide'); ?>" <?php render_block_anchor(); ?>>

    <?php if (!$is_preview && function_exists('wc_print_notices') && WC()->session) { ?>
        <div class="woocommerce"><?php wc_print_notices(); ?></div>
    <?php } ?>

    <?php // Filled in by parts-order.js when parts on this page are already in the cart ?>
    <?php if (!$is_preview) { ?>
        <?php echo cdev_get_cart_parts_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <p class="parts-order__in-cart" hidden>
            <span><span class="parts-order__in-cart-count"></span> Quantities you add here are added to them.</span>
            <a class="arrow" href="<?php echo esc_url(wc_get_cart_url()); ?>">View cart</a>
        </p>
    <?php } ?>

    <form class="parts-order__form" method="post" action="" data-currency="<?php echo esc_attr(get_woocommerce_currency()); ?>">
        <input type="hidden" name="cdev_parts_line" value="<?php echo esc_attr($line->term_id); ?>">

        <div class="parts-order__parts">

            <nav class="parts-order__anchors" aria-label="Part types">
                <?php foreach ($groups as $group) { ?>
                    <a class="box down" href="#<?php echo esc_attr($group['anchor']); ?>"><?php echo esc_html($group['term']->name); ?></a>
                <?php } ?>
            </nav>

            <table class="parts-order__table">
                <thead>
                    <tr>
                        <th scope="col" class="zoom"><span class="screen-reader-text">View larger</span></th>
                        <th scope="col" class="thumb"><span class="screen-reader-text">Image</span></th>
                        <th scope="col" class="part">Part</th>
                        <th scope="col" class="sku">SKU</th>
                        <th scope="col" class="price">Price</th>
                        <th scope="col" class="qty">Qty</th>
                    </tr>
                </thead>
                <?php foreach ($groups as $group) { ?>
                <tbody id="<?php echo esc_attr($group['anchor']); ?>">
                    <tr class="group">
                        <th scope="rowgroup" colspan="6">
                            <span class="group__name"><?php echo esc_html($group['term']->name); ?></span>
                            <?php if ($group['term']->description) { ?>
                                <span class="group__note"><?php echo esc_html($group['term']->description); ?></span>
                            <?php } ?>
                        </th>
                    </tr>
                    <?php foreach ($group['products'] as $product) {
                        $name = $product->get_name();
                        $price = (float) wc_get_price_to_display($product);
                        $feet = (float) $product->get_attribute('length');
                        $note = array_filter(array(
                            $product->get_attribute('finish'),
                            $feet ? html_entity_decode(wp_strip_all_tags(wc_price($price / $feet))) . '/ft' : '',
                        ));
                        $image_id = $product->get_image_id();
                        $image_full = $image_id ? wp_get_attachment_image_url($image_id, 'full') : '';
                        $input_id = 'part-' . $product->get_id();
                        ?>
                    <tr class="part-row" data-id="<?php echo esc_attr($product->get_id()); ?>" data-name="<?php echo esc_attr($name); ?>" data-price="<?php echo esc_attr($price); ?>">
                        <td class="zoom">
                            <?php if ($image_full) { ?>
                            <a class="parts-order__zoom" href="<?php echo esc_url($image_full); ?>" aria-label="<?php echo esc_attr('View larger image of ' . $name); ?>"><i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i></a>
                            <?php } ?>
                        </td>
                        <td class="thumb">
                            <?php if ($image_full) { ?>
                            <a class="parts-order__zoom-image" href="<?php echo esc_url($image_full); ?>" tabindex="-1" aria-hidden="true"><?php echo wp_get_attachment_image($image_id, 'cdev_callout', false, array('alt' => '', 'sizes' => '96px')); ?></a>
                            <?php } ?>
                        </td>
                        <th scope="row" class="part">
                            <span class="part__name"><?php echo esc_html($name); ?></span>
                            <span class="part__note"><?php echo esc_html(implode(' · ', $note)); ?></span>
                            <span class="part__in-cart" hidden></span>
                        </th>
                        <td class="sku"><?php echo esc_html($product->get_sku()); ?></td>
                        <td class="price"><?php echo wp_kses_post(wc_price($price)); ?></td>
                        <td class="qty">
                            <div class="qty-stepper">
                                <button type="button" class="qty-stepper__btn" data-step="-1" aria-label="<?php echo esc_attr('Remove one ' . $name); ?>">&minus;</button>
                                <input type="number" id="<?php echo esc_attr($input_id); ?>" name="parts[<?php echo esc_attr($product->get_id()); ?>]" value="0" min="0" max="<?php echo esc_attr(CDEV_MAX_PART_QTY); ?>" step="1" inputmode="numeric" autocomplete="off" aria-label="<?php echo esc_attr($name . ' quantity'); ?>">
                                <button type="button" class="qty-stepper__btn" data-step="1" aria-label="<?php echo esc_attr('Add one ' . $name); ?>">+</button>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
                <?php } ?>
            </table>

        </div>

        <aside class="parts-order__summary order-box" aria-label="Your order">
            <h2 class="order-box__title">Your Order</h2>
            <div class="order-box__body">
                <p class="order-box__line"><?php echo esc_html($line_label); ?></p>
                <p class="order-box__empty">Enter a quantity for each part you need.</p>
                <ul class="order-box__lines"></ul>
                <p class="order-box__total" aria-live="polite"><span>Total</span> <span class="amount"><?php echo wp_kses_post(wc_price(0)); ?></span></p>
                <button type="<?php echo $is_preview ? 'button' : 'submit'; ?>" class="order-box__button">Add all to cart</button>
                <?php if ($order_note) { ?>
                    <p class="order-box__note"><?php echo esc_html($order_note); ?></p>
                <?php } ?>
            </div>
        </aside>
    </form>

    <dialog class="parts-order__dialog" aria-labelledby="parts-order-dialog-title">
        <div class="parts-order__dialog-head">
            <h2 class="h5" id="parts-order-dialog-title"></h2>
            <button type="button" class="parts-order__dialog-close" aria-label="Close"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <div class="parts-order__dialog-image"><img src="data:," alt=""></div>
    </dialog>

</div>
