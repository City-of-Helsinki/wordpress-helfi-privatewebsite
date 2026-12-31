<?php

declare(strict_types=1);

namespace CityOfHelsinki\WordPress\PrivateWebsite\MediaAccess;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-uploads-htaccess.php';
require_once __DIR__ . '/class-media-file.php';
require_once __DIR__ . '/class-media-response.php';
require_once __DIR__ . '/class-media-access-hooks.php';

function create_uploads_htaccess(): Uploads_Htaccess {
	// The option is used, because language plugins filter home_url().
	$home_path = (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH );

	return new Uploads_Htaccess(
		wp_get_upload_dir()['basedir'],
		trailingslashit( $home_path ) . 'index.php'
	);
}

function create_media_access_hooks(): Media_Access_Hooks {
	return new Media_Access_Hooks( create_uploads_htaccess() );
}
