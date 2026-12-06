<?php
/**
 * Main plugin class.
 *
 * @package FamilyGiftRegistry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin controller.
 */
final class FGR_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var FGR_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get plugin instance.
	 *
	 * @return FGR_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'maybe_upgrade_database' ) );
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_action( 'init', array( $this, 'handle_frontend_actions' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );

		// Initialise the separate CSV importer.
		new FGR_Importer();
	}

	/**
	 * Enqueue frontend stylesheet.
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		wp_enqueue_style(
			'family-gift-registry',
			FGR_URL . 'css/family-gift-registry.css',
			array(),
			FGR_VERSION
		);
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'family-gift-registry', false, dirname( plugin_basename( FGR_FILE ) ) . '/languages' );
	}

	/**
	 * Check whether the database needs upgrading.
	 *
	 * @return void
	 */
	public function maybe_upgrade_database() {
		if ( get_option( 'fgr_db_version' ) !== FGR_DB_VERSION ) {
			self::activate();
		}
	}

	/**
	 * Activate plugin and create/update database schema.
	 *
	 * @return void
	 */
	public static function activate() {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$gifts_table     = $wpdb->prefix . 'family_gifts';
		$claims_table    = $wpdb->prefix . 'family_gift_claims';

		$sql_gifts = "CREATE TABLE {$gifts_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			owner_id bigint(20) unsigned NOT NULL,
			occasion varchar(100) NOT NULL DEFAULT 'Christmas',
			title varchar(200) NOT NULL,
			description text NOT NULL,
			product_url varchar(2048) NOT NULL DEFAULT '',
			price decimal(10,2) NULL DEFAULT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY owner_id (owner_id),
			KEY occasion (occasion),
			KEY created_at (created_at)
		) {$charset_collate};";

		$sql_claims = "CREATE TABLE {$claims_table} (
			gift_id bigint(20) unsigned NOT NULL,
			claimed_by bigint(20) unsigned NOT NULL,
			claimed_at datetime NOT NULL,
			PRIMARY KEY  (gift_id),
			KEY claimed_by (claimed_by)
		) {$charset_collate};";

		dbDelta( $sql_gifts );
		dbDelta( $sql_claims );

		update_option( 'fgr_db_version', FGR_DB_VERSION );

		add_option( 'fgr_settings', array(
			'email_notifications' => 0,
			'delete_data_on_uninstall' => 0,
		) );

		// Ensure the database schema is created before a shortcode is used.
		flush_rewrite_rules();
	}

	/**
	 * Deactivate plugin.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Register shortcodes.
	 *
	 * @return void
	 */
	public function register_shortcodes() {
		add_shortcode( 'family_gift_registry', array( $this, 'render_registry' ) );
		add_shortcode( 'family_gift_add', array( $this, 'render_add_form' ) );
		add_shortcode( 'family_gift_list', array( $this, 'render_gift_list' ) );
	}

	/**
	 * Register admin menu.
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		add_options_page(
			__( 'Family Gift Registry', 'family-gift-registry' ),
			__( 'Family Gift Registry', 'family-gift-registry' ),
			'manage_options',
			'family-gift-registry',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'fgr_settings_group',
			'fgr_settings',
			array( $this, 'sanitize_settings' )
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $settings Submitted settings.
	 * @return array
	 */
	public function sanitize_settings( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();

		return array(
			'email_notifications'      => empty( $settings['email_notifications'] ) ? 0 : 1,
			'delete_data_on_uninstall' => empty( $settings['delete_data_on_uninstall'] ) ? 0 : 1,
		);
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = get_option( 'fgr_settings', array() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Family Gift Registry', 'family-gift-registry' ); ?></h1>
			<p><?php esc_html_e( 'Configure family gift-list notifications and data retention.', 'family-gift-registry' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'fgr_settings_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Email notifications', 'family-gift-registry' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="fgr_settings[email_notifications]" value="1" <?php checked( ! empty( $settings['email_notifications'] ) ); ?>>
								<?php esc_html_e( 'Email all other registered family members when a new gift is added', 'family-gift-registry' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Uses the WordPress mail system (wp_mail). The submitter is excluded.', 'family-gift-registry' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Uninstall data retention', 'family-gift-registry' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="fgr_settings[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $settings['delete_data_on_uninstall'] ) ); ?>>
								<?php esc_html_e( 'Delete gift and claim tables when the plugin is uninstalled', 'family-gift-registry' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'By default, uninstalling the plugin preserves family data.', 'family-gift-registry' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Show schema warning if needed.
	 *
	 * @return void
	 */
	public function admin_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( get_option( 'fgr_db_version' ) !== FGR_DB_VERSION ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Family Gift Registry database update required. Deactivate and reactivate the plugin, or contact the administrator.', 'family-gift-registry' ) . '</p></div>';
		}
	}

	/**
	 * Handle all front-end form submissions.
	 *
	 * @return void
	 */
	public function handle_frontend_actions() {
		if ( empty( $_POST['fgr_action'] ) ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			$this->redirect_with_notice( 'login_required' );
		}

		$action = sanitize_key( wp_unslash( $_POST['fgr_action'] ) );
		$nonce  = isset( $_POST['fgr_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['fgr_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'fgr_frontend_action' ) ) {
			$this->redirect_with_notice( 'security_error' );
		}

		switch ( $action ) {
			case 'add':
				$this->add_gift();
				break;

			case 'update':
				$this->update_gift();
				break;

			case 'delete':
				$this->delete_gift();
				break;

			case 'toggle_claim':
				$this->toggle_claim();
				break;
		}
	}

	/**
	 * Add gift record.
	 *
	 * @return void
	 */
	private function add_gift() {
		global $wpdb;

		$data = $this->get_gift_form_data();

		if ( is_wp_error( $data ) ) {
			$this->redirect_with_notice( 'invalid_data' );
		}

		$table = $wpdb->prefix . 'family_gifts';
		$now   = current_time( 'mysql' );

		$inserted = $wpdb->insert(
			$table,
			array(
				'owner_id'    => get_current_user_id(),
				'occasion'    => $data['occasion'],
				'title'       => $data['title'],
				'description' => $data['description'],
				'product_url' => $data['product_url'],
				'price'       => $data['price'],
				'created_at'  => $now,
				'updated_at'  => $now,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%f', '%s', '%s' )
		);

		if ( false === $inserted ) {
			$this->redirect_with_notice( 'save_error' );
		}

		$this->send_new_gift_notifications( (int) $wpdb->insert_id, get_current_user_id(), $data );
		$this->redirect_with_notice( 'added' );
	}

	/**
	 * Update an owned gift.
	 *
	 * @return void
	 */
	private function update_gift() {
		global $wpdb;

		$gift_id = isset( $_POST['gift_id'] ) ? absint( $_POST['gift_id'] ) : 0;
		$gift    = $this->get_gift( $gift_id );

		if ( ! $gift || ( (int) $gift->owner_id !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			$this->redirect_with_notice( 'not_allowed' );
		}

		$data = $this->get_gift_form_data();

		if ( is_wp_error( $data ) ) {
			$this->redirect_with_notice( 'invalid_data' );
		}

		$wpdb->update(
			$wpdb->prefix . 'family_gifts',
			array(
				'occasion'    => $data['occasion'],
				'title'       => $data['title'],
				'description' => $data['description'],
				'product_url' => $data['product_url'],
				'price'       => $data['price'],
				'updated_at'  => current_time( 'mysql' ),
			),
			array( 'id' => $gift_id ),
			array( '%s', '%s', '%s', '%s', '%f', '%s' ),
			array( '%d' )
		);

		$this->redirect_with_notice( 'updated' );
	}

	/**
	 * Delete an owned gift and its claim.
	 *
	 * @return void
	 */
	private function delete_gift() {
		global $wpdb;

		$gift_id = isset( $_POST['gift_id'] ) ? absint( $_POST['gift_id'] ) : 0;
		$gift    = $this->get_gift( $gift_id );

		if ( ! $gift || ( (int) $gift->owner_id !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			$this->redirect_with_notice( 'not_allowed' );
		}

		$wpdb->delete( $wpdb->prefix . 'family_gift_claims', array( 'gift_id' => $gift_id ), array( '%d' ) );
		$wpdb->delete( $wpdb->prefix . 'family_gifts', array( 'id' => $gift_id ), array( '%d' ) );

		$this->redirect_with_notice( 'deleted' );
	}

	/**
	 * Toggle taken status for another member's gift.
	 *
	 * @return void
	 */
	private function toggle_claim() {
		global $wpdb;

		$gift_id = isset( $_POST['gift_id'] ) ? absint( $_POST['gift_id'] ) : 0;
		$gift    = $this->get_gift( $gift_id );

		if ( ! $gift || (int) $gift->owner_id === get_current_user_id() ) {
			$this->redirect_with_notice( 'not_allowed' );
		}

		$claims_table = $wpdb->prefix . 'family_gift_claims';
		$existing     = $wpdb->get_var( $wpdb->prepare( "SELECT gift_id FROM {$claims_table} WHERE gift_id = %d", $gift_id ) );

		if ( $existing ) {
			$wpdb->delete(
				$claims_table,
				array(
					'gift_id'    => $gift_id,
					'claimed_by' => get_current_user_id(),
				),
				array( '%d', '%d' )
			);
		} else {
			$wpdb->insert(
				$claims_table,
				array(
					'gift_id'    => $gift_id,
					'claimed_by' => get_current_user_id(),
					'claimed_at' => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%s' )
			);
		}

		$this->redirect_with_notice( 'claim_updated' );
	}

	/**
	 * Validate and sanitize submitted gift fields.
	 *
	 * @return array|WP_Error
	 */
	private function get_gift_form_data() {
		$title       = isset( $_POST['gift_title'] ) ? sanitize_text_field( wp_unslash( $_POST['gift_title'] ) ) : '';
		$occasion    = isset( $_POST['gift_occasion'] ) ? sanitize_text_field( wp_unslash( $_POST['gift_occasion'] ) ) : '';
		$description = isset( $_POST['gift_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['gift_description'] ) ) : '';
		$product_url = isset( $_POST['gift_url'] ) ? esc_url_raw( wp_unslash( $_POST['gift_url'] ), array( 'http', 'https' ) ) : '';
		$price_raw   = isset( $_POST['gift_price'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['gift_price'] ) ) ) : '';

		$allowed_occasions = apply_filters( 'fgr_allowed_occasions', array( 'Christmas', 'Birthday', 'Other' ) );

		if ( '' === $title || strlen( $title ) > 200 || ! in_array( $occasion, $allowed_occasions, true ) ) {
			return new WP_Error( 'invalid_gift', __( 'Please provide a gift name and select a valid occasion.', 'family-gift-registry' ) );
		}

		if ( '' !== $product_url && ! wp_http_validate_url( $product_url ) ) {
			return new WP_Error( 'invalid_url', __( 'Please enter a valid http or https product link.', 'family-gift-registry' ) );
		}

		$price = null;

		if ( '' !== $price_raw ) {
			$normalised = str_replace( ',', '.', $price_raw );

			if ( ! is_numeric( $normalised ) || (float) $normalised < 0 || (float) $normalised > 99999999.99 ) {
				return new WP_Error( 'invalid_price', __( 'Please enter a valid non-negative price.', 'family-gift-registry' ) );
			}

			$price = number_format( (float) $normalised, 2, '.', '' );
		}

		return array(
			'title'       => $title,
			'occasion'    => $occasion,
			'description' => $description,
			'product_url' => $product_url,
			'price'       => $price,
		);
	}

	/**
	 * Fetch a gift.
	 *
	 * @param int $gift_id Gift ID.
	 * @return object|null
	 */
	private function get_gift( $gift_id ) {
		global $wpdb;

		if ( ! $gift_id ) {
			return null;
		}

		$table = $wpdb->prefix . 'family_gifts';

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $gift_id ) );
	}

	/**
	 * Send notifications to all other registered users when enabled.
	 *
	 * @param int   $gift_id Gift ID.
	 * @param int   $owner_id Owner ID.
	 * @param array $data Gift data.
	 * @return void
	 */
	private function send_new_gift_notifications( $gift_id, $owner_id, $data ) {
		$settings = get_option( 'fgr_settings', array() );

		if ( empty( $settings['email_notifications'] ) ) {
			return;
		}

		$owner = get_userdata( $owner_id );
		$users = get_users(
			array(
				'fields'  => array( 'ID', 'user_email' ),
				'exclude' => array( $owner_id ),
			)
		);

		if ( empty( $users ) ) {
			return;
		}

		$subject = sprintf(
			/* translators: %s: gift title */
			__( 'New family gift idea: %s', 'family-gift-registry' ),
			$data['title']
		);

		$body  = __( 'A new gift idea has been added to the family gift registry.', 'family-gift-registry' ) . "\n\n";
		$body .= sprintf( __( 'Added by: %s', 'family-gift-registry' ), $owner ? $owner->display_name : __( 'Family member', 'family-gift-registry' ) ) . "\n";
		$body .= sprintf( __( 'Gift: %s', 'family-gift-registry' ), $data['title'] ) . "\n";
		$body .= sprintf( __( 'Occasion: %s', 'family-gift-registry' ), $data['occasion'] ) . "\n";

		if ( '' !== $data['description'] ) {
			$body .= sprintf( __( 'Description: %s', 'family-gift-registry' ), $data['description'] ) . "\n";
		}

		if ( null !== $data['price'] ) {
			$body .= sprintf( __( 'Price: £%s', 'family-gift-registry' ), $data['price'] ) . "\n";
		}

		if ( '' !== $data['product_url'] ) {
			$body .= sprintf( __( 'Product link: %s', 'family-gift-registry' ), $data['product_url'] ) . "\n";
		}

		$body .= "\n" . __( 'Log in to view the family gift registry.', 'family-gift-registry' ) . "\n";
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		foreach ( $users as $user ) {
			if ( is_email( $user->user_email ) ) {
				wp_mail( $user->user_email, $subject, $body, $headers );
			}
		}
	}

	/**
	 * Render combined registry.
	 *
	 * @return string
	 */
	public function render_registry() {
		if ( ! is_user_logged_in() ) {
			return $this->login_message();
		}

		return '<div class="fgr-registry">' . $this->render_notice() . $this->render_add_form() . $this->render_gift_list() . '</div>';
	}

	/**
	 * Render add gift form.
	 *
	 * @return string
	 */
	public function render_add_form() {
		if ( ! is_user_logged_in() ) {
			return $this->login_message();
		}

		ob_start();
		?>
		<section class="fgr-section fgr-add-section">
			<h2><?php esc_html_e( 'Add a gift idea', 'family-gift-registry' ); ?></h2>

			<form method="post" class="fgr-form">
				<?php $this->nonce_field(); ?>
				<input type="hidden" name="fgr_action" value="add">

				<p>
					<label for="fgr-gift-title"><?php esc_html_e( 'Gift name', 'family-gift-registry' ); ?> *</label>
					<input id="fgr-gift-title" type="text" name="gift_title" maxlength="200" required>
				</p>

				<p>
					<label for="fgr-gift-occasion"><?php esc_html_e( 'Occasion', 'family-gift-registry' ); ?></label>
					<select id="fgr-gift-occasion" name="gift_occasion" required>
						<option value="Christmas"><?php esc_html_e( 'Christmas', 'family-gift-registry' ); ?></option>
						<option value="Birthday"><?php esc_html_e( 'Birthday', 'family-gift-registry' ); ?></option>
						<option value="Other"><?php esc_html_e( 'Other', 'family-gift-registry' ); ?></option>
					</select>
				</p>

				<p>
					<label for="fgr-gift-url"><?php esc_html_e( 'Product link', 'family-gift-registry' ); ?></label>
					<input id="fgr-gift-url" type="url" name="gift_url" maxlength="2048" placeholder="https://">
				</p>

				<p>
					<label for="fgr-gift-description"><?php esc_html_e( 'Description', 'family-gift-registry' ); ?></label>
					<textarea id="fgr-gift-description" name="gift_description" rows="3"></textarea>
					<small class="fgr-field-description"><?php esc_html_e( 'Use this to state any size, colour or specific configurations required.', 'family-gift-registry' ); ?></small>
				</p>

				<p>
					<label for="fgr-gift-price"><?php esc_html_e( 'Approximate price (£)', 'family-gift-registry' ); ?></label>
					<input id="fgr-gift-price" type="number" name="gift_price" min="0" max="99999999.99" step="0.01">
				</p>

				<p><button type="submit"><?php esc_html_e( 'Add gift idea', 'family-gift-registry' ); ?></button></p>
			</form>
		</section>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render gift list and filters.
	 *
	 * @return string
	 */
	public function render_gift_list() {
		if ( ! is_user_logged_in() ) {
			return $this->login_message();
		}

		global $wpdb;

		$current_user = get_current_user_id();
		$gifts_table  = $wpdb->prefix . 'family_gifts';
		$claims_table = $wpdb->prefix . 'family_gift_claims';

		$filter_user  = isset( $_GET['fgr_user'] ) ? absint( $_GET['fgr_user'] ) : 0;
		$filter_occ   = isset( $_GET['fgr_occasion'] ) ? sanitize_text_field( wp_unslash( $_GET['fgr_occasion'] ) ) : '';
		$filter_taken = isset( $_GET['fgr_taken'] ) ? sanitize_key( wp_unslash( $_GET['fgr_taken'] ) ) : '';

		$where  = array();
		$params = array();

		if ( $filter_user ) {
			$where[]  = 'g.owner_id = %d';
			$params[] = $filter_user;
		}

		if ( in_array( $filter_occ, array( 'Christmas', 'Birthday', 'Other' ), true ) ) {
			$where[]  = 'g.occasion = %s';
			$params[] = $filter_occ;
		}

		$where_sql = $where ? 'WHERE ' . implode( ' AND ', $where ) : '';

		$sql = "SELECT g.*, u.display_name,
			CASE WHEN g.owner_id = %d THEN NULL
				WHEN c.gift_id IS NULL THEN 0 ELSE 1 END AS is_taken,
			CASE WHEN c.claimed_by = %d THEN 1 ELSE 0 END AS claimed_by_current_user
			FROM {$gifts_table} g
			LEFT JOIN {$wpdb->users} u ON u.ID = g.owner_id
			LEFT JOIN {$claims_table} c ON c.gift_id = g.id
			{$where_sql}
			ORDER BY g.created_at DESC, g.id DESC";

		$query_params = array_merge( array( $current_user, $current_user ), $params );
		$prepared     = $wpdb->prepare( $sql, $query_params );
		$gifts        = $wpdb->get_results( $prepared );

		if ( 'taken' === $filter_taken ) {
			$gifts = array_filter(
				$gifts,
				function( $gift ) use ( $current_user ) {
					return (int) $gift->owner_id !== $current_user && 1 === (int) $gift->is_taken;
				}
			);
		} elseif ( 'available' === $filter_taken ) {
			$gifts = array_filter(
				$gifts,
				function( $gift ) use ( $current_user ) {
					return (int) $gift->owner_id !== $current_user && 0 === (int) $gift->is_taken;
				}
			);
		}

		$users = get_users(
			array(
				'orderby' => 'display_name',
				'order'   => 'ASC',
				'fields'  => array( 'ID', 'display_name' ),
			)
		);

		ob_start();
		?>
		<section class="fgr-section fgr-list-section">
			<h2><?php esc_html_e( 'Family gift list', 'family-gift-registry' ); ?></h2>

			<form method="get" class="fgr-filters">
				<p>
					<label for="fgr-filter-user"><?php esc_html_e( 'Family member', 'family-gift-registry' ); ?></label>
					<select id="fgr-filter-user" name="fgr_user">
						<option value="0"><?php esc_html_e( 'Everyone', 'family-gift-registry' ); ?></option>
						<?php foreach ( $users as $user ) : ?>
							<option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( $filter_user, $user->ID ); ?>><?php echo esc_html( $user->display_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>

				<p>
					<label for="fgr-filter-occasion"><?php esc_html_e( 'Occasion', 'family-gift-registry' ); ?></label>
					<select id="fgr-filter-occasion" name="fgr_occasion">
						<option value=""><?php esc_html_e( 'All occasions', 'family-gift-registry' ); ?></option>
						<option value="Christmas" <?php selected( $filter_occ, 'Christmas' ); ?>><?php esc_html_e( 'Christmas', 'family-gift-registry' ); ?></option>
						<option value="Birthday" <?php selected( $filter_occ, 'Birthday' ); ?>><?php esc_html_e( 'Birthday', 'family-gift-registry' ); ?></option>
						<option value="Other" <?php selected( $filter_occ, 'Other' ); ?>><?php esc_html_e( 'Other', 'family-gift-registry' ); ?></option>
					</select>
				</p>

				<p>
					<label for="fgr-filter-taken"><?php esc_html_e( 'Availability', 'family-gift-registry' ); ?></label>
					<select id="fgr-filter-taken" name="fgr_taken">
						<option value=""><?php esc_html_e( 'All', 'family-gift-registry' ); ?></option>
						<option value="available" <?php selected( $filter_taken, 'available' ); ?>><?php esc_html_e( 'Available', 'family-gift-registry' ); ?></option>
						<option value="taken" <?php selected( $filter_taken, 'taken' ); ?>><?php esc_html_e( 'Taken', 'family-gift-registry' ); ?></option>
					</select>
				</p>

				<p>
					<button type="submit"><?php esc_html_e( 'Filter', 'family-gift-registry' ); ?></button>
					<a href="<?php echo esc_url( remove_query_arg( array( 'fgr_user', 'fgr_occasion', 'fgr_taken' ) ) ); ?>"><?php esc_html_e( 'Reset', 'family-gift-registry' ); ?></a>
				</p>
			</form>

			<?php if ( empty( $gifts ) ) : ?>
				<p><?php esc_html_e( 'No gift ideas found.', 'family-gift-registry' ); ?></p>
			<?php else : ?>
				<div class="fgr-table-wrap">
					<table class="fgr-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Taken', 'family-gift-registry' ); ?></th>
								<th><?php esc_html_e( 'Added by', 'family-gift-registry' ); ?></th>
								<th><?php esc_html_e( 'Occasion', 'family-gift-registry' ); ?></th>
								<th><?php esc_html_e( 'Gift', 'family-gift-registry' ); ?></th>
								<th><?php esc_html_e( 'Description', 'family-gift-registry' ); ?></th>
								<th><?php esc_html_e( 'Price', 'family-gift-registry' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'family-gift-registry' ); ?></th>
							</tr>
						</thead>

						<tbody>
							<?php foreach ( $gifts as $gift ) : ?>
								<tr>
									<td>
										<?php if ( (int) $gift->owner_id === $current_user ) : ?>
											<span aria-label="<?php esc_attr_e( 'Hidden from the gift owner', 'family-gift-registry' ); ?>">—</span>
										<?php else : ?>

											<?php
											$checkbox_class = 'fgr-checkbox-available';
											$checkbox_title = __( 'Available to reserve', 'family-gift-registry' );

											if ( 1 === (int) $gift->claimed_by_current_user ) {
												$checkbox_class = 'fgr-checkbox-own';
												$checkbox_title = __( 'Reserved by you. Tick to release', 'family-gift-registry' );
											} elseif ( 1 === (int) $gift->is_taken ) {
												$checkbox_class = 'fgr-checkbox-other';
												$checkbox_title = __( 'Reserved by another family member', 'family-gift-registry' );
											}
											?>

											<form method="post" class="fgr-claim-form">
												<?php $this->nonce_field(); ?>
												<input type="hidden" name="fgr_action" value="toggle_claim">
												<input type="hidden" name="gift_id" value="<?php echo esc_attr( $gift->id ); ?>">

												<label>
													<input
														type="checkbox"
														class="<?php echo esc_attr( $checkbox_class ); ?>"
														title="<?php echo esc_attr( $checkbox_title ); ?>"
														name="taken"
														value="1"
														<?php checked( 1, (int) $gift->is_taken ); ?>
														<?php disabled( 1 === (int) $gift->is_taken && 1 !== (int) $gift->claimed_by_current_user ); ?>
														onchange="this.form.submit()"
														aria-label="<?php esc_attr_e( 'Mark this gift as taken', 'family-gift-registry' ); ?>"
													>
													<span class="screen-reader-text"><?php esc_html_e( 'Taken', 'family-gift-registry' ); ?></span>
												</label>
											</form>
										<?php endif; ?>
									</td>

									<td><?php echo esc_html( $gift->display_name ? $gift->display_name : __( 'Family member', 'family-gift-registry' ) ); ?></td>
									<td><?php echo esc_html( $gift->occasion ); ?></td>

									<td>
										<strong><?php echo esc_html( $gift->title ); ?></strong>

										<?php if ( $gift->product_url ) : ?>
											<br>
											<a href="<?php echo esc_url( $gift->product_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View product', 'family-gift-registry' ); ?></a>
										<?php endif; ?>
									</td>

									<td><?php echo esc_html( $gift->description ); ?></td>
									<td><?php echo null !== $gift->price ? esc_html( '£' . number_format( (float) $gift->price, 2 ) ) : '—'; ?></td>

									<td>
										<?php if ( (int) $gift->owner_id === $current_user || current_user_can( 'manage_options' ) ) : ?>
											<details class="fgr-edit-details">
												<summary><?php esc_html_e( 'Edit', 'family-gift-registry' ); ?></summary>
												<?php $this->render_edit_form( $gift ); ?>
											</details>

											<form method="post" class="fgr-delete-form" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this gift idea?', 'family-gift-registry' ) ); ?>');">
												<?php $this->nonce_field(); ?>
												<input type="hidden" name="fgr_action" value="delete">
												<input type="hidden" name="gift_id" value="<?php echo esc_attr( $gift->id ); ?>">
												<button type="submit" class="fgr-link-button"><?php esc_html_e( 'Delete', 'family-gift-registry' ); ?></button>
											</form>
										<?php else : ?>
											<span aria-hidden="true">—</span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
		<?php

		return ob_get_clean();
	}

	/**
	 * Render edit form for an owned gift.
	 *
	 * @param object $gift Gift record.
	 * @return void
	 */
	private function render_edit_form( $gift ) {
		?>
		<form method="post" class="fgr-form fgr-edit-form">
			<?php $this->nonce_field(); ?>
			<input type="hidden" name="fgr_action" value="update">
			<input type="hidden" name="gift_id" value="<?php echo esc_attr( $gift->id ); ?>">

			<p>
				<label>
					<?php esc_html_e( 'Gift name', 'family-gift-registry' ); ?>
					<input type="text" name="gift_title" maxlength="200" value="<?php echo esc_attr( $gift->title ); ?>" required>
				</label>
			</p>

			<p>
				<label>
					<?php esc_html_e( 'Occasion', 'family-gift-registry' ); ?>
					<select name="gift_occasion">
						<option value="Christmas" <?php selected( $gift->occasion, 'Christmas' ); ?>><?php esc_html_e( 'Christmas', 'family-gift-registry' ); ?></option>
						<option value="Birthday" <?php selected( $gift->occasion, 'Birthday' ); ?>><?php esc_html_e( 'Birthday', 'family-gift-registry' ); ?></option>
						<option value="Other" <?php selected( $gift->occasion, 'Other' ); ?>><?php esc_html_e( 'Other', 'family-gift-registry' ); ?></option>
					</select>
				</label>
			</p>

			<p>
				<label>
					<?php esc_html_e( 'Product link', 'family-gift-registry' ); ?>
					<input type="url" name="gift_url" value="<?php echo esc_attr( $gift->product_url ); ?>">
				</label>
			</p>

			<p>
				<label>
					<?php esc_html_e( 'Description', 'family-gift-registry' ); ?>
					<textarea name="gift_description" rows="3"><?php echo esc_textarea( $gift->description ); ?></textarea>
				</label>
				<small class="fgr-field-description"><?php esc_html_e( 'Use this to state any size, colour or specific configurations required.', 'family-gift-registry' ); ?></small>
			</p>

			<p>
				<label>
					<?php esc_html_e( 'Approximate price (£)', 'family-gift-registry' ); ?>
					<input type="number" name="gift_price" min="0" step="0.01" value="<?php echo null !== $gift->price ? esc_attr( $gift->price ) : ''; ?>">
				</label>
			</p>

			<button type="submit"><?php esc_html_e( 'Save changes', 'family-gift-registry' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Output action nonce.
	 *
	 * @return void
	 */
	private function nonce_field() {
		wp_nonce_field( 'fgr_frontend_action', 'fgr_nonce' );
	}

	/**
	 * Render login message.
	 *
	 * @return string
	 */
	private function login_message() {
		return '<p>' . sprintf(
			/* translators: %s: login URL */
			esc_html__( 'Please %s to view the family gift registry.', 'family-gift-registry' ),
			'<a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'log in', 'family-gift-registry' ) . '</a>'
		) . '</p>';
	}

	/**
	 * Render action notice.
	 *
	 * @return string
	 */
	private function render_notice() {
		if ( empty( $_GET['fgr_notice'] ) ) {
			return '';
		}

		$notice = sanitize_key( wp_unslash( $_GET['fgr_notice'] ) );

		$messages = array(
			'added'          => __( 'Gift idea added.', 'family-gift-registry' ),
			'updated'        => __( 'Gift idea updated.', 'family-gift-registry' ),
			'deleted'        => __( 'Gift idea deleted.', 'family-gift-registry' ),
			'claim_updated'  => __( 'Taken status updated.', 'family-gift-registry' ),
			'login_required' => __( 'Please log in first.', 'family-gift-registry' ),
			'security_error' => __( 'Security check failed. Please try again.', 'family-gift-registry' ),
			'invalid_data'   => __( 'Please check the gift details and try again.', 'family-gift-registry' ),
			'save_error'     => __( 'The gift could not be saved. Please try again.', 'family-gift-registry' ),
			'not_allowed'    => __( 'You are not allowed to perform that action.', 'family-gift-registry' ),
		);

		if ( ! isset( $messages[ $notice ] ) ) {
			return '';
		}

		return '<div class="fgr-notice" role="status">' . esc_html( $messages[ $notice ] ) . '</div>';
	}

	/**
	 * Redirect after a POST action to avoid resubmission.
	 *
	 * @param string $notice Notice key.
	 * @return void
	 */
	private function redirect_with_notice( $notice ) {
		$redirect = wp_get_referer();

		if ( ! $redirect ) {
			$redirect = home_url( '/' );
		}

		$redirect = remove_query_arg( 'fgr_notice', $redirect );
		$redirect = add_query_arg( 'fgr_notice', sanitize_key( $notice ), $redirect );

		wp_safe_redirect( $redirect );
		exit;
	}
}