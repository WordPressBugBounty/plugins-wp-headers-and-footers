<?php
/**
 * Settings page sidebar (Compact Stack): Analytify MCP, recommended plugins, newsletter, Spread the Word.
 *
 * Content lives in the get_*() methods below; render() only lays it out.
 * Panels are native <details>, so they open and close without JavaScript.
 * asset/js/sidebar.js only remembers open panels and sends the newsletter form.
 *
 * @package wp-headers-and-footers
 * @since 3.2.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}

if ( ! class_exists( 'WPHeaderAndFooter_Sidebar' ) ) :

	/**
	 * Renders the settings page sidebar.
	 */
	class WPHeaderAndFooter_Sidebar {

		/**
		 * WordPress.org slug, used for review, support and share links.
		 */
		const SLUG = 'wp-headers-and-footers';

		/**
		 * The product promoted in the first panel.
		 *
		 * @return array
		 */
		public function get_lead_product() {
			return array(
				'id'          => 'mcp',
				'icon'        => 'analytify_icon.svg',
				'badge'       => 'MCP',
				'name'        => __( 'Analytify MCP', 'wp-headers-and-footers' ),
				'description' => __( 'Ask GA4 questions in Claude or ChatGPT.', 'wp-headers-and-footers' ),
				'price'       => __( 'Pro plan: $8.25/mo billed yearly', 'wp-headers-and-footers' ),
				'cta'         => __( 'Try Analytify MCP', 'wp-headers-and-footers' ),
				'url'         => 'https://analytify.io/mcp/mcp-pricing/',
			);
		}

		/**
		 * Recommended plugins, in display order.
		 *
		 * 'file' is the plugin that hides the product once active: the Pro plugin for paid products,
		 * so free users still see the upgrade. Paid products also list their free plugin:
		 * until it is active they link to it on WordPress.org ('name', 'cta', 'free_url');
		 * once it is active they link to Pro ('pro_name', 'pro_cta', 'url').
		 *
		 * @return array
		 */
		public function get_products() {
			return array(
				array(
					'id'          => 'analytify',
					'file'        => 'wp-analytify-pro/wp-analytify-pro.php',
					'free_file'   => 'wp-analytify/wp-analytify.php',
					'icon'        => 'analytify_icon.svg',
					'name'        => __( 'Analytify', 'wp-headers-and-footers' ),
					'pro_name'    => __( 'Analytify Pro', 'wp-headers-and-footers' ),
					'description' => __( 'Google Analytics stats inside your WordPress dashboard.', 'wp-headers-and-footers' ),
					'cta'         => __( 'Get Analytify', 'wp-headers-and-footers' ),
					'pro_cta'     => __( 'Get Analytify Pro', 'wp-headers-and-footers' ),
					'free_url'    => 'https://wordpress.org/plugins/wp-analytify/',
					'url'         => 'https://analytify.io/',
				),
				array(
					'id'          => 'loginpress',
					'file'        => 'loginpress-pro/loginpress-pro.php',
					'free_file'   => 'loginpress/loginpress.php',
					'icon'        => 'loginpress_icon.svg',
					'name'        => __( 'LoginPress', 'wp-headers-and-footers' ),
					'pro_name'    => __( 'LoginPress Pro', 'wp-headers-and-footers' ),
					'description' => __( 'Brand your login page and protect it from attacks.', 'wp-headers-and-footers' ),
					'cta'         => __( 'Get LoginPress', 'wp-headers-and-footers' ),
					'pro_cta'     => __( 'Get LoginPress Pro', 'wp-headers-and-footers' ),
					'free_url'    => 'https://wordpress.org/plugins/loginpress/',
					'url'         => 'https://wpbrigade.com/wordpress/plugins/loginpress-pro/',
				),
				array(
					'id'          => 'ssb',
					'file'        => 'simple-social-buttons-pro/simple-social-buttons-pro.php',
					'free_file'   => 'simple-social-buttons/simple-social-buttons.php',
					'icon'        => 'ssb_icon.svg',
					'name'        => __( 'Simple Social Buttons', 'wp-headers-and-footers' ),
					'pro_name'    => __( 'Simple Social Buttons Pro', 'wp-headers-and-footers' ),
					'description' => __( 'Fast, clean share buttons that match your theme.', 'wp-headers-and-footers' ),
					'cta'         => __( 'Get Simple Social Buttons', 'wp-headers-and-footers' ),
					'pro_cta'     => __( 'Get Simple Social Buttons Pro', 'wp-headers-and-footers' ),
					'free_url'    => 'https://wordpress.org/plugins/simple-social-buttons/',
					'url'         => 'https://simplesocialbuttons.com/pricing/',
				),
				array(
					'id'          => 'ucmm',
					'file'        => 'under-construction-maintenance-mode/under-construction-maintenance-mode.php',
					'icon'        => 'ucmm_icon.svg',
					'name'        => __( 'Under Construction', 'wp-headers-and-footers' ),
					'description' => __( 'Show a Coming Soon or Maintenance Mode page while you work.', 'wp-headers-and-footers' ),
					'cta'         => __( 'Get Under Construction', 'wp-headers-and-footers' ),
					'url'         => 'https://wpbrigade.com/recommend/maintenance-mode',
					// Free-only plugin: no pro-upgrade campaign, so the link carries no UTM tags.
					'utm'         => false,
				),
			);
		}

		/**
		 * Share links. Labels match the old "Spread the Word" box so existing translations apply.
		 *
		 * @return array
		 */
		public function get_share_links() {
			$plugin_url = 'https://wordpress.org/plugins/' . self::SLUG . '/';

			return array(
				array(
					'id'    => 'facebook',
					'icon'  => 'social-facebook.svg',
					'label' => __( 'Share on Facebook', 'wp-headers-and-footers' ),
					'url'   => add_query_arg( 'u', rawurlencode( $plugin_url ), 'https://www.facebook.com/sharer/sharer.php' ),
				),
				array(
					'id'    => 'x',
					'icon'  => 'social-twitter.svg',
					'label' => __( 'Share on X', 'wp-headers-and-footers' ),
					'url'   => add_query_arg(
						array(
							'text' => rawurlencode( __( 'Insert header and footer code, JS and CSS without touching theme files', 'wp-headers-and-footers' ) ),
							'url'  => rawurlencode( $plugin_url ),
						),
						'https://x.com/intent/post'
					),
				),
				array(
					'id'    => 'linkedin',
					'icon'  => 'social-linkedin.svg',
					'label' => __( 'Share on LinkedIn', 'wp-headers-and-footers' ),
					'url'   => add_query_arg( 'url', rawurlencode( $plugin_url ), 'https://www.linkedin.com/sharing/share-offsite/' ),
				),
			);
		}

		/**
		 * Adds the sidebar UTM tags. utm_source/utm_campaign match the old sidebar so reports stay comparable;
		 * utm_content says which product was clicked.
		 *
		 * @param string $url     Destination.
		 * @param string $content Product id.
		 * @return string
		 */
		public function with_utm( $url, $content ) {
			return add_query_arg(
				array(
					'utm_source'   => self::SLUG,
					'utm_medium'   => 'sidebar',
					'utm_campaign' => 'pro-upgrade',
					'utm_content'  => $content,
				),
				$url
			);
		}

		/**
		 * Product link with UTM tags, or the plain URL for products marked 'utm' => false.
		 *
		 * @param array $product Product data.
		 * @return string
		 */
		public function product_url( $product ) {
			if ( isset( $product['utm'] ) && false === $product['utm'] ) {
				return $product['url'];
			}

			return $this->with_utm( $product['url'], $product['id'] );
		}

		/**
		 * Recommended products that are not already active on this site, each set to its free or Pro link.
		 *
		 * @return array
		 */
		public function get_recommended_products() {
			if ( ! function_exists( 'is_plugin_active' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$products = array();
			foreach ( $this->get_products() as $product ) {
				if ( ! is_plugin_active( $product['file'] ) ) {
					$products[] = $this->with_link_for_site( $product, ! empty( $product['free_file'] ) && is_plugin_active( $product['free_file'] ) );
				}
			}

			return $products;
		}

		/**
		 * Picks a paid product's link: the free plugin on WordPress.org until it is active, then Pro.
		 * Products without a free plugin are returned unchanged.
		 *
		 * @param array $product     Product data from get_products().
		 * @param bool  $free_active Whether the product's free plugin is active.
		 * @return array
		 */
		public function with_link_for_site( $product, $free_active ) {
			if ( empty( $product['free_file'] ) ) {
				return $product;
			}

			if ( $free_active ) {
				$product['name'] = $product['pro_name'];
				$product['cta']  = $product['pro_cta'];
				return $product;
			}

			// WordPress.org drops UTM tags, so the free link carries none.
			$product['url'] = $product['free_url'];
			$product['utm'] = false;
			return $product;
		}

		/**
		 * Prints the sidebar.
		 *
		 * @return void
		 */
		public function render() {
			/**
			 * Filters whether the promotional sidebar shows on the WP Headers and Footers settings page.
			 *
			 * @since 3.2.1
			 * @param bool $show Default true.
			 */
			if ( ! apply_filters( 'hnf_show_sidebar', true ) ) {
				return;
			}

			$lead        = $this->get_lead_product();
			$recommended = $this->get_recommended_products();
			?>
			<aside class="wpbr-sidebar hnf-sidebar" aria-label="<?php esc_attr_e( 'More from WPBrigade', 'wp-headers-and-footers' ); ?>">
				<?php
				$this->open_panel( 'mcp', __( 'New: Analytify MCP', 'wp-headers-and-footers' ), true );
				?>
				<div class="hnf-sidebar__lead">
					<?php $this->product_icon( $lead ); ?>
					<div class="hnf-sidebar__product-copy">
						<strong class="hnf-sidebar__product-name"><?php echo esc_html( $lead['name'] ); ?></strong>
						<p class="hnf-sidebar__text"><?php echo esc_html( $lead['description'] ); ?></p>
					</div>
				</div>
				<p class="hnf-sidebar__price"><?php echo esc_html( $lead['price'] ); ?></p>
				<a class="hnf-sidebar__button" href="<?php echo esc_url( $this->with_utm( $lead['url'], $lead['id'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $lead['cta'] ); ?></a>
				<?php
				$this->close_panel();

				if ( ! empty( $recommended ) ) {
					$this->open_panel( 'plugins', __( 'Recommended Plugins', 'wp-headers-and-footers' ), true );
					?>
					<ul class="hnf-sidebar__products">
						<?php foreach ( $recommended as $product ) : ?>
							<li class="hnf-sidebar__product">
								<?php $this->product_icon( $product ); ?>
								<div class="hnf-sidebar__product-copy">
									<strong class="hnf-sidebar__product-name"><?php echo esc_html( $product['name'] ); ?></strong>
									<p class="hnf-sidebar__text"><?php echo esc_html( $product['description'] ); ?></p>
									<a class="hnf-sidebar__link" href="<?php echo esc_url( $this->product_url( $product ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $product['cta'] ); ?> <span aria-hidden="true">&rarr;</span></a>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php
					$this->close_panel();
				}

				$this->open_panel( 'newsletter', __( 'Newsletter', 'wp-headers-and-footers' ), false );
				$this->newsletter_form();
				$this->close_panel();

				$this->open_panel( 'share', __( 'Spread the Word', 'wp-headers-and-footers' ), false );
				$this->share_and_rate();
				$this->close_panel();
				?>
			</aside>
			<?php
		}

		/**
		 * Opens a collapsible panel.
		 *
		 * @param string $id           Stable id used for the remembered state.
		 * @param string $title        Panel heading.
		 * @param bool   $default_open Open state when nothing is remembered.
		 * @return void
		 */
		private function open_panel( $id, $title, $default_open ) {
			?>
			<details class="hnf-sidebar__panel" data-panel="<?php echo esc_attr( $id ); ?>"<?php if ( $default_open ) : ?> open<?php endif; ?>>
				<summary class="hnf-sidebar__summary">
					<h2 class="hnf-sidebar__title"><?php echo esc_html( $title ); ?></h2>
					<span class="hnf-sidebar__chevron" aria-hidden="true"></span>
				</summary>
				<div class="hnf-sidebar__body">
			<?php
		}

		/**
		 * Closes a panel opened with open_panel().
		 *
		 * @return void
		 */
		private function close_panel() {
			?>
				</div>
			</details>
			<?php
		}

		/**
		 * Prints a product icon, with the optional badge.
		 *
		 * @param array $product Product data.
		 * @return void
		 */
		private function product_icon( $product ) {
			?>
			<span class="hnf-sidebar__icon">
				<img src="<?php echo esc_url( WPHEADERANDFOOTER_DIR_URL . 'asset/img/' . $product['icon'] ); ?>" alt="" width="36" height="36">
				<?php if ( ! empty( $product['badge'] ) ) : ?>
					<span class="hnf-sidebar__icon-badge"><?php echo esc_html( $product['badge'] ); ?></span>
				<?php endif; ?>
			</span>
			<?php
		}

		/**
		 * Prints the newsletter form. asset/js/sidebar.js sends it; without JavaScript nothing is sent.
		 *
		 * @return void
		 */
		private function newsletter_form() {
			?>
			<form class="hnf-sidebar__newsletter" novalidate>
				<p class="hnf-sidebar__text"><?php esc_html_e( 'WordPress guides and plugin updates, about once a month.', 'wp-headers-and-footers' ); ?></p>
				<label class="hnf-sidebar__label" for="hnf-sidebar-newsletter-email"><?php esc_html_e( 'Email', 'wp-headers-and-footers' ); ?></label>
				<input id="hnf-sidebar-newsletter-email" class="hnf-sidebar__input" type="email" name="email" autocomplete="email" required>
				<label class="hnf-sidebar__label" for="hnf-sidebar-newsletter-name"><?php esc_html_e( 'Name (optional)', 'wp-headers-and-footers' ); ?></label>
				<input id="hnf-sidebar-newsletter-name" class="hnf-sidebar__input" type="text" name="name" autocomplete="given-name">
				<p class="hnf-sidebar__privacy">
					<?php esc_html_e( 'Your email and name go to WPBrigade, via Mailchimp.', 'wp-headers-and-footers' ); ?>
					<a href="https://wpbrigade.com/privacy-policy/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy policy', 'wp-headers-and-footers' ); ?></a>
				</p>
				<button type="submit" class="hnf-sidebar__button hnf-sidebar__button--secondary"><?php esc_html_e( 'Subscribe', 'wp-headers-and-footers' ); ?></button>
				<output class="hnf-sidebar__message" hidden>
					<span class="hnf-sidebar__message-text"></span>
					<button type="button" class="hnf-sidebar__message-dismiss" aria-label="<?php esc_attr_e( 'Dismiss message', 'wp-headers-and-footers' ); ?>"><span aria-hidden="true">&times;</span></button>
				</output>
			</form>
			<?php
		}

		/**
		 * Prints the rating links and share icons.
		 *
		 * @return void
		 */
		private function share_and_rate() {
			$review_url  = 'https://wordpress.org/support/plugin/' . self::SLUG . '/reviews/#new-post';
			$support_url = 'https://wordpress.org/support/plugin/' . self::SLUG . '/';
			?>
			<p class="hnf-sidebar__text"><?php esc_html_e( 'Is WP Headers and Footers working well for you?', 'wp-headers-and-footers' ); ?></p>
			<ul class="hnf-sidebar__stars" aria-label="<?php esc_attr_e( 'Rate on WordPress.org', 'wp-headers-and-footers' ); ?>">
				<?php for ( $star = 1; $star <= 5; $star++ ) : ?>
					<li>
						<a class="hnf-sidebar__star" href="<?php echo esc_url( $star >= 4 ? $review_url : $support_url ); ?>" target="_blank" rel="noopener noreferrer">
							<span aria-hidden="true">&#9733;</span>
							<span class="screen-reader-text">
								<?php
								/* translators: %d: number of stars, 1 to 5 */
								echo esc_html( sprintf( __( '%d out of 5 stars', 'wp-headers-and-footers' ), $star ) );
								?>
							</span>
						</a>
					</li>
				<?php endfor; ?>
			</ul>
			<ul class="hnf-sidebar__share">
				<?php foreach ( $this->get_share_links() as $link ) : ?>
					<li>
						<a href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( $link['label'] ); ?>">
							<img src="<?php echo esc_url( WPHEADERANDFOOTER_DIR_URL . 'asset/img/' . $link['icon'] ); ?>" alt="<?php echo esc_attr( $link['label'] ); ?>" width="32" height="32">
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php
		}
	}

endif;
