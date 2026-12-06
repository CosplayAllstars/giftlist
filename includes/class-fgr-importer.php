<?php
/**
 * CSV importer for Family Gift Registry.
 *
 * @package FamilyGiftRegistry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles administrator CSV imports.
 */
final class FGR_Importer {

	/**
	 * Expected CSV column headings.
	 *
	 * @var array
	 */
	private $headers = array(
		'USER',
		'GIFT NAME',
		'OCCASION',
		'PRODUCT LINK',
		'DESCRIPTION',
		'PRICE',
	);

	/**
	 * Maximum permitted upload size: 5 MB.
	 *
	 * @var int
	 */
	private $max_file_size = 5242880;

	/**
	 * Preview lifetime in seconds: 30 minutes.
	 *
	 * @var int
	 */
	private $preview_expiry = 1800;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );

		add_action( 'admin_post_fgr_download_template', array( $this, 'download_template' ) );
		add_action( 'admin_post_fgr_upload_csv', array( $this, 'handle_upload' ) );
		add_action( 'admin_post_fgr_confirm_import', array( $this, 'confirm_import' ) );
	}

	/**
	 * Register importer submenu.
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		add_submenu_page(
			'options-general.php',
			__( 'Import Gift Lists', 'family-gift-registry' ),
			__( 'Import Gift Lists', 'family-gift-registry' ),
			'manage_options',
			'fgr-import',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render importer administration page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import Family Gift Lists', 'family-gift-registry' ); ?></h1>

			<?php $this->render_admin_notice(); ?>

			<p>
				<?php esc_html_e( 'Import gift lists from a CSV file. Existing gift records will not be changed or deleted.', 'family-gift-registry' ); ?>
			</p>

			<h2><?php esc_html_e( 'Step 1: Prepare your CSV file', 'family-gift-registry' ); ?></h2>

			<p>
				<?php esc_html_e( 'Download the template and use it to prepare your gift list in Excel or Google Sheets. When finished, save or export the spreadsheet as a CSV file.', 'family-gift-registry' ); ?>
			</p>

			<p>
				<a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=fgr_download_template' ), 'fgr_download_template' ) ); ?>">
					<?php esc_html_e( 'Download CSV template', 'family-gift-registry' ); ?>
				</a>
			</p>

			<h2><?php esc_html_e( 'CSV column information', 'family-gift-registry' ); ?></h2>

			<table class="widefat striped" style="max-width:900px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Column', 'family-gift-registry' ); ?></th>
						<th><?php esc_html_e( 'Required?', 'family-gift-registry' ); ?></th>
						<th><?php esc_html_e( 'Description', 'family-gift-registry' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>USER</code></td>
						<td><?php esc_html_e( 'Yes', 'family-gift-registry' ); ?></td>
						<td><?php esc_html_e( 'Existing WordPress user ID. This must be a numerical ID, not a username.', 'family-gift-registry' ); ?></td>
					</tr>
					<tr>
						<td><code>GIFT NAME</code></td>
						<td><?php esc_html_e( 'Yes', 'family-gift-registry' ); ?></td>
						<td><?php esc_html_e( 'Name of the gift, maximum 200 characters.', 'family-gift-registry' ); ?></td>
					</tr>
					<tr>
						<td><code>OCCASION</code></td>
						<td><?php esc_html_e( 'Yes', 'family-gift-registry' ); ?></td>
						<td><?php esc_html_e( 'Christmas, Birthday or Other.', 'family-gift-registry' ); ?></td>
					</tr>
					<tr>
						<td><code>PRODUCT LINK</code></td>
						<td><?php esc_html_e( 'No', 'family-gift-registry' ); ?></td>
						<td><?php esc_html_e( 'Optional HTTP or HTTPS product URL.', 'family-gift-registry' ); ?></td>
					</tr>
					<tr>
						<td><code>DESCRIPTION</code></td>
						<td><?php esc_html_e( 'No', 'family-gift-registry' ); ?></td>
						<td><?php esc_html_e( 'Optional gift description, including size, colour or configuration requirements.', 'family-gift-registry' ); ?></td>
					</tr>
					<tr>
						<td><code>PRICE</code></td>
						<td><?php esc_html_e( 'No', 'family-gift-registry' ); ?></td>
						<td><?php esc_html_e( 'Optional non-negative price. Use a decimal point or decimal comma.', 'family-gift-registry' ); ?></td>
					</tr>
				</tbody>
			</table>

			<p>
				<strong><?php esc_html_e( 'Important:', 'family-gift-registry' ); ?></strong>
				<?php esc_html_e( 'The USER column must contain an existing WordPress user ID. The importer will not create users or match usernames.', 'family-gift-registry' ); ?>
			</p>

			<h2><?php esc_html_e( 'Step 2: Upload your CSV file', 'family-gift-registry' ); ?></h2>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="fgr_upload_csv">
				<?php wp_nonce_field( 'fgr_upload_csv', 'fgr_upload_nonce' ); ?>

				<p>
					<label for="fgr-csv-file">
						<strong><?php esc_html_e( 'Select CSV file', 'family-gift-registry' ); ?></strong>
					</label>
				</p>

				<input
					type="file"
					id="fgr-csv-file"
					name="fgr_csv_file"
					accept=".csv,text/csv"
					required
				>

				<p class="description">
					<?php esc_html_e( 'CSV files only. Maximum file size: 5 MB.', 'family-gift-registry' ); ?>
				</p>

				<?php submit_button( __( 'Upload and preview', 'family-gift-registry' ) ); ?>
			</form>

			<?php
			if ( isset( $_GET['preview'] ) ) {
				$token = sanitize_text_field( wp_unslash( $_GET['preview'] ) );
				$this->render_preview( $token );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Render admin notices.
	 *
	 * @return void
	 */
	private function render_admin_notice() {
		if ( empty( $_GET['fgr_message'] ) ) {
			return;
		}

		$message = sanitize_key( wp_unslash( $_GET['fgr_message'] ) );

		$messages = array(
			'invalid_file' => array( 'error', __( 'The uploaded file is invalid. Please select a valid CSV file.', 'family-gift-registry' ) ),
			'wrong_headers' => array( 'error', __( 'The CSV column headings are incorrect or in the wrong order. Please use the supplied template.', 'family-gift-registry' ) ),
			'upload_error' => array( 'error', __( 'The file could not be uploaded. Please try again.', 'family-gift-registry' ) ),
			'preview_expired' => array( 'error', __( 'The import preview has expired. Please upload the CSV file again.', 'family-gift-registry' ) ),
			'import_complete' => array( 'success', __( 'The import has been completed.', 'family-gift-registry' ) ),
			'import_error' => array( 'error', __( 'The import could not be completed.', 'family-gift-registry' ) ),
		);

		if ( ! isset( $messages[ $message ] ) ) {
			return;
		}

		$type = $messages[ $message ][0];
		$text = $messages[ $message ][1];

		?>
		<div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible">
			<p><?php echo esc_html( $text ); ?></p>
		</div>
		<?php

		if ( 'import_complete' === $message ) {
			$imported = isset( $_GET['imported'] ) ? absint( $_GET['imported'] ) : 0;
			$excluded = isset( $_GET['excluded'] ) ? absint( $_GET['excluded'] ) : 0;

			echo '<div class="notice notice-info"><p>';
			printf(
				/* translators: 1: imported count, 2: excluded count */
				esc_html__( 'Imported: %1$d. Excluded: %2$d.', 'family-gift-registry' ),
				$imported,
				$excluded
			);
			echo '</p></div>';
		}
	}

	/**
	 * Download CSV template.
	 *
	 * @return void
	 */
	public function download_template() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to download this file.', 'family-gift-registry' ) );
		}

		check_admin_referer( 'fgr_download_template' );

		nocache_headers();

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=family-gift-registry-template.csv' );

		$output = fopen( 'php://output', 'w' );

		if ( false === $output ) {
			wp_die( esc_html__( 'Could not generate the CSV template.', 'family-gift-registry' ) );
		}

		fputcsv( $output, $this->headers, ',', '"', '\\' );

		fclose( $output );
		exit;
	}

	/**
	 * Handle CSV upload and create preview.
	 *
	 * @return void
	 */
	public function handle_upload() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to import gift lists.', 'family-gift-registry' ) );
		}

		check_admin_referer( 'fgr_upload_csv', 'fgr_upload_nonce' );

		if ( empty( $_FILES['fgr_csv_file'] ) || ! isset( $_FILES['fgr_csv_file']['tmp_name'] ) ) {
			$this->redirect_error( 'invalid_file' );
		}

		$file = $_FILES['fgr_csv_file'];

		if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
			$this->redirect_error( 'upload_error' );
		}

		if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			$this->redirect_error( 'invalid_file' );
		}

		if ( (int) $file['size'] > $this->max_file_size || 0 === (int) $file['size'] ) {
			$this->redirect_error( 'invalid_file' );
		}

		$filename = sanitize_file_name( $file['name'] );
		$extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );

		if ( 'csv' !== $extension ) {
			$this->redirect_error( 'invalid_file' );
		}

		/*
		 * Check the reported MIME type where possible.
		 * CSV files can be reported under several common MIME types.
		 */
		$mime = '';

		if ( function_exists( 'finfo_open' ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );

			if ( $finfo ) {
				$mime = finfo_file( $finfo, $file['tmp_name'] );
				finfo_close( $finfo );
			}
		}

		$allowed_mimes = array(
			'text/csv',
			'text/plain',
			'application/csv',
			'application/vnd.ms-excel',
			'application/octet-stream',
		);

		if ( '' !== $mime && ! in_array( $mime, $allowed_mimes, true ) ) {
			$this->redirect_error( 'invalid_file' );
		}

		$rows = $this->parse_csv( $file['tmp_name'] );

		if ( is_wp_error( $rows ) ) {
			$this->redirect_error( $rows->get_error_code() );
		}

		$token = wp_generate_password( 32, false, false );

		$transient_key = $this->get_transient_key( $token );

		set_transient(
			$transient_key,
			$rows,
			$this->preview_expiry
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'fgr-import',
					'preview' => rawurlencode( $token ),
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Parse and validate CSV file.
	 *
	 * @param string $filepath Temporary upload path.
	 * @return array|WP_Error
	 */
	private function parse_csv( $filepath ) {
		$handle = fopen( $filepath, 'r' );

		if ( false === $handle ) {
			return new WP_Error( 'invalid_file' );
		}

		$headers = fgetcsv( $handle, 0, ',', '"', '\\' );

		if ( false === $headers || ! is_array( $headers ) ) {
			fclose( $handle );
			return new WP_Error( 'wrong_headers' );
		}

		/*
		 * Remove UTF-8 BOM from the first header if present.
		 */
		if ( isset( $headers[0] ) ) {
			$headers[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $headers[0] );
		}

		$headers = array_map(
			function( $header ) {
				return strtoupper( trim( (string) $header ) );
			},
			$headers
		);

		if ( $headers !== $this->headers ) {
			fclose( $handle );
			return new WP_Error( 'wrong_headers' );
		}

		$rows = array();
		$seen = array();
		$row_number = 1;

		while ( false !== ( $csv_row = fgetcsv( $handle, 0, ',', '"', '\\' ) ) ) {
			$row_number++;

			/*
			 * Ignore completely empty rows.
			 */
			if ( array( null ) === $csv_row || array() === $csv_row ) {
				continue;
			}

			$all_empty = true;

			foreach ( $csv_row as $cell ) {
				if ( null !== $cell && '' !== trim( (string) $cell ) ) {
					$all_empty = false;
					break;
				}
			}

			if ( $all_empty ) {
				continue;
			}

			$record = array(
				'row'      => $row_number,
				'user_id'  => 0,
				'title'    => '',
				'occasion' => '',
				'url'      => '',
				'description' => '',
				'price'    => null,
				'valid'    => false,
				'errors'   => array(),
				'warnings' => array(),
			);

			if ( count( $csv_row ) !== count( $this->headers ) ) {
				$record['errors'][] = __( 'Incorrect number of columns. Expected six columns.', 'family-gift-registry' );
				$rows[] = $record;
				continue;
			}

			$user_raw        = trim( (string) $csv_row[0] );
			$title_raw       = trim( (string) $csv_row[1] );
			$occasion_raw    = trim( (string) $csv_row[2] );
			$url_raw         = trim( (string) $csv_row[3] );
			$description_raw = (string) $csv_row[4];
			$price_raw       = trim( (string) $csv_row[5] );

			/*
			 * Validate WordPress user ID.
			 */
			if ( '' === $user_raw || ! ctype_digit( $user_raw ) || (int) $user_raw < 1 ) {
				$record['errors'][] = __( 'USER must be a positive numerical WordPress user ID.', 'family-gift-registry' );
			} else {
				$user_id = (int) $user_raw;

				if ( ! get_userdata( $user_id ) ) {
					$record['errors'][] = sprintf(
						/* translators: %d: user ID */
						__( 'WordPress user ID %d does not exist.', 'family-gift-registry' ),
						$user_id
					);
				} else {
					$record['user_id'] = $user_id;
				}
			}

			/*
			 * Validate gift name.
			 */
			$title = sanitize_text_field( $title_raw );

			if ( '' === $title ) {
				$record['errors'][] = __( 'Gift name is required.', 'family-gift-registry' );
			} elseif ( strlen( $title ) > 200 ) {
				$record['errors'][] = __( 'Gift name exceeds 200 characters.', 'family-gift-registry' );
			} else {
				$record['title'] = $title;
			}

			/*
			 * Validate occasion.
			 */
			$allowed_occasions = apply_filters(
				'fgr_allowed_occasions',
				array( 'Christmas', 'Birthday', 'Other' )
			);

			if ( ! in_array( $occasion_raw, $allowed_occasions, true ) ) {
				$record['errors'][] = __( 'Occasion must be Christmas, Birthday or Other.', 'family-gift-registry' );
			} else {
				$record['occasion'] = $occasion_raw;
			}

			/*
			 * Validate optional product URL.
			 */
			if ( '' !== $url_raw ) {
				$url = esc_url_raw( $url_raw, array( 'http', 'https' ) );

				if ( ! $url || ! wp_http_validate_url( $url ) ) {
					$record['errors'][] = __( 'Product link must be a valid HTTP or HTTPS URL.', 'family-gift-registry' );
				} else {
					$record['url'] = $url;
				}
			}

			/*
			 * Sanitize optional description.
			 */
			$record['description'] = sanitize_textarea_field( $description_raw );

			/*
			 * Validate optional price.
			 */
			if ( '' !== $price_raw ) {
				$normalised_price = str_replace( ',', '.', $price_raw );

				if (
					! is_numeric( $normalised_price ) ||
					(float) $normalised_price < 0 ||
					(float) $normalised_price > 99999999.99
				) {
					$record['errors'][] = __( 'Price must be a valid non-negative amount.', 'family-gift-registry' );
				} else {
					$record['price'] = number_format( (float) $normalised_price, 2, '.', '' );
				}
			}

			/*
			 * Identify duplicates against existing gifts.
			 * Duplicates are warnings, not errors.
			 */
			if ( empty( $record['errors'] ) ) {
				$duplicate_key = $record['user_id'] . '|' . strtolower( $record['title'] ) . '|' . $record['occasion'];

				if ( isset( $seen[ $duplicate_key ] ) ) {
					$record['warnings'][] = sprintf(
						/* translators: %d: CSV row number */
						__( 'Possible duplicate of CSV row %d.', 'family-gift-registry' ),
						$seen[ $duplicate_key ]
					);
				} else {
					$seen[ $duplicate_key ] = $row_number;
				}

				if ( $this->existing_gift_exists( $record['user_id'], $record['title'], $record['occasion'] ) ) {
					$record['warnings'][] = __( 'A gift with the same owner, name and occasion already exists.', 'family-gift-registry' );
				}
			}

			$record['valid'] = empty( $record['errors'] );

			$rows[] = $record;

			/*
			 * Limit the number of records processed in one upload.
			 */
			if ( count( $rows ) >= 1000 ) {
				$rows[] = array(
					'row'      => $row_number,
					'valid'    => false,
					'errors'   => array( __( 'Import stopped at the 1,000-row limit.', 'family-gift-registry' ) ),
					'warnings' => array(),
				);
				break;
			}
		}

		fclose( $handle );

		if ( empty( $rows ) ) {
			return new WP_Error( 'invalid_file' );
		}

		return $rows;
	}

	/**
	 * Check whether an equivalent gift already exists.
	 *
	 * @param int    $user_id Owner ID.
	 * @param string $title Gift title.
	 * @param string $occasion Occasion.
	 * @return bool
	 */
	private function existing_gift_exists( $user_id, $title, $occasion ) {
		global $wpdb;

		$table = $wpdb->prefix . 'family_gifts';

		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table}
				WHERE owner_id = %d
				AND LOWER(title) = LOWER(%s)
				AND occasion = %s
				LIMIT 1",
				$user_id,
				$title,
				$occasion
			)
		);

		return ! empty( $existing );
	}

	/**
	 * Render CSV preview.
	 *
	 * @param string $token Preview token.
	 * @return void
	 */
	private function render_preview( $token ) {
		$rows = get_transient( $this->get_transient_key( $token ) );

		if ( false === $rows || ! is_array( $rows ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'This preview has expired. Please upload your CSV file again.', 'family-gift-registry' ) . '</p></div>';
			return;
		}

		$valid_count   = 0;
		$invalid_count = 0;
		$warning_count = 0;

		foreach ( $rows as $row ) {
			if ( ! empty( $row['valid'] ) ) {
				$valid_count++;
			} else {
				$invalid_count++;
			}

			if ( ! empty( $row['warnings'] ) ) {
				$warning_count++;
			}
		}

		?>
		<hr>

		<h2><?php esc_html_e( 'Step 3: Review import preview', 'family-gift-registry' ); ?></h2>

		<p><?php esc_html_e( 'Review every row before confirming the import. Invalid rows will not be imported. Duplicate warnings do not prevent importing.', 'family-gift-registry' ); ?></p>

		<table class="widefat striped" style="max-width:1100px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'CSV row', 'family-gift-registry' ); ?></th>
					<th><?php esc_html_e( 'User ID', 'family-gift-registry' ); ?></th>
					<th><?php esc_html_e( 'Gift name', 'family-gift-registry' ); ?></th>
					<th><?php esc_html_e( 'Occasion', 'family-gift-registry' ); ?></th>
					<th><?php esc_html_e( 'Price', 'family-gift-registry' ); ?></th>
					<th><?php esc_html_e( 'Result', 'family-gift-registry' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo isset( $row['row'] ) ? esc_html( $row['row'] ) : '—'; ?></td>
						<td><?php echo isset( $row['user_id'] ) && $row['user_id'] ? esc_html( $row['user_id'] ) : '—'; ?></td>
						<td><?php echo isset( $row['title'] ) ? esc_html( $row['title'] ) : '—'; ?></td>
						<td><?php echo isset( $row['occasion'] ) ? esc_html( $row['occasion'] ) : '—'; ?></td>
						<td>
							<?php
							echo isset( $row['price'] ) && null !== $row['price']
								? esc_html( '£' . $row['price'] )
								: '—';
							?>
						</td>
						<td>
							<?php if ( ! empty( $row['valid'] ) ) : ?>
								<strong style="color:#008a20;"><?php esc_html_e( 'Valid', 'family-gift-registry' ); ?></strong>
							<?php else : ?>
								<strong style="color:#b32d2e;"><?php esc_html_e( 'Excluded', 'family-gift-registry' ); ?></strong>
							<?php endif; ?>

							<?php if ( ! empty( $row['errors'] ) ) : ?>
								<ul style="margin:4px 0 0 18px;list-style:disc;">
									<?php foreach ( $row['errors'] as $error ) : ?>
										<li style="color:#b32d2e;"><?php echo esc_html( $error ); ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>

							<?php if ( ! empty( $row['warnings'] ) ) : ?>
								<ul style="margin:4px 0 0 18px;list-style:disc;">
									<?php foreach ( $row['warnings'] as $warning ) : ?>
										<li style="color:#996800;"><?php echo esc_html( $warning ); ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<p>
			<strong><?php esc_html_e( 'Preview summary:', 'family-gift-registry' ); ?></strong>
			<?php
			printf(
				/* translators: 1: valid rows, 2: invalid rows, 3: rows with warnings */
				esc_html__( '%1$d valid rows, %2$d excluded rows, %3$d rows with duplicate warnings.', 'family-gift-registry' ),
				$valid_count,
				$invalid_count,
				$warning_count
			);
			?>
		</p>

		<?php if ( $valid_count > 0 ) : ?>

			<h3><?php esc_html_e( 'Step 4: Confirm import', 'family-gift-registry' ); ?></h3>

			<p>
				<?php esc_html_e( 'Confirming will add all valid rows to the family gift list. Invalid rows will be excluded. Existing records will not be overwritten or deleted.', 'family-gift-registry' ); ?>
			</p>

			<p>
				<strong><?php esc_html_e( 'Duplicate warning:', 'family-gift-registry' ); ?></strong>
				<?php esc_html_e( 'Rows marked as possible duplicates will still be imported if you confirm. Review these carefully before proceeding.', 'family-gift-registry' ); ?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fgr_confirm_import">
				<input type="hidden" name="preview_token" value="<?php echo esc_attr( $token ); ?>">
				<?php wp_nonce_field( 'fgr_confirm_import_' . $token, 'fgr_confirm_nonce' ); ?>

				<p>
					<label>
						<input type="checkbox" name="fgr_confirm_understood" value="1" required>
						<?php esc_html_e( 'I have reviewed the preview and understand that valid rows will be added to the gift registry.', 'family-gift-registry' ); ?>
					</label>
				</p>

				<?php submit_button( __( 'Confirm and import valid gifts', 'family-gift-registry' ), 'primary' ); ?>
			</form>

		<?php else : ?>

			<p><strong><?php esc_html_e( 'There are no valid rows to import. Correct the CSV file and upload it again.', 'family-gift-registry' ); ?></strong></p>

		<?php endif; ?>

		<?php
	}

	/**
	 * Confirm and execute import.
	 *
	 * @return void
	 */
	public function confirm_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to import gift lists.', 'family-gift-registry' ) );
		}

		$token = isset( $_POST['preview_token'] )
			? sanitize_text_field( wp_unslash( $_POST['preview_token'] ) )
			: '';

		if ( '' === $token || ! preg_match( '/^[a-zA-Z0-9]{32}$/', $token ) ) {
			$this->redirect_error( 'preview_expired' );
		}

		check_admin_referer( 'fgr_confirm_import_' . $token, 'fgr_confirm_nonce' );

		if ( empty( $_POST['fgr_confirm_understood'] ) ) {
			$this->redirect_error( 'import_error' );
		}

		$transient_key = $this->get_transient_key( $token );
		$rows          = get_transient( $transient_key );

		if ( false === $rows || ! is_array( $rows ) ) {
			$this->redirect_error( 'preview_expired' );
		}

		global $wpdb;

		$table       = $wpdb->prefix . 'family_gifts';
		$now         = current_time( 'mysql' );
		$imported    = 0;
		$excluded    = 0;

		foreach ( $rows as $row ) {
			if ( empty( $row['valid'] ) ) {
				$excluded++;
				continue;
			}

			/*
			 * Recheck the user exists before inserting.
			 */
			if ( empty( $row['user_id'] ) || ! get_userdata( (int) $row['user_id'] ) ) {
				$excluded++;
				continue;
			}

			$inserted = $wpdb->insert(
				$table,
				array(
					'owner_id'    => (int) $row['user_id'],
					'occasion'    => $row['occasion'],
					'title'       => $row['title'],
					'description' => $row['description'],
					'product_url' => $row['url'],
					'price'       => $row['price'],
					'created_at'  => $now,
					'updated_at'  => $now,
				),
				array(
					'%d',
					'%s',
					'%s',
					'%s',
					'%s',
					'%f',
					'%s',
					'%s',
				)
			);

			if ( false === $inserted ) {
				$excluded++;
			} else {
				$imported++;
			}
		}

		/*
		 * Delete the preview after processing to prevent replay.
		 */
		delete_transient( $transient_key );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => 'fgr-import',
					'fgr_message' => 'import_complete',
					'imported'    => $imported,
					'excluded'    => $excluded,
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Generate transient key for a preview token.
	 *
	 * @param string $token Preview token.
	 * @return string
	 */
	private function get_transient_key( $token ) {
		return 'fgr_import_preview_' . get_current_user_id() . '_' . hash( 'sha256', $token );
	}

	/**
	 * Redirect to importer page with an error message.
	 *
	 * @param string $message Message key.
	 * @return void
	 */
	private function redirect_error( $message ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => 'fgr-import',
					'fgr_message' => sanitize_key( $message ),
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}
}