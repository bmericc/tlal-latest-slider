<?php
/** Admin settings for the automatic homepage slider. */
defined( 'ABSPATH' ) || exit;

function tlal_slider_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : [];
	$category = isset( $input['category'] ) && is_string( $input['category'] ) ? sanitize_title( $input['category'] ) : '';
	if ( $category && ! get_term_by( 'slug', $category, 'category' ) ) {
		$category = '';
	}
	return [
		'category' => $category,
		'order'    => isset( $input['order'] ) && in_array( $input['order'], [ 'asc', 'desc' ], true ) ? $input['order'] : 'asc',
	];
}

function tlal_slider_get_settings() {
	return tlal_slider_sanitize_settings( get_option( 'tlal_slider_settings', [] ) );
}

function tlal_slider_register_settings() {
	register_setting( 'tlal_slider_settings', 'tlal_slider_settings', [
		'type'              => 'array',
		'sanitize_callback' => 'tlal_slider_sanitize_settings',
		'default'           => [ 'category' => '', 'order' => 'asc' ],
	] );
}
add_action( 'admin_init', 'tlal_slider_register_settings' );

function tlal_slider_settings_menu() {
	add_options_page( 'TLAL Slider', 'TLAL Slider', 'manage_options', 'tlal-slider', 'tlal_slider_settings_page' );
}
add_action( 'admin_menu', 'tlal_slider_settings_menu' );

function tlal_slider_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = tlal_slider_get_settings();
	$categories = get_categories( [ 'hide_empty' => false ] );
	?>
	<div class="wrap">
		<h1>TLAL Slider</h1>
		<p><?php esc_html_e( 'These settings apply to the automatic homepage slider in GeneratePress and Twenty Twenty. Shortcode settings are configured separately.', 'tlal-latest-slider' ); ?></p>
		<?php settings_errors( 'tlal_slider_settings' ); ?>
		<form action="options.php" method="post">
			<?php settings_fields( 'tlal_slider_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="tlal-slider-category"><?php esc_html_e( 'Category', 'tlal-latest-slider' ); ?></label></th>
					<td>
						<select id="tlal-slider-category" name="tlal_slider_settings[category]" aria-describedby="tlal-slider-category-help">
							<option value=""><?php esc_html_e( 'All categories', 'tlal-latest-slider' ); ?></option>
							<?php foreach ( $categories as $category ) : ?>
								<option value="<?php echo esc_attr( $category->slug ); ?>" <?php selected( $settings['category'], $category->slug ); ?>><?php echo esc_html( $category->name ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description" id="tlal-slider-category-help"><?php esc_html_e( 'Only posts with a featured image in the selected category (including child categories) are shown.', 'tlal-latest-slider' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="tlal-slider-order"><?php esc_html_e( 'Display order', 'tlal-latest-slider' ); ?></label></th>
					<td>
						<select id="tlal-slider-order" name="tlal_slider_settings[order]" aria-describedby="tlal-slider-order-help">
							<option value="desc" <?php selected( $settings['order'], 'desc' ); ?>><?php esc_html_e( 'Newest to oldest', 'tlal-latest-slider' ); ?></option>
							<option value="asc" <?php selected( $settings['order'], 'asc' ); ?>><?php esc_html_e( 'Oldest to newest', 'tlal-latest-slider' ); ?></option>
						</select>
						<p class="description" id="tlal-slider-order-help"><?php esc_html_e( 'The latest 5 posts from the selected category are selected; this option changes their display order by publication date. A slider filter defined in code can override these settings.', 'tlal-latest-slider' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
