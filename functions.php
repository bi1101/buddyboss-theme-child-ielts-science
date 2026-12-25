<?php
require_once __DIR__ . '/inc/virtual-checkout.php';

/** Load the child stylesheet for the site's theme-level WooCommerce overrides. */
function studyieltsvn_enqueue_child_styles() {
	$stylesheet = get_stylesheet_directory() . '/style.css';
	wp_enqueue_style(
		'studyieltsvn-child',
		get_stylesheet_uri(),
		array(),
		file_exists( $stylesheet ) ? (string) filemtime( $stylesheet ) : null
	);
}
add_action( 'wp_enqueue_scripts', 'studyieltsvn_enqueue_child_styles', 20 );

/** Let BuddyBoss choose families when the site enables custom typography. */
function studyieltsvn_enqueue_fonts() {
	if ( wp_style_is( 'ielts-science-shell-index-css' ) || apply_filters( 'ieltssci_is_shell_request', false ) ) {
		return;
	}
	if ( buddyboss_theme_get_option( 'custom_typography' ) ) {
		wp_dequeue_style( 'ieltssci-typography' );
	}
	wp_register_style( 'studyieltsvn-fonts', get_stylesheet_directory_uri() . '/assets/fonts/fonts.css', array(), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'studyieltsvn_enqueue_fonts', 1100 );
add_action( 'login_enqueue_scripts', 'studyieltsvn_enqueue_fonts', 1100 );

/** BuddyBoss prints unadjusted Dongle faces at priority 10. Keep its other fonts intact. */
function studyieltsvn_print_fonts() {
	if ( wp_style_is( 'studyieltsvn-fonts', 'registered' ) ) {
		wp_print_styles( array( 'studyieltsvn-fonts' ) );
	}
}
add_action( 'wp_head', 'studyieltsvn_print_fonts', 11 );
add_action( 'login_head', 'studyieltsvn_print_fonts', 11 );

/** Update saved colors that still match the previous preset. */
function studyieltsvn_update_palette( array $preset ) {
	$previous_colors = array(
		'#1DB0F6' => '#FF0000',
		'#0A8CC8' => '#F10000',
		'#006891' => '#2C406C',
		'#004A67' => '#1D2747',
		'#8DDBFC' => '#FFE7E6',
		'#69DCFF' => '#03A9F4',
		'#79D31A' => '#009026',
		'#F78716' => '#FF5500',
		'#EF485D' => '#E41625',
	);
	$apply_colors = static function ( array $saved, array $defaults ) use ( &$apply_colors, $previous_colors ): array {
		foreach ( $defaults as $key => $color ) {
			$value = $saved[ $key ] ?? null;
			if ( is_array( $color ) && is_array( $value ) ) {
				$saved[ $key ] = $apply_colors( $value, $color );
			} elseif ( is_string( $color ) && is_string( $value ) ) {
				$previous = 'label_text_color' === $key ? '#FF0000' : ( $previous_colors[ $color ] ?? null );
				if ( $previous === strtoupper( $value ) ) {
					$saved[ $key ] = $color;
				}
			}
		}
		return $saved;
	};

	$options = get_option( 'buddyboss_theme_options', array() );
	if ( ! is_array( $options ) ) {
		return;
	}
	$updated = $apply_colors( $options, $preset );
	if ( $updated !== $options ) {
		if ( ! update_option( 'buddyboss_theme_options', $updated ) ) {
			return;
		}
		delete_transient( 'buddyboss_theme_compressed_custom_css' );
	}
	add_option( 'studyieltsvn_palette_updated', true, '', false );
}

/** Apply the bundled design and migrate existing palette and typography settings. */
function studyieltsvn_setup_design() {
	$installed = get_option( 'studyieltsvn_design_installed' );
	if ( $installed && get_option( 'studyieltsvn_palette_updated' ) && get_option( 'studyieltsvn_dongle_installed' ) ) {
		return;
	}

	$preset = json_decode( file_get_contents( get_stylesheet_directory() . '/config/buddyboss-preset.json' ), true );
	if ( ! is_array( $preset ) || ! post_type_exists( 'buddyboss_fonts' ) ) {
		return;
	}
	if ( $installed && ! get_option( 'studyieltsvn_palette_updated' ) ) {
		studyieltsvn_update_palette( $preset );
	}

	$families = array(
		'Dongle' => array(
			300 => 'dongle/Dongle-Light.woff2',
			400 => 'dongle/Dongle-Regular.woff2',
			700 => 'dongle/Dongle-Bold.woff2',
		),
	);
	foreach ( $families as $family => $files ) {
		$existing = get_posts( array(
			'post_type'      => 'buddyboss_fonts',
			'post_status'    => 'publish',
			'title'          => $family,
			'posts_per_page' => 1,
		) );
		if ( $existing ) {
			continue;
		}
		$faces = array();
		foreach ( $files as $weight => $file ) {
			$faces[] = array(
				'font_weight' => (string) $weight,
				'font_style'  => 'normal',
				pathinfo( $file, PATHINFO_EXTENSION ) => array(
					'url' => get_stylesheet_directory_uri() . '/assets/fonts/' . $file,
				),
			);
		}
		$font_id = wp_insert_post( array(
			'post_type'   => 'buddyboss_fonts',
			'post_status' => 'publish',
			'post_title'  => $family,
			'meta_input'  => array( 'buddyboss_font_face' => $faces ),
		), true );
		if ( is_wp_error( $font_id ) ) {
			return;
		}
	}

	$options = get_option( 'buddyboss_theme_options', array() );
	if ( $installed ) {
		// Keep existing sizes, weights, colours and unrelated user settings.
		$preset = array_filter( $preset, static fn( $value ) => isset( $value['font-family'] ) );
		foreach ( $preset as $key => $font ) {
			$preset[ $key ] = array_intersect_key( $font, array_flip( array( 'font-family', 'google' ) ) );
		}
		$preset['custom_typography'] = '1';
	}
	add_option( 'studyieltsvn_design_options_backup', $options, '', false );
	update_option( 'buddyboss_theme_options', array_replace_recursive( $options, $preset ) );
	delete_transient( 'buddyboss_theme_compressed_custom_css' );
	add_option( 'studyieltsvn_dongle_installed', true, '', false );
	add_option( 'studyieltsvn_design_installed', true, '', false );
	add_option( 'studyieltsvn_palette_updated', true, '', false );
}
// Run after BuddyBoss registers its Custom Fonts post type, including existing child-theme installs.
add_action( 'init', 'studyieltsvn_setup_design', 20 );

/**
 * Keep BuddyBoss's site chrome from styling the React shell.
 *
 * @return void
 */
function studyieltsvn_dequeue_shell_theme_assets() {
	if ( ! apply_filters( 'ieltssci_is_shell_request', false ) ) {
		return;
	}

	// Redux prints its theme typography inline instead of enqueuing a stylesheet.
	$redux = class_exists( 'Redux' ) ? Redux::instance( 'buddyboss_theme_options' ) : null;
	if ( isset( $redux->output_class ) ) {
		remove_action( 'wp_head', array( $redux->output_class, 'output_css' ), 150 );
	}

	foreach ( array(
		'bb_theme_block-buddypanel-style-css',
		'buddyboss-theme-buddypress',
		'buddyboss-theme-css',
		'buddyboss-theme-fonts',
		'buddyboss-theme-icons-map',
		'buddyboss-theme-icons',
		'buddyboss-theme-magnific-popup-css',
		'buddyboss-theme-select2-css',
		'buddyboss-theme-template',
		'buddyboss-theme-woocommerce',
		'buddyboss-theme-forums',
		'buddyboss-theme-plugins',
		'buddyboss_legacy',
		'redux-extendify-styles',
	) as $handle ) {
		wp_dequeue_style( $handle );
	}

	foreach ( array(
		'buddyboss-theme-cookie-js',
		'boss-menu-js',
		'boss-fitvids-js',
		'boss-slick-js',
		'boss-panelslider-js',
		'boss-sticky-js',
		'boss-jssocials-js',
		'buddyboss-theme-main-js',
		'boss-validate-js',
		'bp-nouveau-magnific-popup',
		'select2-js',
		'progressbar-js',
		'mousewheel-js',
		'buddyboss-theme-woocommerce-js',
	) as $handle ) {
		wp_dequeue_script( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'studyieltsvn_dequeue_shell_theme_assets', 999 );
