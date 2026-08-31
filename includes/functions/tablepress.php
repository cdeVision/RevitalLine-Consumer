<?php
///////////////////////////////////////////////////////
// Populate ACF select field options with TablePress tables

function acf_populate_tablepress_ids( $field ) {
	if ( ! class_exists( 'TablePress' ) || ! isset( TablePress::$model_table ) ) {
		return $field;
	}

	$choices = [];
	$table_ids = TablePress::$model_table->load_all( false, false );

	foreach ( $table_ids as $table_id ) {
		$table = TablePress::$model_table->load( $table_id, false, false );
		if ( is_wp_error( $table ) ) {
			continue;
		}

		$name = ! empty( $table['name'] ) ? $table['name'] : $table_id;
		$choices[ $table_id ] = $name . ' (ID: ' . $table_id . ')';
	}

	$field['choices'] = $choices;

	return $field;
}
add_filter( 'acf/load_field/name=tablepress_table', 'acf_populate_tablepress_ids' );

///////////////////////////////////////////////////////

?>
