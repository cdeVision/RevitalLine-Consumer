<?php
/**
 * Columns Two Flexible Block Template.
 *
 * @param   array $block The block settings and attributes.
 * @param   string $content The block inner HTML (empty).
 * @param   bool $is_preview True during backend preview render.
 * @param   int $post_id The post ID the block is rendering content against.
 *          This is either the post ID currently being displayed inside a query loop,
 *          or the post ID of the post hosting this block.
 * @param   array $context The context provided to the block by the post or its parent block.
 */

// Get the preview image if it exists
if (display_preview_image()) {
    return;
}
?>

<div class="columns-two-flexible-block <?php get_block_options(); ?>" <?php render_block_anchor(); ?>>

    <?php
    // templateLock "insert": always two columns, but they can be swapped
    echo '<InnerBlocks 
        template=\'[["cdev/columns-two-flexible-item"],["cdev/columns-two-flexible-item"]]\'
        allowedBlocks=\'["cdev/columns-two-flexible-item"]\'
        templateLock="insert"
    />';
    ?>

</div>
