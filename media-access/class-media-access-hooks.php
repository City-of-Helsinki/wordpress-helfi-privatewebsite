<?php

declare(strict_types=1);

namespace CityOfHelsinki\WordPress\PrivateWebsite\MediaAccess;

use function CityOfHelsinki\WordPress\PrivateWebsite\protection_enabled;
use function CityOfHelsinki\WordPress\PrivateWebsite\redirect_to_login;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Media_Access_Hooks
{
	public function __construct(
		private readonly Uploads_Htaccess $htaccess
	) {}

	public function register(): void
	{
		add_action( 'helsinki_privatewebsite_init', array( $this, 'sync_htaccess' ) );
		add_action( 'init', array( $this, 'handle_media_request' ), PHP_INT_MIN );
		add_action( 'admin_notices', array( $this, 'render_missing_rules_notice' ) );
	}

	public function sync_htaccess(): void
	{
		if ( protection_enabled() ) {
			$this->htaccess->install();
		} else {
			$this->htaccess->uninstall();
		}
	}

	public function handle_media_request(): void
	{
		$file = $this->create_media_file();
		if ( ! $file ) {
			return;
		}

		$this->maybe_send_media_response( $file );

		if ( is_user_logged_in() ) {
			wp_die( esc_html__( 'You are not allowed to view this file.', 'helsinki-privatewebsite' ), '', 403 );
		}

		redirect_to_login();
	}

	private function maybe_send_media_response( Media_File $file ): void
	{
		if (
			! protection_enabled()
			|| $this->user_has_access()
			|| $this->is_public( $file )
		) {
			( new Media_Response( $file ) )->send();
		}
	}

	private function create_media_file(): ?Media_File
	{
		$uploads = wp_get_upload_dir();

		return Media_File::from_request_uri(
			wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- resolved to an existing file in uploads
			$uploads['basedir'],
			$uploads['baseurl']
		);
	}

	public function render_missing_rules_notice(): void
	{
		if (
			! protection_enabled()
			|| $this->htaccess->is_installed()
			|| ! current_user_can( 'manage_options' )
		) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'Media files are not protected: the .htaccess file in the uploads directory could not be written.', 'helsinki-privatewebsite' )
		);
	}

	private function user_has_access(): bool
	{
		return is_user_logged_in()
			&& ( is_user_member_of_blog() || is_super_admin() );
	}

	/**
	 * The login page shows the site's logo and icon to everyone.
	 */
	private function is_public( Media_File $file ): bool
	{
		foreach ( $this->public_attachments_ids() as $attachment_id ) {
			if ( $file->belongs_to_attachment( $attachment_id ) ) {
				return true;
			}
		}

		return false;
	}

	private function public_attachments_ids(): array
	{
		$ids = apply_filters(
			'helsinki_privatewebsite_public_attachments',
			array(
				(int) get_theme_mod( 'custom_logo' ),
				(int) get_option( 'site_icon' ),
			)
		);

		return array_filter( array_map( 'intval', (array) $ids ) );
	}
}
