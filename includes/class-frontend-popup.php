<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MPTH_Frontend_Popup {

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private $settings = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_popup' ) );
	}

	/**
	 * Check whether popup should be displayed on current request.
	 *
	 * @return bool
	 */
	private function should_display() {
		if ( is_admin() ) {
			return false;
		}

		if ( null === $this->settings ) {
			$this->settings = mpth_get_settings();
		}

		$s = $this->settings;

		if ( empty( $s['enabled'] ) ) {
			return false;
		}

		if ( 'home' === $s['page_target'] && ! ( is_front_page() || is_home() ) ) {
			return false;
		}

		if ( 'banner' === $s['content_type'] && empty( $s['banner_image_url'] ) ) {
			return false;
		}

		if ( 'editor' === $s['content_type'] && '' === trim( wp_strip_all_tags( $s['editor_content'] ) ) && false === strpos( $s['editor_content'], '<img' ) ) {
			return false;
		}

		if ( 'donation' === $s['content_type'] && empty( $s['donation_qris_url'] ) && empty( $s['donation_title'] ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Enqueue frontend CSS and JS.
	 */
	public function enqueue_assets() {
		if ( ! $this->should_display() ) {
			return;
		}

		$s = $this->settings;

		wp_enqueue_style(
			'mpth-popup-css',
			MPTH_PLUGIN_URL . 'assets/css/popup.css',
			array(),
			MPTH_VERSION
		);

		wp_enqueue_script(
			'mpth-popup-js',
			MPTH_PLUGIN_URL . 'assets/js/popup.js',
			array(),
			MPTH_VERSION,
			true
		);

		wp_localize_script(
			'mpth-popup-js',
			'mpthConfig',
			array(
				'triggerType'    => $s['trigger_type'],
				'triggerDelay'   => floatval( $s['trigger_delay'] ),
				'triggerScroll'  => absint( $s['trigger_scroll'] ),
				'frequency'      => $s['frequency'],
				'freqVersion'    => absint( $s['freq_version'] ),
				'closeOnOverlay' => ! empty( $s['close_on_overlay'] ),
				'closeOnEsc'     => ! empty( $s['close_on_esc'] ),
				'closeDelay'     => absint( $s['close_delay'] ),
			)
		);
	}

	/**
	 * Render popup markup in footer.
	 */
	public function render_popup() {
		if ( ! $this->should_display() ) {
			return;
		}

		$s             = $this->settings;
		$content_type  = $s['content_type'];
		$is_banner     = ( 'banner' === $content_type );
		$is_donation   = ( 'donation' === $content_type );
		$border_radius = absint( $s['border_radius'] );

		if ( $is_banner ) {
			$max_width  = absint( $s['banner_max_width'] );
			$bg_color   = 'transparent';
			$mode_class = 'mpth-mode-banner';
		} elseif ( $is_donation ) {
			$max_width  = absint( $s['donation_max_width'] );
			$bg_color   = '#ffffff';
			$mode_class = 'mpth-mode-donation';
		} else {
			$max_width  = absint( $s['editor_max_width'] );
			$bg_color   = $s['editor_bg_color'];
			$mode_class = 'mpth-mode-editor';
		}

		$accent_color = ! empty( $s['donation_accent_color'] ) ? $s['donation_accent_color'] : '#2563eb';

		$dialog_style = sprintf(
			'--mpth-max-width:%dpx;--mpth-radius:%dpx;--mpth-bg:%s;--mpth-accent:%s;',
			$max_width,
			$border_radius,
			esc_attr( $bg_color ),
			esc_attr( $accent_color )
		);
		?>
		<div id="mpth-popup-overlay" class="mpth-overlay <?php echo esc_attr( $mode_class ); ?>" role="dialog" aria-modal="true" aria-hidden="true" style="<?php echo esc_attr( $dialog_style ); ?>">
			<div class="mpth-modal">
				<button type="button" class="mpth-close-btn" id="mpth-close-btn" aria-label="Tutup Popup">
					<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
						<path d="M12.5 3.5L3.5 12.5M3.5 3.5L12.5 12.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</button>
				<div class="mpth-modal-body">
					<?php if ( $is_banner ) : ?>
						<?php if ( ! empty( $s['banner_link_url'] ) ) : ?>
							<a href="<?php echo esc_url( $s['banner_link_url'] ); ?>"
							   target="<?php echo esc_attr( $s['banner_link_target'] ); ?>"
							   <?php echo '_blank' === $s['banner_link_target'] ? 'rel="noopener noreferrer"' : ''; ?>
							   class="mpth-banner-link">
								<img src="<?php echo esc_url( $s['banner_image_url'] ); ?>" alt="Promo Banner" class="mpth-banner-img" />
							</a>
						<?php else : ?>
							<img src="<?php echo esc_url( $s['banner_image_url'] ); ?>" alt="Promo Banner" class="mpth-banner-img" />
						<?php endif; ?>
					<?php elseif ( $is_donation ) : ?>
						<div class="mpth-donation-card">
							<div class="mpth-donation-header">
								<div class="mpth-donation-icon" aria-hidden="true">
									<svg width="24" height="24" viewBox="0 0 24 24" fill="none">
										<path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="currentColor"/>
									</svg>
								</div>
								<?php if ( ! empty( $s['donation_title'] ) ) : ?>
									<h3 class="mpth-donation-title"><?php echo esc_html( $s['donation_title'] ); ?></h3>
								<?php endif; ?>
								<?php if ( ! empty( $s['donation_subtitle'] ) ) : ?>
									<p class="mpth-donation-subtitle"><?php echo esc_html( $s['donation_subtitle'] ); ?></p>
								<?php endif; ?>
							</div>

							<div class="mpth-donation-body">
								<?php if ( ! empty( $s['donation_qris_url'] ) ) : ?>
									<?php
									$qris_path = wp_parse_url( $s['donation_qris_url'], PHP_URL_PATH );
									$qris_ext  = $qris_path ? strtolower( pathinfo( $qris_path, PATHINFO_EXTENSION ) ) : 'png';
									if ( ! in_array( $qris_ext, array( 'jpg', 'jpeg', 'png', 'gif', 'webp' ), true ) ) {
										$qris_ext = 'png';
									}
									$download_filename = 'QRIS-Donasi-TasikHost.' . $qris_ext;
									?>
									<div class="mpth-qris-box">
										<span class="mpth-qris-badge">SCAN QRIS</span>
										<img src="<?php echo esc_url( $s['donation_qris_url'] ); ?>" alt="Kode QRIS Donasi" class="mpth-qris-img" />
									</div>

									<a href="<?php echo esc_url( $s['donation_qris_url'] ); ?>"
									   download="<?php echo esc_attr( $download_filename ); ?>"
									   data-qris-url="<?php echo esc_url( $s['donation_qris_url'] ); ?>"
									   data-qris-filename="<?php echo esc_attr( $download_filename ); ?>"
									   class="mpth-qris-download-btn">
										<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
											<path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
										</svg>
										<span><?php echo esc_html( $s['donation_download_text'] ); ?></span>
									</a>
								<?php else : ?>
									<div class="mpth-qris-placeholder">
										Kode QRIS belum diatur di pengaturan plugin.
									</div>
								<?php endif; ?>

								<div class="mpth-donation-footer">
									<?php if ( ! empty( $s['donation_payment_note'] ) ) : ?>
										<p class="mpth-donation-payment-note"><?php echo esc_html( $s['donation_payment_note'] ); ?></p>
									<?php endif; ?>
									<?php if ( ! empty( $s['donation_thanks_note'] ) ) : ?>
										<p class="mpth-donation-thanks"><?php echo esc_html( $s['donation_thanks_note'] ); ?></p>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php else : ?>
						<div class="mpth-editor-content">
							<?php echo do_shortcode( wpautop( $s['editor_content'] ) ); ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
