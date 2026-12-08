<?php
/** Run with wp eval-file; these are actual WordPress operations, not mocked APIs. */
defined( 'ABSPATH' ) || exit;

use PublishRankSEO\AccessShield\Hardening;

$failures = 0;
$checks   = 0;
$expect   = static function ( $name, $actual, $expected ) use ( &$failures, &$checks ) {
	$checks++;
	if ( $actual !== $expected ) {
		$failures++;
		echo 'FAIL ' . $name . "\n";
	} else {
		echo 'PASS ' . $name . "\n";
	}
};

$core_version = get_bloginfo( 'version' );
$token        = Hardening::core_version_token();
$style_url    = 'https://example.test/wp-includes/css/admin-bar.css?ver=' . rawurlencode( $core_version ) . '&media=all';
$script_url   = 'https://example.test/wp-includes/js/admin-bar.js?ver=' . rawurlencode( $core_version );
$style_result = Hardening::strip_core_version( $style_url );
$script_result = Hardening::strip_core_version( $script_url );
$style_query  = array();
$script_query = array();
parse_str( (string) wp_parse_url( $style_result, PHP_URL_QUERY ), $style_query );
parse_str( (string) wp_parse_url( $script_result, PHP_URL_QUERY ), $script_query );

$expect( 'Core stylesheet keeps an opaque cache token', $style_query['ver'] ?? null, $token );
$expect( 'Core script keeps an opaque cache token', $script_query['ver'] ?? null, $token );
$expect( 'Cache token does not expose the WordPress version', $token === $core_version, false );
$expect( 'Stylesheet keeps unrelated query arguments', $style_query['media'] ?? null, 'all' );
$expect( 'Non-core asset version is unchanged', Hardening::strip_core_version( 'https://example.test/plugin.js?ver=1.2.3' ), 'https://example.test/plugin.js?ver=1.2.3' );

/* The token is deterministic for one core version and changes for another. */
global $wp_version;
$original_wp_version = $wp_version;
try {
	$wp_version = 'test-core-version';
	$first_token = Hardening::core_version_token();
	$wp_version = 'test-core-version-next';
	$next_token = Hardening::core_version_token();
	$expect( 'Token changes when the WordPress core version changes', $next_token === $first_token, false );
} finally {
	$wp_version = $original_wp_version;
}

 echo "Tests: $checks; failures: $failures\n";
if ( $failures ) {
	throw new RuntimeException( 'Core asset version integration tests failed.' );
}
