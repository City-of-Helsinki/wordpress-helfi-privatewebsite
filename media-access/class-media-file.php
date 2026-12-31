<?php

declare(strict_types=1);

namespace CityOfHelsinki\WordPress\PrivateWebsite\MediaAccess;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An existing file in the uploads directory.
 */
final class Media_File
{
	private function __construct(
		private readonly string $path,
		private readonly string $relative_path
	) {}

	/**
	 * Find the file a request URI points to. Null, if the URI is not for an
	 * existing file in uploads.
	 */
	public static function from_request_uri( string $request_uri, string $uploads_path, string $uploads_url ): ?self
	{
		$url_path = rawurldecode( (string) strtok( $request_uri, '?' ) );
		$base_url_path = trailingslashit( (string) wp_parse_url( $uploads_url, PHP_URL_PATH ) );

		if (
			! str_starts_with( $url_path, $base_url_path )
			|| str_contains( $url_path, "\0" )
		) {
			return null;
		}

		$base_path = realpath( $uploads_path );
		$path = realpath( $uploads_path . '/' . substr( $url_path, strlen( $base_url_path ) ) );

		if ( ! $base_path || ! $path || ! is_file( $path ) ) {
			return null;
		}

		if (
			! str_starts_with( $path, $base_path . DIRECTORY_SEPARATOR )
			|| self::is_forbidden( $path )
		) {
			return null;
		}

		return new self(
			$path,
			wp_normalize_path( substr( $path, strlen( $base_path ) + 1 ) )
		);
	}

	/**
	 * Whether the file is the original or one of the image sizes of an attachment.
	 */
	public function belongs_to_attachment( int $attachment_id ): bool
	{
		$original = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
		if ( '' === $original ) {
			return false;
		}

		$metadata = wp_get_attachment_metadata( $attachment_id );
		$files = array( $original );

		foreach ( $metadata['sizes'] ?? array() as $size ) {
			$files[] = path_join( dirname( $original ), $size['file'] );
		}

		return in_array( $this->relative_path, $files, true );
	}

	public function mime_type(): string
	{
		$types = array_merge(
			wp_get_mime_types(),
			get_allowed_mime_types(),
			array(
				'json' => 'application/json',
				'svg'  => 'image/svg+xml',
			)
		);

		return wp_check_filetype( $this->path, $types )['type']
			?: ( mime_content_type( $this->path ) ?: 'application/octet-stream' );
	}

	public function size(): int
	{
		return (int) filesize( $this->path );
	}

	public function modified(): int
	{
		return (int) filemtime( $this->path );
	}

	public function output( int $offset, int $length ): void
	{
		$handle = fopen( $this->path, 'rb' );
		if ( ! $handle ) {
			return;
		}

		fseek( $handle, $offset );

		while ( $length > 0 && ! feof( $handle ) && ! connection_aborted() ) {
			$chunk = (string) fread( $handle, min( $length, 1024 * 1024 ) );
			$length -= strlen( $chunk );

			echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput -- file contents
			flush();
		}

		fclose( $handle );
	}

	/**
	 * Server-side scripts and hidden files are never sent.
	 */
	private static function is_forbidden( string $path ): bool
	{
		$name = basename( $path );

		return str_starts_with( $name, '.' )
			|| 1 === preg_match( '/\.(php\d*|pht|phtml|phar)$/i', $name );
	}
}
