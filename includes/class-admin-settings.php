<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MPTH_Admin_Settings {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MPTH_PLUGIN_DIR . 'tasikhost-modal-popups.php' ), array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Add Settings link on Plugins page.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function add_plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=tasikhost-modal-popups' ) ) . '">Pengaturan</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Register top-level admin menu.
	 */
	public function add_admin_menu() {
		add_menu_page(
			'TasikHost Modal Popups',
			'Modal Popup',
			'manage_options',
			'tasikhost-modal-popups',
			array( $this, 'render_settings_page' ),
			'dashicons-megaphone',
			65
		);
	}

	/**
	 * Enqueue admin CSS, JS, and WordPress Media Library.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'toplevel_page_tasikhost-modal-popups' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_style(
			'mpth-admin-css',
			MPTH_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			MPTH_VERSION
		);

		wp_enqueue_script(
			'mpth-admin-js',
			MPTH_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			MPTH_VERSION,
			true
		);
	}

	/**
	 * Register plugin setting.
	 */
	public function register_settings() {
		register_setting(
			'mpth_settings_group',
			MPTH_OPTION_KEY,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitize and validate submitted settings.
	 *
	 * @param array $input Raw POST input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$defaults = mpth_get_default_settings();
		$old      = mpth_get_settings();
		$output   = array();

		$output['enabled'] = ! empty( $input['enabled'] ) ? 1 : 0;

		$allowed_triggers       = array( 'delay', 'scroll' );
		$output['trigger_type'] = ( isset( $input['trigger_type'] ) && in_array( $input['trigger_type'], $allowed_triggers, true ) )
			? $input['trigger_type']
			: $defaults['trigger_type'];

		$output['trigger_delay'] = isset( $input['trigger_delay'] )
			? max( 0, min( 300, floatval( $input['trigger_delay'] ) ) )
			: $defaults['trigger_delay'];

		$output['trigger_scroll'] = isset( $input['trigger_scroll'] )
			? max( 1, min( 100, absint( $input['trigger_scroll'] ) ) )
			: $defaults['trigger_scroll'];

		$allowed_content_types  = array( 'banner', 'editor', 'donation' );
		$output['content_type'] = ( isset( $input['content_type'] ) && in_array( $input['content_type'], $allowed_content_types, true ) )
			? $input['content_type']
			: $defaults['content_type'];

		$banner_url = isset( $input['banner_image_url'] ) ? esc_url_raw( trim( $input['banner_image_url'] ) ) : '';
		if ( ! empty( $banner_url ) && ! $this->is_allowed_image_url( $banner_url ) ) {
			add_settings_error(
				MPTH_OPTION_KEY,
				'mpth_invalid_image',
				'Format gambar banner harus berupa JPG, JPEG, PNG, GIF, atau WEBP.',
				'error'
			);
			$banner_url = $old['banner_image_url'];
		}
		$output['banner_image_url'] = $banner_url;
		$output['banner_image_id']  = isset( $input['banner_image_id'] ) ? absint( $input['banner_image_id'] ) : 0;

		$output['banner_link_url'] = isset( $input['banner_link_url'] )
			? esc_url_raw( trim( $input['banner_link_url'] ) )
			: '';

		$allowed_targets              = array( '_blank', '_self' );
		$output['banner_link_target'] = ( isset( $input['banner_link_target'] ) && in_array( $input['banner_link_target'], $allowed_targets, true ) )
			? $input['banner_link_target']
			: '_blank';

		$output['banner_max_width'] = isset( $input['banner_max_width'] )
			? max( 200, min( 1400, absint( $input['banner_max_width'] ) ) )
			: $defaults['banner_max_width'];

		$output['editor_content'] = isset( $input['editor_content'] )
			? wp_kses_post( $input['editor_content'] )
			: '';

		$output['editor_max_width'] = isset( $input['editor_max_width'] )
			? max( 280, min( 1200, absint( $input['editor_max_width'] ) ) )
			: $defaults['editor_max_width'];

		$bg_color = isset( $input['editor_bg_color'] ) ? sanitize_hex_color( $input['editor_bg_color'] ) : '';
		$output['editor_bg_color'] = ! empty( $bg_color ) ? $bg_color : $defaults['editor_bg_color'];

		// Donation Popup settings.
		$output['donation_title'] = isset( $input['donation_title'] )
			? sanitize_text_field( $input['donation_title'] )
			: $defaults['donation_title'];

		$output['donation_subtitle'] = isset( $input['donation_subtitle'] )
			? sanitize_textarea_field( $input['donation_subtitle'] )
			: $defaults['donation_subtitle'];

		$qris_url = isset( $input['donation_qris_url'] ) ? esc_url_raw( trim( $input['donation_qris_url'] ) ) : '';
		if ( ! empty( $qris_url ) && ! $this->is_allowed_image_url( $qris_url ) ) {
			add_settings_error(
				MPTH_OPTION_KEY,
				'mpth_invalid_qris_image',
				'Format gambar QRIS harus berupa JPG, JPEG, PNG, GIF, atau WEBP.',
				'error'
			);
			$qris_url = $old['donation_qris_url'];
		}
		$output['donation_qris_url'] = $qris_url;
		$output['donation_qris_id']  = isset( $input['donation_qris_id'] ) ? absint( $input['donation_qris_id'] ) : 0;

		$output['donation_download_text'] = isset( $input['donation_download_text'] ) && '' !== trim( $input['donation_download_text'] )
			? sanitize_text_field( $input['donation_download_text'] )
			: $defaults['donation_download_text'];

		$output['donation_payment_note'] = isset( $input['donation_payment_note'] )
			? sanitize_textarea_field( $input['donation_payment_note'] )
			: $defaults['donation_payment_note'];

		$output['donation_thanks_note'] = isset( $input['donation_thanks_note'] )
			? sanitize_text_field( $input['donation_thanks_note'] )
			: $defaults['donation_thanks_note'];

		$accent_color = isset( $input['donation_accent_color'] ) ? sanitize_hex_color( $input['donation_accent_color'] ) : '';
		$output['donation_accent_color'] = ! empty( $accent_color ) ? $accent_color : $defaults['donation_accent_color'];

		$output['donation_max_width'] = isset( $input['donation_max_width'] )
			? max( 320, min( 800, absint( $input['donation_max_width'] ) ) )
			: $defaults['donation_max_width'];

		$allowed_frequencies = array( 'always', 'session', 'daily', 'weekly' );
		$output['frequency'] = ( isset( $input['frequency'] ) && in_array( $input['frequency'], $allowed_frequencies, true ) )
			? $input['frequency']
			: $defaults['frequency'];

		$allowed_pages         = array( 'all', 'home' );
		$output['page_target'] = ( isset( $input['page_target'] ) && in_array( $input['page_target'], $allowed_pages, true ) )
			? $input['page_target']
			: $defaults['page_target'];

		$output['close_on_overlay'] = ! empty( $input['close_on_overlay'] ) ? 1 : 0;
		$output['close_on_esc']     = ! empty( $input['close_on_esc'] ) ? 1 : 0;
		$output['close_delay']      = isset( $input['close_delay'] )
			? max( 0, min( 600, absint( $input['close_delay'] ) ) )
			: $defaults['close_delay'];
		$output['border_radius']    = isset( $input['border_radius'] )
			? max( 0, min( 40, absint( $input['border_radius'] ) ) )
			: $defaults['border_radius'];

		$freq_version = isset( $old['freq_version'] ) ? absint( $old['freq_version'] ) : 1;
		if ( ! empty( $input['bump_freq_version'] ) ) {
			$freq_version++;
		}
		$output['freq_version'] = $freq_version;

		return $output;
	}

	/**
	 * Validate image URL extension for jpg, jpeg, png, gif, webp.
	 *
	 * @param string $url Image URL.
	 * @return bool
	 */
	private function is_allowed_image_url( $url ) {
		$path = wp_parse_url( $url, PHP_URL_PATH );
		if ( empty( $path ) ) {
			return true; // Allow dynamic URLs without path extension if any.
		}
		$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		if ( empty( $ext ) ) {
			return true;
		}
		return in_array( $ext, array( 'jpg', 'jpeg', 'png', 'gif', 'webp' ), true );
	}

	/**
	 * Render admin settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s = mpth_get_settings();
		?>
		<div class="wrap mpth-admin-wrap">
			<div class="mpth-header">
				<div>
					<h1>TasikHost Modal Popups <span class="mpth-version">v<?php echo esc_html( MPTH_VERSION ); ?></span></h1>
					<p class="description">Atur popup banner gambar atau konten HTML/Text Editor lengkap dengan pemicu durasi/scroll dan aturan frekuensi kunjungan.</p>
				</div>
			</div>

			<?php settings_errors(); ?>

			<form method="post" action="options.php" class="mpth-form">
				<?php settings_fields( 'mpth_settings_group' ); ?>

				<!-- 1. Status & Target -->
				<div class="mpth-card">
					<h2 class="mpth-card-title">1. Status & Target Halaman</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">Aktifkan Popup</th>
							<td>
								<label class="mpth-switch">
									<input type="checkbox" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[enabled]" value="1" <?php checked( 1, $s['enabled'] ); ?> />
									<span class="mpth-slider"></span>
								</label>
								<span class="mpth-inline-note">Centang/aktifkan untuk menampilkan popup di website.</span>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="mpth_page_target">Target Halaman</label></th>
							<td>
								<select id="mpth_page_target" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[page_target]">
									<option value="all" <?php selected( 'all', $s['page_target'] ); ?>>Semua Halaman (Seluruh Website)</option>
									<option value="home" <?php selected( 'home', $s['page_target'] ); ?>>Hanya Halaman Depan (Homepage / Front Page)</option>
								</select>
							</td>
						</tr>
					</table>
				</div>

				<!-- 2. Pemicu Kemunculan -->
				<div class="mpth-card">
					<h2 class="mpth-card-title">2. Pemicu Kemunculan Popup (Trigger)</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">Kapan Popup Muncul?</th>
							<td>
								<fieldset class="mpth-radio-group">
									<label>
										<input type="radio" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[trigger_type]" value="delay" <?php checked( 'delay', $s['trigger_type'] ); ?> />
										<strong>Berdasarkan Durasi Berkunjung (Detik)</strong>
									</label>
									<label>
										<input type="radio" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[trigger_type]" value="scroll" <?php checked( 'scroll', $s['trigger_type'] ); ?> />
										<strong>Berdasarkan Scroll Halaman (%)</strong>
									</label>
								</fieldset>
							</td>
						</tr>
						<tr class="mpth-trigger-row mpth-trigger-delay">
							<th scope="row"><label for="mpth_trigger_delay">Durasi Tunggu (Detik)</label></th>
							<td>
								<input type="number" id="mpth_trigger_delay" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[trigger_delay]" value="<?php echo esc_attr( $s['trigger_delay'] ); ?>" min="0" max="300" step="0.5" class="small-text" /> detik
								<p class="description">Contoh: <code>3</code> untuk muncul 3 detik setelah halaman dibuka, atau <code>0</code> untuk langsung muncul.</p>
							</td>
						</tr>
						<tr class="mpth-trigger-row mpth-trigger-scroll">
							<th scope="row"><label for="mpth_trigger_scroll">Persentase Scroll (%)</label></th>
							<td>
								<input type="number" id="mpth_trigger_scroll" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[trigger_scroll]" value="<?php echo esc_attr( $s['trigger_scroll'] ); ?>" min="1" max="100" step="1" class="small-text" /> %
								<p class="description">Contoh: <code>30</code> berarti popup muncul saat pengunjung men-scroll 30% dari tinggi halaman.</p>
							</td>
						</tr>
					</table>
				</div>

				<!-- 3. Tipe & Konten Popup -->
				<div class="mpth-card">
					<h2 class="mpth-card-title">3. Tipe & Desain Konten Popup</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">Pilih Tipe Popup</th>
							<td>
								<fieldset class="mpth-radio-group">
									<label>
										<input type="radio" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[content_type]" value="banner" <?php checked( 'banner', $s['content_type'] ); ?> />
										<strong>Full Banner / Gambar</strong> (JPG, JPEG, PNG, GIF, WEBP)
									</label>
									<label>
										<input type="radio" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[content_type]" value="editor" <?php checked( 'editor', $s['content_type'] ); ?> />
										<strong>HTML / Text Editor WordPress</strong> (Desain Bebas)
									</label>
									<label>
										<input type="radio" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[content_type]" value="donation" <?php checked( 'donation', $s['content_type'] ); ?> />
										<strong>Custom Popup Donasi (QRIS)</strong>
									</label>
								</fieldset>
							</td>
						</tr>
					</table>

					<!-- Banner Mode -->
					<div class="mpth-content-section mpth-content-banner">
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="mpth_banner_image_url">Gambar Banner</label></th>
								<td>
									<input type="hidden" id="mpth_banner_image_id" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[banner_image_id]" value="<?php echo esc_attr( $s['banner_image_id'] ); ?>" />
									<div class="mpth-media-row">
										<input type="url" id="mpth_banner_image_url" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[banner_image_url]" value="<?php echo esc_url( $s['banner_image_url'] ); ?>" class="regular-text" placeholder="https://..." />
										<button type="button" class="button button-secondary" id="mpth_upload_banner_btn">Upload / Pilih Media</button>
										<button type="button" class="button button-link-delete" id="mpth_remove_banner_btn" <?php echo empty( $s['banner_image_url'] ) ? 'style="display:none;"' : ''; ?>>Hapus</button>
									</div>
									<p class="description">Mendukung format gambar: <strong>JPG, JPEG, PNG, GIF, WEBP</strong>.</p>
									<div id="mpth_banner_preview_wrap" class="mpth-banner-preview" <?php echo empty( $s['banner_image_url'] ) ? 'style="display:none;"' : ''; ?>>
										<img id="mpth_banner_preview_img" src="<?php echo esc_url( $s['banner_image_url'] ); ?>" alt="Preview Banner" />
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_banner_link_url">Link Target Banner</label></th>
								<td>
									<input type="url" id="mpth_banner_link_url" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[banner_link_url]" value="<?php echo esc_url( $s['banner_link_url'] ); ?>" class="regular-text" placeholder="https://tasikhost.co.id/promo" />
									<p class="description">Opsional. Jika diisi, pengunjung yang mengklik banner akan diarahkan ke URL ini.</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_banner_link_target">Buka Link Di</label></th>
								<td>
									<select id="mpth_banner_link_target" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[banner_link_target]">
										<option value="_blank" <?php selected( '_blank', $s['banner_link_target'] ); ?>>Tab Baru (_blank)</option>
										<option value="_self" <?php selected( '_self', $s['banner_link_target'] ); ?>>Tab yang Sama (_self)</option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_banner_max_width">Lebar Maksimal Banner (px)</label></th>
								<td>
									<input type="number" id="mpth_banner_max_width" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[banner_max_width]" value="<?php echo esc_attr( $s['banner_max_width'] ); ?>" min="200" max="1400" step="10" class="small-text" /> px
									<p class="description">Otomatis menyesuaikan layar HP/tablet (responsif).</p>
								</td>
							</tr>
						</table>
					</div>

					<!-- Editor Mode -->
					<div class="mpth-content-section mpth-content-editor">
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">Konten HTML / Text Editor</th>
								<td>
									<?php
									wp_editor(
										$s['editor_content'],
										'mpth_editor_content',
										array(
											'textarea_name' => MPTH_OPTION_KEY . '[editor_content]',
											'textarea_rows' => 10,
											'media_buttons' => true,
											'teeny'         => false,
											'quicktags'     => true,
										)
									);
									?>
									<p class="description">Anda bebas mendesain konten menggunakan mode Visual maupun Text/HTML, termasuk menambahkan gambar dan shortcode.</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_editor_max_width">Lebar Maksimal Modal (px)</label></th>
								<td>
									<input type="number" id="mpth_editor_max_width" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[editor_max_width]" value="<?php echo esc_attr( $s['editor_max_width'] ); ?>" min="280" max="1200" step="10" class="small-text" /> px
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_editor_bg_color">Warna Latar Modal</label></th>
								<td>
									<input type="text" id="mpth_editor_bg_color" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[editor_bg_color]" value="<?php echo esc_attr( $s['editor_bg_color'] ); ?>" class="mpth-color-picker" data-default-color="#ffffff" />
								</td>
							</tr>
						</table>
					</div>

					<!-- Donation Mode -->
					<div class="mpth-content-section mpth-content-donation">
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="mpth_donation_title">Judul Popup Donasi</label></th>
								<td>
									<input type="text" id="mpth_donation_title" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[donation_title]" value="<?php echo esc_attr( $s['donation_title'] ); ?>" class="large-text" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_donation_subtitle">Deskripsi / Subjudul</label></th>
								<td>
									<textarea id="mpth_donation_subtitle" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[donation_subtitle]" rows="3" class="large-text"><?php echo esc_textarea( $s['donation_subtitle'] ); ?></textarea>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_donation_qris_url">Gambar Kode QRIS</label></th>
								<td>
									<input type="hidden" id="mpth_donation_qris_id" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[donation_qris_id]" value="<?php echo esc_attr( $s['donation_qris_id'] ); ?>" />
									<div class="mpth-media-row">
										<input type="url" id="mpth_donation_qris_url" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[donation_qris_url]" value="<?php echo esc_url( $s['donation_qris_url'] ); ?>" class="regular-text" placeholder="https://.../qris.png" />
										<button type="button" class="button button-secondary" id="mpth_upload_qris_btn">Upload / Pilih Media</button>
										<button type="button" class="button button-link-delete" id="mpth_remove_qris_btn" <?php echo empty( $s['donation_qris_url'] ) ? 'style="display:none;"' : ''; ?>>Hapus</button>
									</div>
									<p class="description">Masukkan link gambar QRIS atau upload dari Media Library (JPG, PNG, JPEG, GIF, WEBP).</p>
									<div id="mpth_qris_preview_wrap" class="mpth-banner-preview" <?php echo empty( $s['donation_qris_url'] ) ? 'style="display:none;"' : ''; ?>>
										<img id="mpth_qris_preview_img" src="<?php echo esc_url( $s['donation_qris_url'] ); ?>" alt="Preview QRIS" />
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_donation_download_text">Teks Tombol Download</label></th>
								<td>
									<input type="text" id="mpth_donation_download_text" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[donation_download_text]" value="<?php echo esc_attr( $s['donation_download_text'] ); ?>" class="regular-text" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_donation_payment_note">Keterangan Pembayaran</label></th>
								<td>
									<textarea id="mpth_donation_payment_note" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[donation_payment_note]" rows="2" class="large-text"><?php echo esc_textarea( $s['donation_payment_note'] ); ?></textarea>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_donation_thanks_note">Pesan Terima Kasih</label></th>
								<td>
									<input type="text" id="mpth_donation_thanks_note" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[donation_thanks_note]" value="<?php echo esc_attr( $s['donation_thanks_note'] ); ?>" class="regular-text" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_donation_accent_color">Warna Aksen Utama</label></th>
								<td>
									<input type="text" id="mpth_donation_accent_color" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[donation_accent_color]" value="<?php echo esc_attr( $s['donation_accent_color'] ); ?>" class="mpth-color-picker" data-default-color="#2563eb" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="mpth_donation_max_width">Lebar Maksimal Modal (px)</label></th>
								<td>
									<input type="number" id="mpth_donation_max_width" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[donation_max_width]" value="<?php echo esc_attr( $s['donation_max_width'] ); ?>" min="320" max="800" step="10" class="small-text" /> px
								</td>
							</tr>
						</table>
					</div>
				</div>

				<!-- 4. Frekuensi & Perilaku -->
				<div class="mpth-card">
					<h2 class="mpth-card-title">4. Frekuensi Kemunculan & Tampilan</h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="mpth_frequency">Aturan Frekuensi</label></th>
							<td>
								<select id="mpth_frequency" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[frequency]">
									<option value="always" <?php selected( 'always', $s['frequency'] ); ?>>Selalu muncul setiap membuka halaman apa saja</option>
									<option value="session" <?php selected( 'session', $s['frequency'] ); ?>>Sekali per sesi kunjungan browser</option>
									<option value="daily" <?php selected( 'daily', $s['frequency'] ); ?>>Hanya muncul sekali per hari (1x dalam 24 jam)</option>
									<option value="weekly" <?php selected( 'weekly', $s['frequency'] ); ?>>Hanya muncul sekali seminggu (1x dalam 7 hari)</option>
								</select>
								<p class="description">Mengatur apakah popup selalu tampil di setiap halaman atau dibatasi per hari / per minggu / per sesi.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="mpth_border_radius">Sudut Membulat / Radius (px)</label></th>
							<td>
								<input type="number" id="mpth_border_radius" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[border_radius]" value="<?php echo esc_attr( $s['border_radius'] ); ?>" min="0" max="40" step="1" class="small-text" /> px
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="mpth_close_delay">Tunda Tombol Tutup / Countdown (Detik)</label></th>
							<td>
								<input type="number" id="mpth_close_delay" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[close_delay]" value="<?php echo esc_attr( $s['close_delay'] ); ?>" min="0" max="600" step="1" class="small-text" /> detik
								<p class="description">Isi <code>0</code> agar tombol <strong>×</strong> langsung bisa diklik. Jika diisi (misal <code>10</code> atau <code>60</code>), tombol tutup akan menampilkan hitung mundur detik dan baru berubah menjadi <strong>×</strong> yang bisa diklik setelah waktu habis.</p>
							</td>
						</tr>
						<tr>
							<th scope="row">Opsi Menutup Popup</th>
							<td>
								<label style="display:block; margin-bottom:6px;">
									<input type="checkbox" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[close_on_overlay]" value="1" <?php checked( 1, $s['close_on_overlay'] ); ?> />
									Tutup popup saat mengklik area gelap di luar popup
								</label>
								<label style="display:block;">
									<input type="checkbox" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[close_on_esc]" value="1" <?php checked( 1, $s['close_on_esc'] ); ?> />
									Tutup popup saat menekan tombol <code>ESC</code>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row">Reset Cache Pengunjung</th>
							<td>
								<label style="display:block; margin-bottom:8px;">
									<input type="checkbox" name="<?php echo esc_attr( MPTH_OPTION_KEY ); ?>[bump_freq_version]" value="1" />
									Reset riwayat tampil untuk <strong>semua pengunjung</strong> saat menyimpan (cocok jika Anda baru mengganti promo/banner)
								</label>
								<button type="button" class="button button-secondary" id="mpth_reset_local_btn">Reset Riwayat di Browser Saya (Untuk Testing)</button>
								<span id="mpth_reset_local_msg" style="margin-left:8px; color:#00a32a; display:none;">Berhasil direset! Silakan buka halaman website.</span>
							</td>
						</tr>
					</table>
				</div>

				<?php submit_button( 'Simpan Pengaturan Popup' ); ?>
			</form>

			<div class="mpth-footer-credit">
				<strong>TasikHost Modal Popups</strong> v<?php echo esc_html( MPTH_VERSION ); ?> &bull; Author: <a href="https://profiles.wordpress.org/tasikhost/" target="_blank" rel="noopener noreferrer">TasikHost Team</a>
			</div>
		</div>
		<?php
	}
}
