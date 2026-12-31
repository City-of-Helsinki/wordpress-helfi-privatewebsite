<?php

declare(strict_types=1);

namespace CityOfHelsinki\WordPress\PrivateWebsite\MediaAccess;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages the plugin's rules in the .htaccess file of the uploads directory.
 *
 * The rules send all requests for media files to WordPress. No PHP file is
 * placed in uploads, so the server may deny PHP execution there. Rules of
 * others in the same file are left as they are.
 */
final class Uploads_Htaccess
{
	private const BEGIN = '# BEGIN Helsinki Private Website';
	private const END   = '# END Helsinki Private Website';

	public function __construct(
		private readonly string $uploads_path,
		private readonly string $front_controller
	) {}

	public function is_installed(): bool
	{
		return str_contains( $this->read(), $this->rules() );
	}

	public function install(): void
	{
		$this->remove_legacy_script();

		if ( ! $this->is_installed() ) {
			// First in the file, so that the rules of others can't bypass the protection.
			$this->write( $this->rules() . "\n" . $this->contents_without_own_rules() );
		}
	}

	public function uninstall(): void
	{
		$this->remove_legacy_script();

		$current = $this->read();
		$cleaned = $this->contents_without_own_rules();

		if ( $current === $cleaned ) {
			return;
		}

		if ( '' === trim( $cleaned ) ) {
			unlink( $this->file() );
		} else {
			$this->write( $cleaned );
		}
	}

	private function rules(): string
	{
		return implode( "\n", array(
			self::BEGIN,
			'RewriteEngine On',
			sprintf( 'RewriteRule ^ %s [L]', $this->front_controller ),
			self::END,
		) );
	}

	private function contents_without_own_rules(): string
	{
		$patterns = array(
			sprintf(
				'/%s.*?%s\R?/s',
				preg_quote( self::BEGIN, '/' ),
				preg_quote( self::END, '/' )
			),
			// Versions up to 2.0.1
			'/RewriteEngine On\s+RewriteCond %\{REQUEST_FILENAME\} -s\s+RewriteRule \S+ dl-file\.php\?file=\$1 \[QSA,L\]\R?/',
		);

		return (string) preg_replace( $patterns, '', $this->read() );
	}

	/**
	 * Versions up to 2.0.1 copied a download script to uploads.
	 */
	private function remove_legacy_script(): void
	{
		$script = $this->uploads_path . '/dl-file.php';

		if (
			is_file( $script )
			&& str_contains(
				(string) file_get_contents( $script ),
				'Protect uploaded files with login.'
			)
		) {
			unlink( $script );
		}
	}

	private function file(): string
	{
		return $this->uploads_path . '/.htaccess';
	}

	private function read(): string
	{
		return is_file( $this->file() ) ? (string) file_get_contents( $this->file() ) : '';
	}

	private function write( string $contents ): void
	{
		if ( wp_is_writable( $this->uploads_path ) ) {
			file_put_contents( $this->file(), $contents, LOCK_EX );
		}
	}
}
