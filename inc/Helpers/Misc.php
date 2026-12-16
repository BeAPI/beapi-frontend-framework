<?php

namespace BEA\Theme\Framework\Helpers\Misc;

// Object cache group for get_file_infos().
const FILE_INFOS_CACHE_GROUP = 'beapi_file_infos';

/**
 * Get file infos
 *
 * @param int $file_id Attachment ID.
 *
 * @return array{
 *     file_name: string,
 *     details: string,
 *     details_accessible: string,
 *     href: string,
 *     caption: string,
 *     icon: string
 * }
 */
function get_file_infos( int $file_id ): array {
	$cached = wp_cache_get( $file_id, FILE_INFOS_CACHE_GROUP );

	if ( false !== $cached && is_array( $cached ) ) {
		return $cached;
	}

	$file_infos = [
		'file_name'          => '',
		'details'            => '',
		'details_accessible' => '',
		'href'               => '',
		'caption'            => '',
		'icon'               => get_file_icon( '' ),
	];

	$file_href = wp_get_attachment_url( $file_id );

	if ( empty( $file_href ) ) {
		wp_cache_set( $file_id, $file_infos, FILE_INFOS_CACHE_GROUP );

		return $file_infos;
	}

	$file_path = get_attached_file( $file_id );

	if ( empty( $file_path ) ) {
		wp_cache_set( $file_id, $file_infos, FILE_INFOS_CACHE_GROUP );

		return $file_infos;
	}

	$file_ext = pathinfo( $file_path, PATHINFO_EXTENSION );

	if ( empty( $file_ext ) ) {
		wp_cache_set( $file_id, $file_infos, FILE_INFOS_CACHE_GROUP );

		return $file_infos;
	}

	$file_bytes           = get_attachment_filesize( $file_id, $file_path );
	$file_size            = $file_bytes > 0 ? (string) size_format( $file_bytes ) : '';
	$accessible_file_size = $file_bytes > 0 ? get_accessible_file_size_label( $file_bytes ) : '';
	$file_name            = (string) ( get_the_title( $file_id ) ?? '' );

	$file_infos = [
		'file_name'          => $file_name,
		'details'            => get_file_detail( $file_name, $file_ext, $file_size ),
		'details_accessible' => get_file_detail( $file_name, $file_ext, $accessible_file_size ),
		'href'               => $file_href,
		'caption'            => (string) wp_get_attachment_caption( $file_id ),
		'icon'               => get_file_icon( $file_ext ),
	];

	wp_cache_set( $file_id, $file_infos, FILE_INFOS_CACHE_GROUP );

	return $file_infos;
}

/**
 * Delete cached file infos when an attachment's post cache is cleaned.
 *
 * clean_post_cache runs when an attachment is updated or deleted.
 *
 * @param int      $post_id Post ID.
 * @param \WP_Post $post    Post object.
 */
function delete_file_infos_cache( int $post_id, \WP_Post $post ): void {
	if ( 'attachment' !== $post->post_type ) {
		return;
	}

	wp_cache_delete( $post_id, FILE_INFOS_CACHE_GROUP );
}

add_action( 'clean_post_cache', __NAMESPACE__ . '\\delete_file_infos_cache', 10, 2 );

/**
 * Resolve attachment filesize in bytes from metadata, with wp_filesize() fallback and meta backfill.
 *
 * @param int    $file_id   Attachment ID.
 * @param string $file_path Absolute path to the attached file.
 *
 * @return int Filesize in bytes, or 0 when unavailable.
 */
function get_attachment_filesize( int $file_id, string $file_path ): int {
	$metadata = wp_get_attachment_metadata( $file_id );

	if ( is_array( $metadata ) && ! empty( $metadata['filesize'] ) ) {
		return (int) $metadata['filesize'];
	}

	$filesize = wp_filesize( $file_path );

	if ( $filesize <= 0 ) {
		return 0;
	}

	if ( ! is_array( $metadata ) ) {
		$metadata = [];
	}

	$metadata['filesize'] = $filesize;
	wp_update_attachment_metadata( $file_id, $metadata );

	return $filesize;
}

