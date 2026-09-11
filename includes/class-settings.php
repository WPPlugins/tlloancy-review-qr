<?php
/**
 * Settings → tlloancy Review QR.
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SRQR_Settings {

	const PAGE          = 'tlloancy-review-qr';
	const OPTION_HEADING = 'srqr_default_heading';
	const OPTION_SIZE    = 'srqr_default_size';
	const OPTION_NEWTAB  = 'srqr_new_tab';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_srqr_download', array( 'SRQR_Library', 'handle_download' ) );
	}

	public static function menu() {
		add_options_page(
			__( 'tlloancy Review QR', 'tlloancy-review-qr' ),
			__( 'tlloancy Review QR', 'tlloancy-review-qr' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	public static function register() {
		register_setting(
			'srqr_settings',
			self::OPTION_HEADING,
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => self::default_heading(),
			)
		);
		register_setting(
			'srqr_settings',
			self::OPTION_SIZE,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_size' ),
				'default'           => 220,
			)
		);
		register_setting(
			'srqr_settings',
			self::OPTION_NEWTAB,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
				'default'           => true,
			)
		);

		add_settings_section(
			'srqr_main',
			__( 'Defaults', 'tlloancy-review-qr' ),
			array( __CLASS__, 'section_intro' ),
			self::PAGE
		);

		add_settings_field(
			self::OPTION_HEADING,
			__( 'Default heading', 'tlloancy-review-qr' ),
			array( __CLASS__, 'field_heading' ),
			self::PAGE,
			'srqr_main'
		);
		add_settings_field(
			self::OPTION_SIZE,
			__( 'Default QR size', 'tlloancy-review-qr' ),
			array( __CLASS__, 'field_size' ),
			self::PAGE,
			'srqr_main'
		);
		add_settings_field(
			self::OPTION_NEWTAB,
			__( 'Open review link', 'tlloancy-review-qr' ),
			array( __CLASS__, 'field_newtab' ),
			self::PAGE,
			'srqr_main'
		);
	}

	/**
	 * @param mixed $value Raw.
	 * @return int
	 */
	public static function sanitize_size( $value ) {
		return max( 80, min( 640, absint( $value ) ) );
	}

	/**
	 * @param mixed $value Raw.
	 * @return int
	 */
	public static function sanitize_checkbox( $value ) {
		return $value ? 1 : 0;
	}

	/**
	 * @return string
	 */
	public static function default_heading() {
		return __( 'Let us know what you think of us!', 'tlloancy-review-qr' );
	}

	/**
	 * @return string
	 */
	public static function heading() {
		$saved = get_option( self::OPTION_HEADING, '' );
		if ( is_string( $saved ) && '' !== trim( $saved ) ) {
			return $saved;
		}
		return self::default_heading();
	}

	/**
	 * @return int
	 */
	public static function size() {
		return self::sanitize_size( get_option( self::OPTION_SIZE, 220 ) );
	}

	/**
	 * @return bool
	 */
	public static function new_tab() {
		return (bool) get_option( self::OPTION_NEWTAB, 1 );
	}

	public static function section_intro() {
		echo '<p class="description">' . esc_html__( 'These defaults apply to new blocks and to saved shortcodes. They do not add or remove QR codes from the list above.', 'tlloancy-review-qr' ) . '</p>';
	}

	public static function field_heading() {
		echo '<input type="text" class="large-text" name="' . esc_attr( self::OPTION_HEADING ) . '" value="' . esc_attr( self::heading() ) . '" />';
		echo '<p class="description">' . esc_html__( 'Used when you insert a new block. Each block heading stays editable.', 'tlloancy-review-qr' ) . '</p>';
	}

	public static function field_size() {
		echo '<input type="number" class="small-text" min="80" max="640" step="10" name="' . esc_attr( self::OPTION_SIZE ) . '" value="' . esc_attr( (string) self::size() ) . '" />';
		echo ' <span class="description">' . esc_html__( 'pixels (each block can override this)', 'tlloancy-review-qr' ) . '</span>';
	}

	public static function field_newtab() {
		echo '<input type="hidden" name="' . esc_attr( self::OPTION_NEWTAB ) . '" value="0" />';
		echo '<label><input type="checkbox" name="' . esc_attr( self::OPTION_NEWTAB ) . '" value="1"' . checked( self::new_tab(), true, false ) . ' /> ';
		echo esc_html__( 'Open the scanned link in a new tab on the website (phones scanning the printed QR still open their camera browser).', 'tlloancy-review-qr' );
		echo '</label>';
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$saved = SRQR_Library::all();
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'tlloancy Review QR', 'tlloancy-review-qr' ) . '</h1>';
		echo '<div class="srqr-panel">';
		echo '<h2>' . esc_html__( 'Find and save a QR', 'tlloancy-review-qr' ) . '</h2>';
		echo '<p>' . esc_html__( 'Type a business name, a Place ID, or paste a review URL. Choosing a result saves the QR to the list below — that is separate from Save Changes at the bottom (heading and size only).', 'tlloancy-review-qr' ) . '</p>';
		echo '<div class="srqr-search">';
		echo '<label class="srqr-search__label" for="srqr-admin-search">' . esc_html__( 'Find a listing or link', 'tlloancy-review-qr' ) . '</label>';
		echo '<div class="srqr-search__field">';
		echo '<svg class="srqr-loupe" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.25" fill="none" stroke="currentColor" stroke-width="2.25"/><path d="M15.4 15.4L21 21" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"/></svg>';
		echo '<input type="search" id="srqr-admin-search" class="srqr-search__input" placeholder="' . esc_attr__( 'Type a business name or paste any review URL…', 'tlloancy-review-qr' ) . '" autocomplete="off" />';
		echo '<span class="spinner" id="srqr-admin-search-spinner"></span>';
		echo '</div>';
		echo '<p class="srqr-search__error" id="srqr-admin-search-error" hidden></p>';
		echo '<ul class="srqr-search__list" id="srqr-admin-search-list" hidden></ul>';
		echo '</div>';
		echo '<p class="srqr-finder__status" id="srqr-admin-status" hidden></p>';
		echo '</div>';
		self::render_library( $saved );
		echo '<form action="options.php" method="post">';
		settings_fields( 'srqr_settings' );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * @param array<int, array<string, mixed>> $saved Items.
	 */
	public static function render_library( $saved ) {
		echo '<div class="srqr-panel srqr-library" id="srqr-library">';
		echo '<h2>' . esc_html__( 'Saved QR codes', 'tlloancy-review-qr' ) . '</h2>';
		echo '<p>' . esc_html__( 'Each card is a saved QR. Download PNG to print (counter, table, window). SVG is for a print shop. Copy the shortcode onto a page if you also want it on the site.', 'tlloancy-review-qr' ) . '</p>';
		echo '<p class="srqr-library__empty" id="srqr-library-empty"' . ( empty( $saved ) ? '' : ' hidden' ) . '>' . esc_html__( 'Nothing saved yet. Pick a result above.', 'tlloancy-review-qr' ) . '</p>';
		echo '<ul class="srqr-library__grid" id="srqr-library-list">';
		foreach ( $saved as $item ) {
			echo self::card_html( SRQR_Library::payload( $item ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul>';
		echo '</div>';
	}

	/**
	 * @param array<string, mixed> $item Payload.
	 * @return string
	 */
	public static function card_html( $item ) {
		$id        = isset( $item['id'] ) ? (string) $item['id'] : '';
		$name      = isset( $item['name'] ) ? (string) $item['name'] : '';
		$address   = isset( $item['address'] ) ? (string) $item['address'] : '';
		$shortcode = isset( $item['shortcode'] ) ? (string) $item['shortcode'] : SRQR_Library::shortcode( $id );
		$svg       = isset( $item['svg'] ) ? (string) $item['svg'] : '';
		$png_url   = isset( $item['download_png'] ) ? (string) $item['download_png'] : '';
		$svg_url   = isset( $item['download_svg'] ) ? (string) $item['download_svg'] : SRQR_Library::download_url( $id, 'svg' );
		$title     = '' !== $name ? $name : $shortcode;
		$field_id  = 'srqr-sc-' . $id;

		ob_start();
		?>
		<li class="srqr-library__card" data-id="<?php echo esc_attr( $id ); ?>">
			<div class="srqr-library__qr" aria-hidden="true"><?php echo SRQR_Render::kses_svg( $svg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<div class="srqr-library__body">
				<p class="srqr-library__name"><?php echo esc_html( $title ); ?></p>
				<?php if ( '' !== $address && $address !== $name ) : ?>
					<p class="srqr-library__addr"><?php echo esc_html( $address ); ?></p>
				<?php endif; ?>
				<label class="srqr-library__label" for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html__( 'Shortcode', 'tlloancy-review-qr' ); ?></label>
				<input type="text" class="srqr-library__code" id="<?php echo esc_attr( $field_id ); ?>" value="<?php echo esc_attr( $shortcode ); ?>" readonly />
				<p class="srqr-library__downloads">
					<?php if ( '' !== $png_url ) : ?>
						<a class="button button-small" href="<?php echo esc_url( $png_url ); ?>"><?php echo esc_html__( 'Download PNG', 'tlloancy-review-qr' ); ?></a>
					<?php endif; ?>
					<a class="button button-small" href="<?php echo esc_url( $svg_url ); ?>"><?php echo esc_html__( 'Download SVG', 'tlloancy-review-qr' ); ?></a>
				</p>
				<p class="srqr-library__actions">
					<button type="button" class="button-link srqr-library__copy"><?php echo esc_html__( 'Copy', 'tlloancy-review-qr' ); ?></button>
					<button type="button" class="button-link-delete srqr-library__delete"><?php echo esc_html__( 'Delete', 'tlloancy-review-qr' ); ?></button>
				</p>
			</div>
		</li>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * @param string $hook Hook.
	 */
	public static function assets( $hook ) {
		if ( 'settings_page_tlloancy-review-qr' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'srqr-admin',
			SRQR_URL . 'assets/admin/settings.css',
			array(),
			SRQR_VERSION
		);
		wp_enqueue_script(
			'srqr-admin',
			SRQR_URL . 'assets/admin/settings.js',
			array(),
			SRQR_VERSION,
			true
		);
		wp_localize_script(
			'srqr-admin',
			'srqrAdmin',
			array(
				'searchUrl' => esc_url_raw( rest_url( 'tlloancy-review-qr/v1/search' ) ),
				'qrUrl'     => esc_url_raw( rest_url( 'tlloancy-review-qr/v1/qr' ) ),
				'savedUrl'  => esc_url_raw( rest_url( 'tlloancy-review-qr/v1/saved' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'heading'   => SRQR_Settings::heading(),
				'i18n'      => array(
					'fail'    => __( 'Search failed.', 'tlloancy-review-qr' ),
					'anyLink' => __( 'Any review link', 'tlloancy-review-qr' ),
					'saved'   => __( 'Saved. Copy the shortcode from the list.', 'tlloancy-review-qr' ),
					'dup'     => __( 'Already in the list. Copy the shortcode from that card.', 'tlloancy-review-qr' ),
					'saveFail'=> __( 'Could not save this QR.', 'tlloancy-review-qr' ),
					'copied'  => __( 'Copied.', 'tlloancy-review-qr' ),
					'copy'    => __( 'Copy', 'tlloancy-review-qr' ),
					'delAsk'  => __( 'Delete this saved QR? Shortcodes that use it will stop showing a code.', 'tlloancy-review-qr' ),
					'delFail' => __( 'Could not delete this QR.', 'tlloancy-review-qr' ),
					'shortcode' => __( 'Shortcode', 'tlloancy-review-qr' ),
					'delete'    => __( 'Delete', 'tlloancy-review-qr' ),
					'dlPng'     => __( 'Download PNG', 'tlloancy-review-qr' ),
					'dlSvg'     => __( 'Download SVG', 'tlloancy-review-qr' ),
				),
			)
		);
	}
}
