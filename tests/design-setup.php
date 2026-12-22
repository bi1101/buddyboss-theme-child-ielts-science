<?php
/** Run with `wp eval-file tests/design-setup.php` on a local, disposable BuddyBoss site. */
$option_names = array( 'buddyboss_theme_options', 'studyieltsvn_design_installed', 'studyieltsvn_design_options_backup', 'studyieltsvn_palette_updated', 'studyieltsvn_dongle_installed' );
$saved = array();
foreach ( $option_names as $name ) {
	$saved[ $name ] = get_option( $name );
}
$font_ids = get_posts( array( 'post_type' => 'buddyboss_fonts', 'posts_per_page' => -1, 'fields' => 'ids' ) );
$check = function ( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
};
try {
	delete_option( 'studyieltsvn_dongle_installed' );
	delete_option( 'studyieltsvn_palette_updated' );
	update_option( 'studyieltsvn_design_installed', true );
	update_option( 'buddyboss_theme_options', array(
		'boss_body_font_family' => array( 'font-family' => 'Linotte', 'font-size' => '19px', 'font-weight' => '500' ),
		'accent_color' => '#ff0000',
		'primary_button_background' => array( 'regular' => '#FF0000', 'hover' => '#123456' ),
		'secondary_button_background' => array( 'regular' => '#2C406C', 'hover' => '#1D2747' ),
		'error_notice_bg_color' => '#E41625',
		'custom_css' => '#FF0000',
	) );
	set_transient( 'buddyboss_theme_compressed_custom_css', array( 'css' => 'old' ) );
	studyieltsvn_setup_design();
	$options = get_option( 'buddyboss_theme_options' );
	$check( '#1DB0F6' === $options['accent_color'], 'Existing accent was not updated' );
	$check( array( 'regular' => '#1DB0F6', 'hover' => '#123456' ) === $options['primary_button_background'], 'Existing button colors were not selectively updated' );
	$check( array( 'regular' => '#006891', 'hover' => '#004A67' ) === $options['secondary_button_background'], 'Existing secondary button colors were not updated' );
	$check( '#EF485D' === $options['error_notice_bg_color'], 'Existing notice color was not updated' );
	$check( '#FF0000' === $options['custom_css'], 'Unrelated option was changed' );
	$check( false === get_transient( 'buddyboss_theme_compressed_custom_css' ), 'Stale CSS cache remains after migration' );
	$options['accent_color'] = '#FF0000';
	update_option( 'buddyboss_theme_options', $options );
	studyieltsvn_setup_design();
	$check( $options === get_option( 'buddyboss_theme_options' ), 'Migration overwrote a later edit' );

	$body = $options['boss_body_font_family'];
	$check( 'Dongle' === $body['font-family'] && '19px' === $body['font-size'] && '500' === $body['font-weight'], 'Body font migration failed' );
	$check( 'Dongle' === $options['boss_h1_font_options']['font-family'], 'Existing headings were not updated' );
	foreach ( $font_ids as $id ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
	}
	delete_option( 'studyieltsvn_design_installed' );
	delete_option( 'studyieltsvn_design_options_backup' );
	$original = array( 'logo_size' => 123, 'boss_body_font_family' => array( 'font-size' => '19px' ) );
	update_option( 'buddyboss_theme_options', $original );
	set_transient( 'buddyboss_theme_compressed_custom_css', array( 'css' => 'old' ) );
	studyieltsvn_setup_design();
	$options = get_option( 'buddyboss_theme_options' );
	$check( get_option( 'studyieltsvn_design_installed' ), 'Setup did not complete' );
	$check( '#FFFFFF' === $options['body_background'] && '#1DB0F6' === $options['accent_color'], 'Palette missing' );
	$check( 123 === $options['logo_size'] && '19px' === $options['boss_body_font_family']['font-size'], 'Unrelated settings changed' );
	$check( 'Dongle' === $options['boss_body_font_family']['font-family'], 'Body font missing' );
	$check( $original === get_option( 'studyieltsvn_design_options_backup' ), 'Backup differs' );
	$check( false === get_transient( 'buddyboss_theme_compressed_custom_css' ), 'Stale CSS cache remains' );
	$fonts = get_posts( array( 'post_type' => 'buddyboss_fonts', 'posts_per_page' => -1 ) );
	$check( 1 === count( $fonts ), 'Expected one font family' );
	foreach ( $fonts as $font ) {
		$faces = get_post_meta( $font->ID, 'buddyboss_font_face', true );
		$check( 3 === count( $faces ), 'Font weights missing' );
		foreach ( $faces as $face ) {
			$url = $face['woff2']['url'] ?? $face['ttf']['url'];
			$path = str_replace( get_stylesheet_directory_uri(), get_stylesheet_directory(), $url );
			$check( is_file( $path ), 'Bundled font file missing' );
		}
	}
	$options['accent_color'] = '#123456';
	update_option( 'buddyboss_theme_options', $options );
	studyieltsvn_setup_design();
	$check( $options === get_option( 'buddyboss_theme_options' ), 'Reactivation overwrote edits' );
	// A retry must reuse the existing native font records.
	delete_option( 'studyieltsvn_design_installed' );
	studyieltsvn_setup_design();
	$check( 1 === count( get_posts( array( 'post_type' => 'buddyboss_fonts' ) ) ), 'Duplicate font records' );
	echo "PASS: palette, fonts, backup, cache, preserved options, and repeated setup.\n";
} finally {
	foreach ( get_posts( array( 'post_type' => 'buddyboss_fonts', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $id ) {
		if ( ! in_array( $id, $font_ids, true ) ) {
			wp_delete_post( $id, true );
		}
	}
	foreach ( $font_ids as $id ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
	}
	foreach ( $saved as $name => $value ) {
		false === $value ? delete_option( $name ) : update_option( $name, $value );
	}
	delete_transient( 'buddyboss_theme_compressed_custom_css' );
}
