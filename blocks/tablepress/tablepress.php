<?php
/**
 * TablePress Block Template.
 *
 * @param   array $block The block settings and attributes.
 * @param   string $content The block inner HTML (empty).
 * @param   bool $is_preview True during backend preview render.
 * @param   int $post_id The post ID the block is rendering content against.
 *          This is either the post ID currently being displayed inside a query loop,
 *          or the post ID of the post hosting this block.
 * @param   array $context The context provided to the block by the post or it's parent block.
 */

// Get the preview image if it exists
if (display_preview_image()) {
    return;
}

// Get Vars
$table_id = get_field('tablepress_table');

$headline = get_field('headline'); // Optional - hidden when empty
$text = get_field('text'); // Optional - hidden when empty

$highlight_column = get_field('highlight_column');
if ($highlight_column === null || $highlight_column === '') {
    $highlight_column = 2;
}
$highlight_column = (int) $highlight_column;

$highlight_class = '';
if ($highlight_column > 0) {
    $highlight_class = 'tp-highlight-col-' . $highlight_column;
}

$block_size = get_field('block_size');
?>

<div class="tablepress-block <?php echo esc_attr($highlight_class); ?> <?php get_block_options(); ?>" <?php render_block_anchor(); ?>>

    <?php // full size limit content to wide container
    if ( $block_size == 'block_size_full' ) { ?>
    <div class="inner_alignwide">
    <?php } ?>

    <?php if ($headline) { ?>
        <h4><?php echo esc_html($headline); ?></h4>
    <?php } ?>

    <?php if ($text) { ?>
        <div class="tablepress-block-text">
            <?php echo wp_kses_post($text); ?>
        </div>
    <?php } ?>

    <?php if ($table_id && shortcode_exists('table')) { ?>

        <?php echo do_shortcode('[table id=' . (int) $table_id . ' /]'); ?>

    <?php } else { ?>

        <?php // Placeholder table so a freshly inserted block (or a site without
        // TablePress active) still shows a designed preview ?>
        <table class="tablepress">
            <thead>
                <tr>
                    <th class="column-1">Capability</th>
                    <th class="column-2">Column A</th>
                    <th class="column-3">Column B</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (range(1, 3) as $i) { ?>
                <tr>
                    <td class="column-1">Placeholder row <?php echo esc_html($i); ?> &mdash; select a table in the block settings</td>
                    <td class="column-2">Yes</td>
                    <td class="column-3">No</td>
                </tr>
                <?php } ?>
            </tbody>
        </table>

    <?php } ?>

    <?php if ( $block_size == 'block_size_full' ) { // end full size limit content to wide container ?>
    </div>
    <?php } ?>

</div>
