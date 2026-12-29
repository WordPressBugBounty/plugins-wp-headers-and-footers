<?php
/**
 * Analytify MCP promotion: settings sidebar card and admin notice.
 *
 * @package wp-headers-and-footers
 * @since 3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}

require_once __DIR__ . '/wpbrigade-analytify-mcp-coordinator.php';

// Analytify MCP notice: one plugin shows it (see wpbrigade-analytify-mcp-coordinator.php).
add_filter(
	'wpbrigade_analytify_mcp_notice_candidates',
	function ( $candidates ) {
		$candidates['wp-headers-and-footers'] = array(
			'priority'     => 70,
			'dismiss_meta' => 'wpheaderandfooter_mcp_notice_dismissed',
		);
		return $candidates;
	}
);

if ( ! class_exists( 'WPHeaderAndFooter_Analytify_MCP' ) ) :

	/**
	 * Renders the Analytify MCP sidebar card and notice on the settings page.
	 */
	class WPHeaderAndFooter_Analytify_MCP {

		/**
		 * Destination of every MCP promotional link.
		 */
		const BASE_URL = 'https://analytify.io/mcp/';

		/**
		 * Query argument that triggers the notice dismissal.
		 */
		const DISMISS_ARG = 'wpheaderandfooter_mcp_notice_dismiss';

		/**
		 * Nonce action of the notice dismissal.
		 */
		const DISMISS_NONCE = 'wpheaderandfooter-mcp-notice';

		/**
		 * User meta key storing the notice dismissal time.
		 */
		const DISMISS_META = 'wpheaderandfooter_mcp_notice_dismissed';

		/**
		 * Settings page hook suffix.
		 */
		const PAGE_HOOK = 'settings_page_wp-headers-and-footers';

		/**
		 * Register the hooks.
		 */
		public function __construct() {
			add_action( 'admin_init', array( $this, 'handle_dismiss' ), 5 );
			add_action( 'wp_ajax_' . self::DISMISS_ARG, array( $this, 'ajax_dismiss' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
			add_action( 'current_screen', array( $this, 'maybe_show_everywhere' ) );
		}

		/**
		 * Build the Analytify MCP landing page URL.
		 *
		 * @param string $medium The utm_medium value (sidebar or notice).
		 * @return string Unescaped URL.
		 */
		public static function url( $medium ) {
			return add_query_arg(
				array(
					'utm_source'   => 'wp-headers-and-footers',
					'utm_medium'   => $medium,
					'utm_campaign' => 'mcp-pro-upgrade',
				),
				self::BASE_URL
			);
		}

		/**
		 * URL of an image in asset/img/.
		 *
		 * @param string $file File name.
		 * @return string
		 */
		private static function image_url( $file ) {
			return WPHEADERANDFOOTER_DIR_URL . 'asset/img/' . $file;
		}

		/**
		 * Example prompts shown in the sidebar card and in the notice.
		 *
		 * @return array List of arrays with the keys `q` (question), `short` (short question) and `a` (answer).
		 */
		public static function prompts() {
			return array(
				array(
					'q'     => __( 'Which pages lost traffic this week?', 'wp-headers-and-footers' ),
					'short' => __( 'Which pages lost traffic?', 'wp-headers-and-footers' ),
					'a'     => __( 'Example: 3 pages dropped, mostly from Google organic. Biggest fall is on your pricing page.', 'wp-headers-and-footers' ),
				),
				array(
					'q'     => __( 'Where do my buyers come from?', 'wp-headers-and-footers' ),
					'short' => __( 'Where do buyers come from?', 'wp-headers-and-footers' ),
					'a'     => __( 'Example: Organic search brings the most purchases, followed by email.', 'wp-headers-and-footers' ),
				),
				array(
					'q'     => __( 'Which posts gained the most views?', 'wp-headers-and-footers' ),
					'short' => __( 'Top posts this week?', 'wp-headers-and-footers' ),
					'a'     => __( 'Example: Your top post this month more than doubled its views.', 'wp-headers-and-footers' ),
				),
				array(
					'q'     => __( 'How did my site do in the last 7 days?', 'wp-headers-and-footers' ),
					'short' => __( 'How is my site doing?', 'wp-headers-and-footers' ),
					'a'     => __( 'Example: Visits are up, most new readers came from Google, and mobile grew fastest.', 'wp-headers-and-footers' ),
				),
			);
		}

		/**
		 * Whether the notice should be displayed to the current user.
		 *
		 * @return bool
		 */
		public static function show_notice() {
			return current_user_can( 'manage_options' )
				&& ! get_user_meta( get_current_user_id(), self::DISMISS_META, true )
				&& 'wp-headers-and-footers' === wpbrigade_analytify_mcp_notice_owner();
		}

		/**
		 * Nonce protected URL that dismisses the notice for the current user and returns to
		 * the current page. The notice script saves the dismissal with Ajax instead, when it can.
		 *
		 * @return string Unescaped URL.
		 */
		public static function dismiss_url() {
			return wp_nonce_url( add_query_arg( self::DISMISS_ARG, '1' ), self::DISMISS_NONCE );
		}

		/**
		 * Dismiss the notice for the current user.
		 *
		 * @return void
		 */
		public function handle_dismiss() {
			if ( ! isset( $_GET[ self::DISMISS_ARG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below.
				return;
			}

			check_admin_referer( self::DISMISS_NONCE );

			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			update_user_meta( get_current_user_id(), self::DISMISS_META, time() );

			wp_safe_redirect( remove_query_arg( array( self::DISMISS_ARG, '_wpnonce' ) ) );
			exit;
		}

		/**
		 * Dismiss the notice for the current user (Ajax, from the × of the notice).
		 *
		 * @return void
		 */
		public function ajax_dismiss() {
			check_ajax_referer( self::DISMISS_NONCE );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( null, 403 );
			}

			update_user_meta( get_current_user_id(), self::DISMISS_META, time() );

			wp_send_json_success();
		}

		/**
		 * Show the notice at the top of every other admin page as well.
		 *
		 * Runs once per admin page, before anything is enqueued or printed. Nothing more is
		 * hooked, enqueued or printed unless Headers & Footers is the plugin that shows the
		 * notice (see wpbrigade-analytify-mcp-coordinator.php) and the user has not dismissed it.
		 *
		 * @param WP_Screen $screen Current admin screen.
		 * @return void
		 */
		public function maybe_show_everywhere( $screen ) {
			if ( ! self::show_on_screen( $screen ) ) {
				return;
			}

			// First among the admin notices, below Screen Options. Screens that strip admin_notices
			// (SSB, for one) still get it: the last in_admin_header callback prints it there instead.
			add_action( 'admin_notices', array( __CLASS__, 'render_global_notice' ), 1 );
			add_action(
				'in_admin_header',
				static function () {
					if ( ! has_action( 'admin_notices', array( __CLASS__, 'render_global_notice' ) ) ) {
						call_user_func( array( __CLASS__, 'render_global_notice' ) );
					}
				},
				PHP_INT_MAX
			);
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_notice_assets' ) );
		}

		/**
		 * Whether the site-wide copy of the notice belongs on this screen.
		 *
		 * @param WP_Screen $screen Current admin screen.
		 * @return bool
		 */
		private static function show_on_screen( $screen ) {
			if ( ! $screen instanceof WP_Screen || is_network_admin() || is_user_admin() || ( defined( 'IFRAME_REQUEST' ) && IFRAME_REQUEST ) ) {
				return false;
			}

			// The settings page prints its own copy below the header; the block editor has no room for it.
			if ( self::PAGE_HOOK === $screen->id || $screen->is_block_editor() || ( function_exists( 'wpbrigade_analytify_mcp_notice_skip_page' ) && wpbrigade_analytify_mcp_notice_skip_page() ) ) {
				return false;
			}

			return self::show_notice();
		}

		/**
		 * Enqueue the card styles and animation on the settings page, and the notice
		 * styles and script when the notice shows.
		 *
		 * @param string $hook The current admin page hook.
		 * @return void
		 */
		public function enqueue( $hook ) {
			if ( self::PAGE_HOOK !== $hook ) {
				return;
			}

			wp_enqueue_style( 'wpheaderandfooter_analytify_mcp', WPHEADERANDFOOTER_DIR_URL . 'asset/css/analytify-mcp.css', array(), WPHEADERANDFOOTER_VERSION );
			wp_enqueue_script( 'wpheaderandfooter_analytify_mcp', WPHEADERANDFOOTER_DIR_URL . 'asset/js/analytify-mcp.js', array(), WPHEADERANDFOOTER_VERSION, true );

			if ( self::show_notice() ) {
				self::enqueue_notice_assets();
			}
		}

		/**
		 * Notice styles and script.
		 *
		 * @return void
		 */
		public static function enqueue_notice_assets() {
			wp_enqueue_style( 'wpheaderandfooter_analytify_mcp_notice', WPHEADERANDFOOTER_DIR_URL . 'asset/css/analytify-mcp-notice.css', array(), WPHEADERANDFOOTER_VERSION );
			wp_enqueue_script( 'wpheaderandfooter_analytify_mcp_notice', WPHEADERANDFOOTER_DIR_URL . 'asset/js/analytify-mcp-notice.js', array(), WPHEADERANDFOOTER_VERSION, true );
		}

		/**
		 * Notice printed at the top of every other admin page, below the admin bar.
		 *
		 * @return void
		 */
		public static function render_global_notice() {
			echo '<div class="hnf-mcp-notice-global" data-mcp-notice-box="hnf">';
			self::render_notice();
			echo '</div>';
		}

		/**
		 * Logo with the "MCP" corner badge.
		 *
		 * @return void
		 */
		private static function render_logo() {
			?>
			<span class="hnf-mcp-logo">
				<img src="<?php echo esc_url( self::image_url( 'analytify_icon.svg' ) ); ?>" width="34" height="34" alt="<?php esc_attr_e( 'Analytify', 'wp-headers-and-footers' ); ?>">
				<span class="hnf-mcp-logo__badge" aria-hidden="true">MCP</span>
			</span>
			<?php
		}

		/**
		 * The AI-app icons (one image).
		 *
		 * @param string $label Accessible label of the group.
		 * @return void
		 */
		private static function render_apps( $label ) {
			echo '<span class="hnf-mcp-apps" role="img" aria-label="' . esc_attr( $label ) . '">';
			echo '<img src="' . esc_url( self::image_url( 'mcp-ai-models.png' ) ) . '" width="61" height="25" alt="" decoding="async">';
			echo '</span>';
		}

		/**
		 * Visually hidden "opens in a new tab" text.
		 *
		 * @return void
		 */
		private static function render_new_tab_text() {
			echo '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wp-headers-and-footers' ) . '</span>';
		}

		/**
		 * Arrow icon.
		 *
		 * @return void
		 */
		private static function render_arrow() {
			echo '<svg width="14" height="13.1" viewBox="0 0 9.3 8.72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M5.38423 0.417969L7.75308 2.77566C8.49996 3.52254 8.86782 3.89041 8.86782 4.35303C8.86782 4.81565 8.49996 5.18909 7.75308 5.9304L5.38981 8.29924M0.41803 4.3586H8.68946" stroke="currentColor" stroke-width="0.836061" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		}

		/**
		 * Settings sidebar card.
		 *
		 * @return void
		 */
		public static function render_sidebar_card() {
			$prompts = self::prompts();
			?>
			<section class="hnf-mcp-card" aria-labelledby="hnf-mcp-card-title" data-hnf-mcp-card>
				<div class="hnf-mcp-card__header">
					<?php self::render_logo(); ?>
					<h2 class="hnf-mcp-card__title" id="hnf-mcp-card-title"><span class="hnf-mcp-card__title-prefix"><?php esc_html_e( 'Analytify', 'wp-headers-and-footers' ); ?> </span>MCP</h2>
					<span class="hnf-mcp-card__new"><?php esc_html_e( 'New', 'wp-headers-and-footers' ); ?></span>
				</div>
				<p class="hnf-mcp-card__headline"><?php esc_html_e( 'Ask your Google Analytics anything, in plain English.', 'wp-headers-and-footers' ); ?></p>
				<div class="hnf-mcp-chat">
					<div class="hnf-mcp-chat__row hnf-mcp-chat__row--q">
						<?php foreach ( $prompts as $prompt ) : ?>
							<span class="hnf-mcp-chat__q hnf-mcp-chat__ph" aria-hidden="true" data-mcp-q><?php echo esc_html( $prompt['q'] ); ?><span class="hnf-mcp-chat__caret">|</span></span>
						<?php endforeach; ?>
						<span class="hnf-mcp-chat__q"><span data-mcp-q-text><?php echo esc_html( $prompts[0]['q'] ); ?></span><span class="hnf-mcp-chat__caret" aria-hidden="true" data-mcp-caret>|</span></span>
					</div>
					<div class="hnf-mcp-chat__row hnf-mcp-chat__row--a">
						<?php foreach ( $prompts as $prompt ) : ?>
							<span class="hnf-mcp-chat__a hnf-mcp-chat__ph" aria-hidden="true" data-mcp-a><?php echo esc_html( $prompt['a'] ); ?></span>
						<?php endforeach; ?>
						<span class="hnf-mcp-chat__dots" role="img" aria-label="<?php esc_attr_e( 'Analytify MCP is answering', 'wp-headers-and-footers' ); ?>" data-mcp-dots hidden><span></span><span></span><span></span></span>
						<span class="hnf-mcp-chat__a" data-mcp-a-text><?php echo esc_html( $prompts[0]['a'] ); ?></span>
					</div>
				</div>
				<div class="hnf-mcp-card__note">
					<?php self::render_apps( __( 'Claude, ChatGPT and other AI apps', 'wp-headers-and-footers' ) ); ?>
					<span class="hnf-mcp-card__note-text"><?php esc_html_e( 'Works with top AI apps · No install', 'wp-headers-and-footers' ); ?></span>
				</div>
				<a class="hnf-mcp-card__cta" href="<?php echo esc_url( self::url( 'sidebar' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See What You Can Ask', 'wp-headers-and-footers' ); ?><?php self::render_new_tab_text(); ?></a>
				<span class="hnf-mcp-card__price"><?php esc_html_e( 'Pro from $8.25/mo, billed yearly', 'wp-headers-and-footers' ); ?></span>
			</section>
			<?php
		}

		/**
		 * Dismissible notice: below the settings page header, and at the top of every other admin page.
		 *
		 * @return void
		 */
		public static function render_notice() {
			if ( ! self::show_notice() ) {
				return;
			}

			$prompts = self::prompts();
			?>
			<div class="hnf-mcp-notice-box" data-mcp-notice-box="hnf">
				<section class="hnf-mcp-notice" aria-label="<?php esc_attr_e( 'Analytify MCP announcement', 'wp-headers-and-footers' ); ?>" data-hnf-mcp-notice data-mcp-dismiss-action="<?php echo esc_attr( self::DISMISS_ARG ); ?>">
					<?php self::render_logo(); ?>
					<p class="hnf-mcp-notice__text">
						<span class="hnf-mcp-notice__pill"><?php esc_html_e( 'New', 'wp-headers-and-footers' ); ?></span><strong><?php esc_html_e( 'Analytify MCP', 'wp-headers-and-footers' ); ?></strong><span class="hnf-mcp-notice__divider" aria-hidden="true"></span><span class="hnf-mcp-notice__tagline"><?php esc_html_e( 'Just Ask Your Google Analytics:', 'wp-headers-and-footers' ); ?></span>
					</p>
					<span class="hnf-mcp-notice__field" aria-hidden="true">
						<span class="hnf-mcp-notice__typed"><span data-mcp-typed><?php echo esc_html( $prompts[0]['short'] ); ?></span><span class="hnf-mcp-notice__caret" data-mcp-caret>&#9613;</span></span>
						<?php foreach ( $prompts as $prompt ) : ?>
							<span class="hnf-mcp-notice__prompt" data-mcp-prompt><?php echo esc_html( $prompt['q'] ); ?></span>
							<span class="hnf-mcp-notice__prompt" data-mcp-prompt-short><?php echo esc_html( $prompt['short'] ); ?></span>
						<?php endforeach; ?>
						<span class="hnf-mcp-notice__send"><?php self::render_arrow(); ?></span>
					</span>
					<span class="screen-reader-text"><?php esc_html_e( 'Example question: Which pages lost traffic this week?', 'wp-headers-and-footers' ); ?></span>
					<span class="hnf-mcp-notice__apps">
						<?php self::render_apps( __( 'Works with Claude, ChatGPT and other AI apps', 'wp-headers-and-footers' ) ); ?>
						<span class="hnf-mcp-notice__apps-text"><?php esc_html_e( 'In Your AI App', 'wp-headers-and-footers' ); ?></span>
					</span>
					<a class="hnf-mcp-notice__link" href="<?php echo esc_url( self::url( 'notice' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See How It Works', 'wp-headers-and-footers' ); ?><?php self::render_new_tab_text(); ?><?php self::render_arrow(); ?></a>
					<a class="hnf-mcp-notice__dismiss" href="<?php echo esc_url( self::dismiss_url() ); ?>" aria-label="<?php esc_attr_e( 'Dismiss Analytify MCP notice', 'wp-headers-and-footers' ); ?>"><span aria-hidden="true">&times;</span></a>
				</section>
			</div>
			<?php
		}
	}

endif;
