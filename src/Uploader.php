<?php
declare(strict_types=1);

/**
 * Front-end file uploads (avatars, covers, post thumbnails, attachments).
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Uploader.
 */
class Uploader {

	/**
	 * Pixel size of the cropped profile photo.
	 *
	 * @var int
	 */
	const AVATAR_SIZE = 400;

	/**
	 * Longest edge a stored cover photo is scaled down to.
	 *
	 * @var int
	 */
	const COVER_SIZE = 1600;

	/**
	 * Hook upload helpers.
	 *
	 * @return void
	 */
	public function init() {
		$this->register_sizes();
		add_action( 'usercraft_after_user_field_saved', array( $this, 'maybe_convert_upload' ), 10, 3 );
	}

	/**
	 * Register the two sizes Usercraft renders its photos from.
	 *
	 * Both matter for page weight and for shape:
	 *
	 * - `uc-avatar` is a real square crop, made once at upload time. A photo is
	 *   therefore never stretched into a box of a different shape: the edges are
	 *   cut off instead, and the file the browser downloads is small.
	 * - `uc-cover` keeps the photo's own aspect ratio and is only scaled down.
	 *   The strip that ends up visible is chosen in CSS with
	 *   `object-fit: cover` plus `object-position`, which is what lets a member
	 *   move the photo inside the cover box without ever distorting it.
	 *
	 * @return void
	 */
	public function register_sizes() {
		$avatar = $this->avatar_size();
		$cover  = $this->cover_size();

		add_image_size( 'uc-avatar', $avatar, $avatar, true );
		add_image_size( 'uc-cover', max( 400, $cover ), max( 600, $cover ), false );
	}

	/**
	 * Pixel size the profile photo is cropped to.
	 *
	 * The site owner sets it under Settings → Forms → Uploads; 400 is the
	 * default, sharp on a high-density phone and small enough that a profile
	 * page never downloads a camera-sized file.
	 *
	 * @return int
	 */
	public function avatar_size() {
		$size = (int) Usercraft()->options()->get( 'avatar_stored_size', self::AVATAR_SIZE );
		$size = max( 64, min( 1024, $size ) );

		/**
		 * Filter the stored profile photo size in pixels.
		 *
		 * @param int $size Square edge in pixels.
		 */
		return (int) apply_filters( 'usercraft_avatar_size', $size );
	}

	/**
	 * Longest edge the cover photo is scaled down to.
	 *
	 * @return int
	 */
	public function cover_size() {
		$size = (int) Usercraft()->options()->get( 'cover_stored_size', self::COVER_SIZE );
		$size = max( 400, min( 4000, $size ) );

		/**
		 * Filter the stored cover size in pixels.
		 *
		 * @param int $size Longest edge in pixels.
		 */
		return (int) apply_filters( 'usercraft_cover_size', $size );
	}

	/**
	 * JPEG/WebP quality used while storing a front-end upload.
	 *
	 * 82 is the same level WordPress itself uses by default: visually lossless
	 * for photos, and a good deal smaller than the 90+ some hosts configure.
	 *
	 * @return int
	 */
	public function quality() {
		$quality = (int) Usercraft()->options()->get( 'image_quality', 82 );
		$quality = max( 40, min( 100, $quality ) );

		return (int) apply_filters( 'usercraft_upload_quality', $quality );
	}

	/**
	 * Quality filter callback.
	 *
	 * @param int $quality Submitted quality.
	 * @return int
	 */
	public function filter_quality( $quality ) {
		return max( 40, min( 100, $this->quality() ) );
	}

	/**
	 * Longest edge an uploaded original may keep.
	 *
	 * WordPress scales originals down to 2560px by default; front-end photos
	 * never need more than this, and the smaller original is what keeps a
	 * profile page from downloading a multi-megabyte file.
	 *
	 * @return int
	 */
	public function threshold() {
		return (int) apply_filters( 'usercraft_big_image_threshold', 2000 );
	}

	/**
	 * Return a registered image size, generating it when an older attachment
	 * predates the size.
	 *
	 * Photos uploaded before Usercraft shipped its own crops have no
	 * `uc-avatar`/`uc-cover` file yet. Rather than re-running the media
	 * library, the missing derivative is made once, on first render, and the
	 * attachment metadata is saved for the next visitor.
	 *
	 * @param int    $attachment_id Attachment id.
	 * @param string $size          Registered size name.
	 * @param string $fallback      Size to use when nothing can be generated.
	 * @return string
	 */
	public function ensure_size( $attachment_id, $size, $fallback = '' ) {
		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
			return $fallback;
		}

		if ( wp_get_attachment_image_src( $attachment_id, $size ) ) {
			return $size;
		}

