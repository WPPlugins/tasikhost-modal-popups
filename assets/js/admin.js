(function ($) {
	'use strict';

	$(document).ready(function () {
		// Initialize color picker
		if ($.fn.wpColorPicker) {
			$('.mpth-color-picker').wpColorPicker();
		}

		// Toggle trigger type rows
		function toggleTriggerFields() {
			var type = $('input[name="mpth_popup_settings[trigger_type]"]:checked').val();
			$('.mpth-trigger-row').hide();
			if (type === 'scroll') {
				$('.mpth-trigger-scroll').show();
			} else {
				$('.mpth-trigger-delay').show();
			}
		}

		// Toggle content type sections
		function toggleContentSections() {
			var type = $('input[name="mpth_popup_settings[content_type]"]:checked').val();
			$('.mpth-content-section').hide();
			if (type === 'editor') {
				$('.mpth-content-editor').show();
			} else if (type === 'donation') {
				$('.mpth-content-donation').show();
			} else {
				$('.mpth-content-banner').show();
			}
		}

		toggleTriggerFields();
		toggleContentSections();

		$('input[name="mpth_popup_settings[trigger_type]"]').on('change', toggleTriggerFields);
		$('input[name="mpth_popup_settings[content_type]"]').on('change', toggleContentSections);

		// WordPress Media Uploader for Banner
		var mediaFrame;
		var allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];

		$('#mpth_upload_banner_btn').on('click', function (e) {
			e.preventDefault();

			if (mediaFrame) {
				mediaFrame.open();
				return;
			}

			mediaFrame = wp.media({
				title: 'Pilih atau Upload Gambar Banner (JPG, PNG, JPEG, GIF, WEBP)',
				button: {
					text: 'Gunakan Gambar Ini'
				},
				library: {
					type: 'image'
				},
				multiple: false
			});

			mediaFrame.on('select', function () {
				var attachment = mediaFrame.state().get('selection').first().toJSON();
				var mime = (attachment.mime || '').toLowerCase();

				if (mime && allowedMimes.indexOf(mime) === -1) {
					alert('Format gambar tidak didukung. Silakan pilih file JPG, JPEG, PNG, GIF, atau WEBP.');
					return;
				}

				$('#mpth_banner_image_id').val(attachment.id);
				$('#mpth_banner_image_url').val(attachment.url);
				$('#mpth_banner_preview_img').attr('src', attachment.url);
				$('#mpth_banner_preview_wrap').show();
				$('#mpth_remove_banner_btn').show();
			});

			mediaFrame.open();
		});

		// Live preview if URL typed manually
		$('#mpth_banner_image_url').on('input change', function () {
			var url = $.trim($(this).val());
			if (url) {
				$('#mpth_banner_preview_img').attr('src', url);
				$('#mpth_banner_preview_wrap').show();
				$('#mpth_remove_banner_btn').show();
			} else {
				$('#mpth_banner_preview_wrap').hide();
				$('#mpth_remove_banner_btn').hide();
			}
		});

		// Remove banner image
		$('#mpth_remove_banner_btn').on('click', function (e) {
			e.preventDefault();
			$('#mpth_banner_image_id').val(0);
			$('#mpth_banner_image_url').val('');
			$('#mpth_banner_preview_img').attr('src', '');
			$('#mpth_banner_preview_wrap').hide();
			$(this).hide();
		});

		// WordPress Media Uploader for QRIS
		var qrisMediaFrame;
		$('#mpth_upload_qris_btn').on('click', function (e) {
			e.preventDefault();

			if (qrisMediaFrame) {
				qrisMediaFrame.open();
				return;
			}

			qrisMediaFrame = wp.media({
				title: 'Pilih atau Upload Gambar Kode QRIS (JPG, PNG, JPEG, GIF, WEBP)',
				button: {
					text: 'Gunakan QRIS Ini'
				},
				library: {
					type: 'image'
				},
				multiple: false
			});

			qrisMediaFrame.on('select', function () {
				var attachment = qrisMediaFrame.state().get('selection').first().toJSON();
				var mime = (attachment.mime || '').toLowerCase();

				if (mime && allowedMimes.indexOf(mime) === -1) {
					alert('Format gambar tidak didukung. Silakan pilih file JPG, JPEG, PNG, GIF, atau WEBP.');
					return;
				}

				$('#mpth_donation_qris_id').val(attachment.id);
				$('#mpth_donation_qris_url').val(attachment.url);
				$('#mpth_qris_preview_img').attr('src', attachment.url);
				$('#mpth_qris_preview_wrap').show();
				$('#mpth_remove_qris_btn').show();
			});

			qrisMediaFrame.open();
		});

		// Live preview if QRIS URL typed manually
		$('#mpth_donation_qris_url').on('input change', function () {
			var url = $.trim($(this).val());
			if (url) {
				$('#mpth_qris_preview_img').attr('src', url);
				$('#mpth_qris_preview_wrap').show();
				$('#mpth_remove_qris_btn').show();
			} else {
				$('#mpth_qris_preview_wrap').hide();
				$('#mpth_remove_qris_btn').hide();
			}
		});

		// Remove QRIS image
		$('#mpth_remove_qris_btn').on('click', function (e) {
			e.preventDefault();
			$('#mpth_donation_qris_id').val(0);
			$('#mpth_donation_qris_url').val('');
			$('#mpth_qris_preview_img').attr('src', '');
			$('#mpth_qris_preview_wrap').hide();
			$(this).hide();
		});

		// Reset local browser frequency cache for testing
		$('#mpth_reset_local_btn').on('click', function () {
			try {
				localStorage.removeItem('mpth_popup_state');
				sessionStorage.removeItem('mpth_popup_session');
			} catch (err) {}
			$('#mpth_reset_local_msg').fadeIn(200).delay(3000).fadeOut(400);
		});
	});
})(jQuery);
