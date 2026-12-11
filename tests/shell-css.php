<?php
/** Run with wp eval-file tests/shell-css.php on a local BuddyBoss site. */
$redux_output = Redux::instance( 'buddyboss_theme_options' )->output_class;
$callback     = array( $redux_output, 'output_css' );

add_filter( 'ieltssci_is_shell_request', '__return_false', PHP_INT_MAX );
studyieltsvn_dequeue_shell_theme_assets();
remove_filter( 'ieltssci_is_shell_request', '__return_false', PHP_INT_MAX );
if ( 150 !== has_action( 'wp_head', $callback ) ) {
	throw new RuntimeException( 'Native requests must keep the BuddyBoss Redux stylesheet.' );
}

add_filter( 'ieltssci_is_shell_request', '__return_true', PHP_INT_MAX );
studyieltsvn_dequeue_shell_theme_assets();
remove_filter( 'ieltssci_is_shell_request', '__return_true', PHP_INT_MAX );
if ( false !== has_action( 'wp_head', $callback ) ) {
	throw new RuntimeException( 'Shell requests must skip the BuddyBoss Redux stylesheet.' );
}

echo "PASS: Native requests keep the Redux stylesheet and Shell requests skip it.\n";