		$file = get_attached_file( $attachment_id );

		if ( ! $file || ! file_exists( $file ) ) {
			return $fallback;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';

		$metadata = wp_generate_attachment_metadata( $attachment_id, $file );

		if ( is_wp_error( $metadata ) || empty( $metadata ) ) {
			return $fallback;
		}

		wp_update_attachment_metadata( $attachment_id, $metadata );

		return wp_get_attachment_image_src( $attachment_id, $size ) ? $size : $fallback;
	}

	/**
	 * Path of one stored image size, when the attachment has it.
	 *
	 * @param int    $attachment_id Attachment id.
	 * @param string $size          Registered size name.
	 * @return string Empty when the size was never generated.
	 */
	private function size_file( $attachment_id, $size ) {
		$file = get_attached_file( absint( $attachment_id ) );

		if ( ! $file ) {
			return '';
		}

		$meta = wp_get_attachment_metadata( absint( $attachment_id ) );

		if ( empty( $meta['sizes'][ $size ]['file'] ) ) {
			return '';
		}

		return trailingslashit( dirname( $file ) ) . $meta['sizes'][ $size ]['file'];
	}

	/**
	 * Squeeze one stored size under the site's file-size target.
	 *
	 * The copy a profile actually shows is re-encoded with a lower quality
	 * until it fits, starting from the quality under Settings → Forms. The
	 * original file and every other size are left alone, and the photo keeps
	 * its pixels — only the amount of detail stored per pixel drops.
	 *
	 * @param int    $attachment_id Attachment id.
	 * @param string $size          Registered size name (`uc-avatar` or `uc-cover`).
	 * @return void
	 */
	public function fit_file_size( $attachment_id, $size ) {
		$attachment_id = absint( $attachment_id );
		$target        = (int) Usercraft()->options()->get( 'image_target_kb', 0 );

		if ( ! $attachment_id || $target <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			return;
		}

		$file = $this->size_file( $attachment_id, $size );

		if ( ! $file || ! file_exists( $file ) ) {
			return;
		}

		clearstatcache( true, $file );
		$budget = $target * KB_IN_BYTES;

		if ( (int) filesize( $file ) <= $budget ) {
			return;
		}

		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		// Every attempt starts from the same pixels, so the last save is not a
		// copy of a copy: the file is read from a temporary untouched original.
		$temp = wp_tempnam( basename( $file ) );

		if ( ! $temp || ! copy( $file, $temp ) ) {
			return;
		}

		$quality = $this->quality();

		for ( $step = $quality; $step >= 40; $step -= 6 ) {
			$editor = wp_get_image_editor( $temp );

			if ( is_wp_error( $editor ) ) {
				break;
			}

			$editor->set_quality( $step );
			$editor->save( $file );
			clearstatcache( true, $file );

			if ( (int) filesize( $file ) <= $budget ) {
				break;
			}
		}

		wp_delete_file( $temp );
	}

	/**
	 * Allowed mime types for image uploads.
	 *
	 * @return array
	 */
	public function image_mimes() {
		return apply_filters(
			'usercraft_image_mimes',
			array(
				'jpg|jpeg|jpe' => 'image/jpeg',
				'gif'          => 'image/gif',
				'png'          => 'image/png',
				'webp'         => 'image/webp',
				'avif'         => 'image/avif',
			)
		);
	}

	/**
	 * Allowed mime types for general uploads.
	 *
	 * @return array
	 */
	public function file_mimes() {
		// An allowlist rather than a list of forbidden types. A denial list has
		// to guess every key WordPress might use (`htm|html`, not `html`) and
		// every type a host or a plugin adds; a member uploads a document or a
		// photo, so only those families are offered to the uploader.
		$families = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
			'avif'         => 'image/avif',
			'pdf'          => 'application/pdf',
			'doc'          => 'application/msword',
			'docx'         => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'odt'          => 'application/vnd.oasis.opendocument.text',
			'txt'          => 'text/plain',
		);

		$mimes = array_intersect_key( get_allowed_mime_types(), $families );

