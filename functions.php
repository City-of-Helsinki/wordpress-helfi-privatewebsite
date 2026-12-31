<?php

namespace CityOfHelsinki\WordPress\PrivateWebsite;

/**
 * Whether the content is available only to logged in users.
 */
function protection_enabled(): bool {
	$settings = get_option( 'helsinki-privatewebsite-settings', array() );

	return 'on' === ( $settings['login-page-enabled'] ?? '' );
}

/**
 * Redirect to the login page, which returns the user to the current URL.
 */
function redirect_to_login(): never {
	nocache_headers();
	$base_url = ( isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']=='on' ? 'https' : 'http' ) . '://' .  $_SERVER['HTTP_HOST'];
	$forwarding_url = urlencode($base_url . $_SERVER["REQUEST_URI"]);
	wp_redirect( trailingslashit( home_url() ) . '?query=' . $forwarding_url , 302 );
	exit;
}

function debug_enabled() {
	return defined( 'WP_DEBUG' ) && WP_DEBUG;
}

function plugin_path() {
	return untrailingslashit( PLUGIN_PATH ) . DIRECTORY_SEPARATOR;
}

/*function views_path( string $dir = '' ) {
	$path = plugin_path() . 'views' . DIRECTORY_SEPARATOR;
	if ( $dir ) {
		$path .= $dir . DIRECTORY_SEPARATOR;
	}
	return $path;
}

function metabox_view( string $name, $data = null ) {
	require_once views_path( 'metabox' ) . $name . '.php';
}

function config_path() {
	return plugin_path() . 'config' . DIRECTORY_SEPARATOR;
}*/

function plugin_url() {
	return untrailingslashit( PLUGIN_URL ) . '/';
}

function path_to_file( string $name ) {
	return plugin_path() . trim( $name ) . '.php';
}

function autoloader( $class ) {
	if ( false === stripos( $class, __NAMESPACE__ ) ) {
		return;
	}

	$class = str_replace( __NAMESPACE__, '', $class );
	$file = str_replace( '\\', DIRECTORY_SEPARATOR, path_to_file( 'class' . $class ) );
	if ( file_exists( $file ) ) {
		require_once $file;
	}
}

function textdomain() {
	load_plugin_textdomain(
		'helsinki-privatewebsite',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}

function privatewebsite_random_string() {
	return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil(10/strlen($x)) )),1,10);
}
