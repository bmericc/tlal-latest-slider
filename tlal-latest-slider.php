<?php
/**
 * Plugin Name:       TLAL Latest Posts Slider
 * Plugin URI:        https://github.com/bmericc/tlal-latest-slider
 * Description:       Lightweight single-slide (fade) slider of the latest blog posts, in the style of the Travelify featured slider. Shows automatically below the header on the homepage (GeneratePress and Twenty Twenty) and via the [tlal_slider] shortcode. No external libraries.
 * Version:           2.0.6
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Bahri Meriç Canlı
 * Author URI:        https://github.com/bmericc
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tlal-latest-slider
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

const TLAL_SLIDER_VERSION = '2.0.6';

require_once __DIR__ . '/settings.php';

/** Register bundled translations using the active WordPress locale. */
function tlal_slider_load_textdomain() {
	load_plugin_textdomain( 'tlal-latest-slider', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'tlal_slider_load_textdomain' );

/**
 * Render the slider markup.
 *
 * @param array $atts count, category (slug), autoplay (ms, 0 = off),
 *                    order (desc = newest first, asc = the latest N shown oldest to newest).
 */
function tlal_slider_render( $atts = [] ) {
	$a = shortcode_atts(
		[
			'count'    => 5,
			'category' => '',
			'autoplay' => 5000,
			'order'    => 'desc',
		],
		$atts,
		'tlal_slider'
	);

	$q = new WP_Query(
		[
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 20, (int) $a['count'] ) ),
			'category_name'       => sanitize_title( $a['category'] ),
			'meta_key'            => '_thumbnail_id', // only posts with a featured image.
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		]
	);

	if ( ! $q->have_posts() ) {
		return '';
	}

	// Always pick the latest N posts; 'asc' only reverses their display order.
	if ( 'asc' === strtolower( $a['order'] ) ) {
		$q->posts = array_reverse( $q->posts );
	}

	wp_enqueue_style( 'tlal-slider' );
	wp_enqueue_script( 'tlal-slider' );

	$total = count( $q->posts );
	$i     = 0;
	ob_start();
	?>
	<section class="tlal-slider" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Latest posts', 'tlal-latest-slider' ); ?>" data-autoplay="<?php echo (int) $a['autoplay']; ?>">
		<div class="tlal-slider__slides">
			<?php
			while ( $q->have_posts() ) :
				$q->the_post();
				$active  = 0 === $i;
				$excerpt = wp_trim_words( get_the_excerpt(), 28 );
				?>
				<div class="tlal-slide<?php echo $active ? ' is-active' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( sprintf( '%d / %d', $i + 1, $total ) ); ?>"<?php echo $active ? '' : ' aria-hidden="true" inert'; ?>>
					<a class="tlal-slide__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
						<?php
						the_post_thumbnail(
							'full',
							[
								'alt'           => the_title_attribute( [ 'echo' => false ] ),
								'loading'       => $active ? 'eager' : 'lazy',
								'fetchpriority' => $active ? 'high' : 'auto',
								'sizes'         => '(max-width: 1200px) 100vw, 1200px',
							]
						);
						?>
					</a>
					<div class="tlal-slide__text">
						<h2 class="tlal-slide__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<?php if ( $excerpt ) : ?>
							<p class="tlal-slide__excerpt"><?php echo esc_html( $excerpt ); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<?php
				$i++;
			endwhile;
			wp_reset_postdata();
			?>
		</div>
		<?php if ( $total > 1 ) : ?>
			<button type="button" class="tlal-slider__nav tlal-slider__nav--prev" aria-label="<?php esc_attr_e( 'Previous', 'tlal-latest-slider' ); ?>">&#10094;</button>
			<button type="button" class="tlal-slider__nav tlal-slider__nav--next" aria-label="<?php esc_attr_e( 'Next', 'tlal-latest-slider' ); ?>">&#10095;</button>
			<div class="tlal-slider__dots">
				<?php for ( $d = 0; $d < $total; $d++ ) : ?>
					<button type="button" class="tlal-slider__dot<?php echo 0 === $d ? ' is-active' : ''; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Go to slide %d', 'tlal-latest-slider' ), $d + 1 ) ); ?>"<?php echo 0 === $d ? ' aria-current="true"' : ''; ?>></button>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
}

add_shortcode( 'tlal_slider', 'tlal_slider_render' );

/**
 * Whether the automatic homepage slider should be printed on this request.
 * Only on page 1 of the front/home page, never on AMP requests.
 */
function tlal_slider_is_home_request() {
	if ( ! ( is_front_page() || is_home() ) || is_paged() ) {
		return false;
	}
	if ( function_exists( 'amp_is_request' ) && amp_is_request() ) {
		return false;
	}
	return true;
}

/**
 * Theme-specific insertion point. get_template() also supports child themes.
 */
function tlal_slider_home_hook() {
	$hooks = [
		'generatepress' => 'generate_after_header',
		'twentytwenty'  => 'get_template_part_template-parts/modal-menu',
	];
	return $hooks[ get_template() ] ?? '';
}

/**
 * Register assets, and enqueue them up front (CSS in <head>) wherever the
 * slider is known to appear. Enqueueing only from inside the render call
 * relies on WordPress printing "late" styles in the footer, which other
 * output-buffering plugins can drop for logged-out visitors.
 */
function tlal_slider_assets() {
	$base = plugin_dir_url( __FILE__ );
	wp_register_style( 'tlal-slider', $base . 'slider.css', [], TLAL_SLIDER_VERSION );
	wp_register_script( 'tlal-slider', $base . 'slider.js', [], TLAL_SLIDER_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );

	$post     = get_post();
	$has_code = is_singular() && $post && has_shortcode( $post->post_content, 'tlal_slider' );
	$hook     = tlal_slider_home_hook();
	$on_home  = $hook && false !== has_action( $hook, 'tlal_slider_home_output' ) && tlal_slider_is_home_request();

	if ( $has_code || $on_home ) {
		wp_enqueue_style( 'tlal-slider' );
		wp_enqueue_script( 'tlal-slider' );
	}
}
add_action( 'wp_enqueue_scripts', 'tlal_slider_assets' );

/**
 * Auto-insert below the header using the active theme's insertion point.
 * Twenty Twenty loads its menu modal immediately after closing the header.
 */
function tlal_slider_home_output() {
	if ( current_action() !== tlal_slider_home_hook() || ! tlal_slider_is_home_request() ) {
		return;
	}
	$settings = tlal_slider_get_settings();
	$atts = apply_filters( 'tlal_slider_home_atts', array_merge( [ 'count' => 5 ], $settings ) );
	$container = 'twentytwenty' === get_template() ? 'section-inner' : 'grid-container';
	echo '<div class="tlal-slider-wrap ' . esc_attr( $container ) . '">' . tlal_slider_render( $atts ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'generate_after_header', 'tlal_slider_home_output' );
add_action( 'get_template_part_template-parts/modal-menu', 'tlal_slider_home_output' );