		/**
		 * Filter the mime types members may upload.
		 *
		 * @param array $mimes Mime map.
		 */
		return apply_filters( 'usercraft_file_mimes', $mimes );
	}

	/**
	 * Maximum upload size in bytes.
	 *
	 * @return int
	 */
	public function max_size( $context = 'profile' ) {
		$context = (string) $context;

		if ( 'avatar' === $context ) {
			$id = 'avatar_upload_max_kb';
		} elseif ( 'cover' === $context ) {
			$id = 'cover_upload_max_kb';
		} elseif ( 'submission' === $context ) {
			$id = 'submission_upload_max_kb';
		} else {
			$id = 'upload_max_kb';
		}

		$kb = (int) Usercraft()->options()->get( $id, 0 );

		// A photo or a cover without a limit of its own follows the profile
		// one, so a site that never touched these settings behaves exactly as
		// it did before they existed.
		if ( $kb <= 0 && ( 'avatar' === $context || 'cover' === $context ) ) {
			$kb = (int) Usercraft()->options()->get( 'upload_max_kb', 2048 );
		}

		$default = $kb > 0 ? $kb * KB_IN_BYTES : 2 * MB_IN_BYTES;
		$default = (int) apply_filters( 'usercraft_max_upload_size', $default, $context );

		// The server’s own limit still wins when it is lower.
		return (int) min( $default, wp_max_upload_size() );
	}

	/**
	 * The sentence a member reads beside a photo picker.
	 *
	 * One line, the two things that make an upload fail: the formats the site
	 * accepts and the largest file it keeps. It is built from the same numbers
	 * the upload itself is measured with, so the help and the refusal can never
	 * disagree.
	 *
	 * @param string $context profile|avatar|cover|submission.
	 * @return string
	 */
	public function limit_note( $context = 'profile' ) {
		$formats = array();

		foreach ( array_keys( $this->image_mimes() ) as $extensions ) {
			foreach ( explode( '|', (string) $extensions ) as $extension ) {
				$label = strtoupper( (string) $extension );

				// jpg, jpeg and jpe are one format to a member, and WebP is
				// spelled the way its own name is.
				if ( 'JPEG' === $label || 'JPE' === $label ) {
					$label = 'JPG';
				} elseif ( 'WEBP' === $label ) {
					$label = 'WebP';
				}

				if ( '' !== $label ) {
					$formats[ $label ] = $label;
				}
			}
		}

		$bytes = $this->max_size( $context );

		// A non-breaking space keeps the number and its unit together: “2” at
		// the end of one line and “MB” at the start of the next reads as two
		// different limits.
		$size = $bytes >= MB_IN_BYTES
			? number_format_i18n( round( $bytes / MB_IN_BYTES, 1 ) ) . "\u{00A0}" . __( 'MB', 'usercraft-membership' )
			: number_format_i18n( (int) round( $bytes / KB_IN_BYTES ) ) . "\u{00A0}" . __( 'KB', 'usercraft-membership' );

		// The size comes first on purpose: on a phone the line wraps, and a
		// list of formats in front of it leaves “2” and “MB” at opposite ends
		// of two lines. This way the limit itself never splits.
		return sprintf(
			/* translators: 1: largest file size, 2: accepted image formats. */
			__( 'Up to %1$s in %2$s.', 'usercraft-membership' ),
			$size,
			implode( ', ', array_values( $formats ) )
		);
	}

	/**
	 * Process an uploaded file into a media attachment.
	 *
	 * @param string $input_name $_FILES key.
	 * @param int    $user_id    Owner.
	 * @param string $type       image|file.
	 * @return int|\WP_Error Attachment id or error.
	 */
	public function handle( $input_name, $user_id, $type = 'file', $context = 'profile' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		if ( empty( $_FILES[ $input_name ] ) || empty( $_FILES[ $input_name ]['name'] ) ) {
			return new \WP_Error( 'usercraft_no_file', __( 'No file was uploaded.', 'usercraft-membership' ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated by media_handle_upload.
		return $this->handle_file( $_FILES[ $input_name ], $user_id, $type, $input_name, $context ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
	}

	/**
	 * Store a single uploaded file (as found in one $_FILES entry).
	 *
	 * @param array  $file       One $_FILES entry (name, type, tmp_name, error, size).
	 * @param int    $user_id    Owner.
	 * @param string $type       image|file.
	 * @param string $input_name Optional original input name for media_handle_upload.
	 * @return int|\WP_Error|null Attachment id, error, or null when nothing was sent.
	 */
	public function handle_file( $file, $user_id, $type = 'file', $input_name = '', $context = 'profile' ) {
		$error = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;

		if ( '' === (string) ( isset( $file['name'] ) ? $file['name'] : '' ) || UPLOAD_ERR_NO_FILE === $error ) {
			return null;
		}
		if ( UPLOAD_ERR_OK !== $error ) {
			return new \WP_Error( 'usercraft_upload_error', __( 'The file could not be uploaded. Please try again.', 'usercraft-membership' ) );
		}
		if ( isset( $file['size'] ) && (int) $file['size'] > $this->max_size( $context ) ) {
			return new \WP_Error(
				'usercraft_file_too_big',
				sprintf(
					/* translators: %s: the limit, in kilobytes. */
					__( 'The uploaded file is too large. The limit is %s KB.', 'usercraft-membership' ),
					number_format_i18n( (int) round( $this->max_size( $context ) / KB_IN_BYTES ) )
				)
			);
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$overrides = array(
			'test_form' => false,
			'mimes'     => 'image' === $type ? $this->image_mimes() : $this->file_mimes(),
		);

		// Both filters apply to this upload only, so a front-end photo is
		// compressed and capped without changing how the rest of the site
		// (including the media library) stores its files.
		add_filter( 'wp_editor_set_quality', array( $this, 'filter_quality' ) );
		add_filter( 'big_image_size_threshold', array( $this, 'threshold' ) );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		if ( $input_name && isset( $_FILES[ $input_name ] ) ) {
			$attachment_id = media_handle_upload( $input_name, 0, array(), $overrides );
		} else {
			$attachment_id = media_handle_sideload( $file, 0, null, $overrides );
		}

		remove_filter( 'wp_editor_set_quality', array( $this, 'filter_quality' ) );
		remove_filter( 'big_image_size_threshold', array( $this, 'threshold' ) );

		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		wp_update_post(
			array(
				'ID'          => $attachment_id,
				'post_author' => absint( $user_id ),
			)
		);
		update_post_meta( $attachment_id, '_usercraft_uploader', absint( $user_id ) );

		/**
		 * Fires after a front-end upload is stored.
		 *
		 * @param int    $attachment_id Attachment id.
		 * @param int    $user_id       Owner.
		 * @param string $input_name    Input name.
		 */
		do_action( 'usercraft_after_upload', $attachment_id, $user_id, $input_name );

		return (int) $attachment_id;
	}

	/**
	 * Convert a stored attachment id into the value a field expects.
	 *
	 * Called after a field is saved so image fields can keep attachment ids
	 * while other code (add-ons) may store URLs.
	 *
	 * @param int   $user_id User id.
	 * @param array $field   Field definition.
	 * @param mixed $value   Saved value.
	 * @return void
	 */
	public function maybe_convert_upload( $user_id, $field, $value ) {
		if ( ! in_array( $field['type'], array( 'image', 'file' ), true ) ) {
			return;
		}
		if ( ! is_numeric( $value ) || ! $value ) {
			return;
		}

		$attachment = get_post( (int) $value );
		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return;
		}

		if ( (int) $attachment->post_author !== (int) $user_id && ! current_user_can( 'manage_options' ) ) {
			delete_user_meta( $user_id, $field['meta_key'] );
		}
	}

	/**
	 * Store the uploaded file for a field, if one was submitted.
	 *
	 * @param int    $user_id User id.
	 * @param array  $field   Field definition.
	 * @param string $context Limit to apply: `profile` or `submission`.
	 * @return int|\WP_Error|null Null when nothing was uploaded.
	 */
	public function process_field_upload( $user_id, $field, $context = 'submission' ) {
		$name = 'usercraft_files_' . $field['id'];

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		if ( empty( $_FILES[ $name ] ) || empty( $_FILES[ $name ]['name'] ) ) {
			return null;
		}

		// The form's file picker is already hidden for a member whose role
		// cannot upload; the same rule is enforced here, so hiding the control
		// is not the only thing standing between the role and the uploader.
		// A guest is left as before: the picker is offered, and the upload is
		// judged by its own checks.
		if ( $user_id && ! Usercraft()->roles()->can( 'can_upload', $user_id ) ) {
			return new \WP_Error( 'usercraft_upload_forbidden', __( 'You are not allowed to upload files.', 'usercraft-membership' ) );
		}

		$type = 'image' === $field['type'] ? 'image' : 'file';

		// The photo and the cover keep their own switch and their own limit
		// even when they are sent from the profile form: the form must not be
		// a way around a closed photo, or around the size the member was told
		// about. Any other profile field follows the profile limit.
		if ( 'profile' === $context && 'avatar' === $field['id'] ) {
			if ( ! Usercraft()->user()->can_upload_avatar( $user_id ) ) {
				return new \WP_Error( 'usercraft_avatar_closed', __( 'Uploading a profile photo is turned off on this site.', 'usercraft-membership' ) );
			}

			$context = 'avatar';
		} elseif ( 'profile' === $context && 'cover' === $field['id'] ) {
			if ( ! Usercraft()->user()->can_upload_cover( $user_id ) ) {
				return new \WP_Error( 'usercraft_cover_closed', __( 'Uploading a cover photo is turned off on this site.', 'usercraft-membership' ) );
			}

			$context = 'cover';
		}

		// A profile field follows the profile limit, a submission or recipe
		// attachment follows the submission one.
		return $this->handle( $name, $user_id, $type, $context );
	}
}
