<?php
/**
 * Standalone WordPress integration test runner.
 *
 * Set PR_WP_PATH to a disposable WordPress installation, for example:
 * PR_WP_PATH=/tmp/wordpress php tests/run.php
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

$root = dirname( __DIR__ );
$wp_path = getenv( 'PR_WP_PATH' );
if ( $wp_path ) {
	$wp_path_resolved = realpath( (string) $wp_path );
	$wp_path = $wp_path_resolved ? rtrim( $wp_path_resolved, "/\\" ) : '';
	if ( $wp_path === '' || ! is_readable( $wp_path . '/wp-load.php' ) ) {
		fwrite( STDERR, "FAIL PR_WP_PATH is not a readable WordPress installation: " . getenv( 'PR_WP_PATH' ) . "\n" );
		exit( 1 );
	}
	define( 'WP_USE_THEMES', false );
	require $wp_path . '/wp-load.php';
	require $root . '/publishrank.php';
}

if ( ! defined( 'ABSPATH' ) ) {
	echo "Skipped WordPress integration tests: set PR_WP_PATH to a disposable WordPress installation.\n";
	exit( 0 );
}

$files = array_values(
	array_filter(
		glob( __DIR__ . '/*-integration.php' ),
		static function ( $file ) {
			return is_readable( $file );
		}
	)
);

sort( $files );
if ( count( $files ) === 0 ) {
	echo "Skipped WordPress integration tests: no integration test files found.\n";
	exit( 0 );
}

$failures = array();
$checks = 0;
foreach ( $files as $file ) {
	$before = get_included_files();
	ob_start();
	try {
		require $file;
		$output = ob_get_contents();
	} catch ( Throwable $error ) {
		$output = ob_get_contents();
		$failures[] = basename( $file ) . ': ' . $error->getMessage();
	}
	ob_end_clean();
	if ( $output !== '' ) {
		echo $output;
	}
	$checks++;
}

if ( $failures ) {
	foreach ( $failures as $failure ) {
		fwrite( STDERR, 'FAIL ' . $failure . "\n" );
	}
	exit( 1 );
}

echo 'Passed ' . count( $files ) . " WordPress integration test files.\n";
