<?php
/** Run with wp eval-file tests/typography.php on a local BuddyBoss site. */
global $buddyboss_theme_options;
$original = $buddyboss_theme_options;
try {
	wp_enqueue_style( 'ieltssci-typography', '/typography.css' );
	$buddyboss_theme_options['custom_typography'] = '0';
	studyieltsvn_enqueue_fonts();
	if ( ! wp_style_is( 'ieltssci-typography' ) ) {
		throw new RuntimeException( 'Keep LMS defaults without custom typography.' );
	}

	$buddyboss_theme_options['custom_typography'] = '1';
	studyieltsvn_enqueue_fonts();
	if ( wp_style_is( 'ieltssci-typography' ) ) {
		throw new RuntimeException( 'LMS CSS overrides BuddyBoss font choices.' );
	}

	ob_start();
	studyieltsvn_print_fonts();
	$html = ob_get_clean();
	if ( false === strpos( $html, 'assets/fonts/fonts.css' ) || has_action( 'wp_head', 'studyieltsvn_print_fonts' ) <= 10 ) {
		throw new RuntimeException( 'Adjusted Dongle must follow BuddyBoss custom fonts.' );
	}

	wp_enqueue_style( 'ielts-science-shell-index-css', '/shell.css' );
	wp_enqueue_style( 'ieltssci-typography', '/typography.css' );
	studyieltsvn_enqueue_fonts();
	if ( ! wp_style_is( 'ieltssci-typography' ) ) {
		throw new RuntimeException( 'Do not change Shell styles.' );
	}
} finally {
	$buddyboss_theme_options = $original;
}
echo "PASS: BuddyBoss controls native typography without changing Shell styles.\n";
