<?php

declare(strict_types=1);

namespace CityOfHelsinki\WordPress\PrivateWebsite\MediaAccess;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends a media file. Supports conditional requests and single byte ranges,
 * which browsers need for video playback.
 */
final class Media_Response
{
	public function __construct(
		private readonly Media_File $file
	) {}

	public function send(): never
	{
		$this->discard_output_buffers();
		$this->send_cache_headers();

		if ( $this->is_not_modified() ) {
			status_header( 304 );
			exit;
		}

		$size = $this->file->size();
		$range = $this->requested_range( $size );

		header( 'Content-Type: ' . $this->file->mime_type() );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Accept-Ranges: bytes' );

		if ( null === $range ) {
			$range = array( 0, $size - 1 );
			status_header( 200 );
		} elseif ( $range[0] > $range[1] ) {
			status_header( 416 );
			header( "Content-Range: bytes */{$size}" );
			exit;
		} else {
			status_header( 206 );
			header( "Content-Range: bytes {$range[0]}-{$range[1]}/{$size}" );
		}

		$length = $range[1] - $range[0] + 1;
		header( "Content-Length: {$length}" );

		if ( 'HEAD' !== $this->request_header( 'REQUEST_METHOD' ) ) {
			$this->file->output( $range[0], $length );
		}

		exit;
	}

	/**
	 * Page caches and other plugins buffer the output, which would read the
	 * whole file to memory.
	 */
	private function discard_output_buffers(): void
	{
		while ( ob_get_level() > 0 && ob_end_clean() ) {
			continue;
		}
	}

	/**
	 * Only the browser may cache the file, shared caches may not. Expires is
	 * set to keep Apache's mod_expires from adding its own lifetime.
	 */
	private function send_cache_headers(): void
	{
		header( 'Cache-Control: private, max-age=' . DAY_IN_SECONDS );
		header( 'Expires: ' . $this->http_date( time() + DAY_IN_SECONDS ) );
		header( 'Last-Modified: ' . $this->http_date( $this->file->modified() ) );
		header( 'ETag: ' . $this->etag() );
	}

	private function is_not_modified(): bool
	{
		$etags = $this->request_header( 'HTTP_IF_NONE_MATCH' );
		if ( '' !== $etags ) {
			// mod_deflate adds a suffix to the ETag of compressed responses.
			return str_contains( str_replace( '-gzip"', '"', $etags ), $this->etag() );
		}

		$since = strtotime( $this->request_header( 'HTTP_IF_MODIFIED_SINCE' ) );

		return $since && $since >= $this->file->modified();
	}

	/**
	 * First and last byte of the requested range. Null, if the whole file is
	 * to be sent. The first is greater than the last in an unsatisfiable range.
	 *
	 * @return array{int, int}|null
	 */
	private function requested_range( int $size ): ?array
	{
		$if_range = $this->request_header( 'HTTP_IF_RANGE' );
		if ( '' !== $if_range && $if_range !== $this->etag() && $if_range !== $this->http_date( $this->file->modified() ) ) {
			return null;
		}

		if ( ! preg_match( '/^bytes=(\d*)-(\d*)$/', $this->request_header( 'HTTP_RANGE' ), $matches ) ) {
			return null;
		}

		[ , $first, $last ] = $matches;

		if ( '' === $first ) {
			return '' === $last ? null : array( max( 0, $size - (int) $last ), $size - 1 );
		}

		if ( '' !== $last && (int) $last < (int) $first ) {
			return null;
		}

		return array( (int) $first, '' === $last ? $size - 1 : min( (int) $last, $size - 1 ) );
	}

	private function etag(): string
	{
		return sprintf( '"%x-%x"', $this->file->modified(), $this->file->size() );
	}

	private function http_date( int $timestamp ): string
	{
		return gmdate( 'D, d M Y H:i:s', $timestamp ) . ' GMT';
	}

	private function request_header( string $name ): string
	{
		return sanitize_text_field( wp_unslash( $_SERVER[ $name ] ?? '' ) );
	}
}