/**
 * Get file details
 *
 * @param string $file_name File display name.
 * @param string $file_ext  File extension.
 * @param string $file_size Formatted file size label.
 *
 * @return string $file_detail
 */
function get_file_detail( string $file_name, string $file_ext, string $file_size ): string {
	$details = [];

	if ( ! empty( $file_name ) ) {
		$details[] = $file_name;
	}

	if ( ! empty( $file_ext ) ) {
		$details[] = strtoupper( $file_ext );
	}

	if ( ! empty( $file_size ) ) {
		$details[] = $file_size;
	}

	return implode( ' – ', $details );
}

/**
 * Get accessible file size label from raw bytes (screen-reader friendly, pluralized units).
 *
 * Copy of size_format() with full, pluralized unit names instead of unit symbols.
 *
 * @see size_format()
 *
 * @param int|string $bytes    Number of bytes. Note max integer size for integers.
 * @param int        $decimals Optional. Precision of number of decimal places. Default 0.
 *
 * @return string Accessible file size label, or an empty string on failure.
 */
function get_accessible_file_size_label( $bytes, int $decimals = 0 ): string {
	$quant = [
		[
			YB_IN_BYTES,
			/* translators: %s: Number of yottabytes. */
			_n_noop( '%s yottabyte', '%s yottabytes', 'beapi-frontend-framework' ),
		],
		[
			ZB_IN_BYTES,
			/* translators: %s: Number of zettabytes. */
			_n_noop( '%s zettabyte', '%s zettabytes', 'beapi-frontend-framework' ),
		],
		[
			EB_IN_BYTES,
			/* translators: %s: Number of exabytes. */
			_n_noop( '%s exabyte', '%s exabytes', 'beapi-frontend-framework' ),
		],
		[
			PB_IN_BYTES,
			/* translators: %s: Number of petabytes. */
			_n_noop( '%s petabyte', '%s petabytes', 'beapi-frontend-framework' ),
		],
		[
			TB_IN_BYTES,
			/* translators: %s: Number of terabytes. */
			_n_noop( '%s terabyte', '%s terabytes', 'beapi-frontend-framework' ),
		],
		[
			GB_IN_BYTES,
			/* translators: %s: Number of gigabytes. */
			_n_noop( '%s gigabyte', '%s gigabytes', 'beapi-frontend-framework' ),
		],
		[
			MB_IN_BYTES,
			/* translators: %s: Number of megabytes. */
			_n_noop( '%s megabyte', '%s megabytes', 'beapi-frontend-framework' ),
		],
		[
			KB_IN_BYTES,
			/* translators: %s: Number of kilobytes. */
			_n_noop( '%s kilobyte', '%s kilobytes', 'beapi-frontend-framework' ),
		],
		[
			1,
			/* translators: %s: Number of bytes. */
			_n_noop( '%s byte', '%s bytes', 'beapi-frontend-framework' ),
		],
	];

	if ( 0 === $bytes ) {
		return sprintf( translate_nooped_plural( $quant[ array_key_last( $quant ) ][1], 0, 'beapi-frontend-framework' ), number_format_i18n( 0, $decimals ) );
	}

	foreach ( $quant as [ $mag, $label ] ) {
		if ( (float) $bytes >= $mag ) {
			$value = $bytes / $mag;

			return sprintf(
				translate_nooped_plural( $label, (int) round( $value ), 'beapi-frontend-framework' ),
				number_format_i18n( $value, $decimals )
			);
		}
	}

	return '';
}

/**
 * @param string $file_ext File extension.
 *
 * @return string
 */
function get_file_icon( string $file_ext ): string {
	$file_icon = 'file';

	if ( in_array( strtolower( $file_ext ), [ 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'bmp', 'ico' ], true ) ) {
		$file_icon = 'file-image';
	}

	return $file_icon;
}
