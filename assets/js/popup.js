(function () {
	'use strict';

	if (typeof mpthConfig === 'undefined') {
		return;
	}

	var overlay = document.getElementById('mpth-popup-overlay');
	var closeBtn = document.getElementById('mpth-close-btn');
	if (!overlay) {
		return;
	}

	var STORAGE_KEY = 'mpth_popup_state';
	var SESSION_KEY = 'mpth_popup_session';
	var DAY_MS = 24 * 60 * 60 * 1000;
	var WEEK_MS = 7 * DAY_MS;
	var hasOpened = false;
	var isCloseLocked = false;
	var countdownTimer = null;
	var closeBtnOriginalHtml = closeBtn ? closeBtn.innerHTML : '';

	function canShowPopup() {
		var freq = mpthConfig.frequency || 'always';
		var version = Number(mpthConfig.freqVersion || 1);

		if (freq === 'always') {
			return true;
		}

		if (freq === 'session') {
			try {
				var sess = sessionStorage.getItem(SESSION_KEY);
				if (sess && Number(sess) === version) {
					return false;
				}
			} catch (e) {}
			return true;
		}

		try {
			var raw = localStorage.getItem(STORAGE_KEY);
			if (!raw) {
				return true;
			}
			var state = JSON.parse(raw);
			if (!state || Number(state.version) !== version) {
				return true;
			}
			var elapsed = Date.now() - Number(state.timestamp || 0);
			if (freq === 'daily') {
				return elapsed >= DAY_MS;
			}
			if (freq === 'weekly') {
				return elapsed >= WEEK_MS;
			}
		} catch (e) {
			return true;
		}

		return true;
	}

	function markPopupShown() {
		var freq = mpthConfig.frequency || 'always';
		var version = Number(mpthConfig.freqVersion || 1);

		if (freq === 'always') {
			return;
		}

		if (freq === 'session') {
			try {
				sessionStorage.setItem(SESSION_KEY, String(version));
			} catch (e) {}
			return;
		}

		try {
			localStorage.setItem(
				STORAGE_KEY,
				JSON.stringify({
					version: version,
					timestamp: Date.now()
				})
			);
		} catch (e) {}
	}

	function startCloseCountdown() {
		var delaySec = parseInt(mpthConfig.closeDelay || 0, 10);
		if (!closeBtn || isNaN(delaySec) || delaySec <= 0) {
			return;
		}

		var remaining = delaySec;
		isCloseLocked = true;
		closeBtn.disabled = true;
		closeBtn.classList.add('mpth-close-locked');
		closeBtn.setAttribute('aria-label', 'Tunggu ' + remaining + ' detik untuk menutup');
		closeBtn.textContent = String(remaining);

		countdownTimer = setInterval(function () {
			remaining -= 1;
			if (remaining > 0) {
				closeBtn.textContent = String(remaining);
				closeBtn.setAttribute('aria-label', 'Tunggu ' + remaining + ' detik untuk menutup');
			} else {
				clearInterval(countdownTimer);
				countdownTimer = null;
				isCloseLocked = false;
				closeBtn.disabled = false;
				closeBtn.classList.remove('mpth-close-locked');
				closeBtn.setAttribute('aria-label', 'Tutup Popup');
				closeBtn.innerHTML = closeBtnOriginalHtml;
			}
		}, 1000);
	}

	function openPopup() {
		if (hasOpened) {
			return;
		}
		hasOpened = true;
		overlay.classList.add('mpth-open');
		overlay.setAttribute('aria-hidden', 'false');
		markPopupShown();
		startCloseCountdown();
	}

	function closePopup() {
		if (isCloseLocked) {
			return;
		}
		overlay.classList.remove('mpth-open');
		overlay.setAttribute('aria-hidden', 'true');
	}

	if (!canShowPopup()) {
		return;
	}

	// Close handlers
	if (closeBtn) {
		closeBtn.addEventListener('click', closePopup);
	}

	if (mpthConfig.closeOnOverlay) {
		overlay.addEventListener('click', function (e) {
			if (e.target === overlay) {
				closePopup();
			}
		});
	}

	if (mpthConfig.closeOnEsc) {
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && overlay.classList.contains('mpth-open')) {
				closePopup();
			}
		});
	}

	// Reliable QRIS image download handler
	var downloadBtn = overlay.querySelector('.mpth-qris-download-btn');
	if (downloadBtn) {
		downloadBtn.addEventListener('click', function (e) {
			var url = downloadBtn.getAttribute('data-qris-url');
			var filename = downloadBtn.getAttribute('data-qris-filename') || 'QRIS-Donasi-TasikHost.png';
			if (!url || !window.fetch || !window.URL) {
				return;
			}
			e.preventDefault();
			fetch(url, { mode: 'cors' })
				.then(function (resp) {
					if (!resp.ok) {
						throw new Error('Network error');
					}
					return resp.blob();
				})
				.then(function (blob) {
					var blobUrl = URL.createObjectURL(blob);
					var a = document.createElement('a');
					a.href = blobUrl;
					a.download = filename;
					document.body.appendChild(a);
					a.click();
					document.body.removeChild(a);
					setTimeout(function () {
						URL.revokeObjectURL(blobUrl);
					}, 1500);
				})
				.catch(function () {
					// Fallback if CORS blocks fetch
					window.open(url, '_blank', 'noopener,noreferrer');
				});
		});
	}

	// Trigger logic
	var triggerType = mpthConfig.triggerType || 'delay';

	if (triggerType === 'scroll') {
		var targetPercent = Math.max(1, Math.min(100, Number(mpthConfig.triggerScroll || 30)));

		var onScroll = function () {
			if (hasOpened) {
				window.removeEventListener('scroll', onScroll);
				return;
			}
			var scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
			var docHeight = Math.max(
				document.body.scrollHeight,
				document.documentElement.scrollHeight
			);
			var winHeight = window.innerHeight || document.documentElement.clientHeight;
			var maxScroll = docHeight - winHeight;
			var currentPercent = maxScroll > 0 ? (scrollTop / maxScroll) * 100 : 100;

			if (currentPercent >= targetPercent) {
				window.removeEventListener('scroll', onScroll);
				openPopup();
			}
		};

		window.addEventListener('scroll', onScroll, { passive: true });
		// Also check immediately in case the page has no scrollbar or is already scrolled
		if (document.documentElement.scrollHeight <= window.innerHeight) {
			setTimeout(openPopup, 500);
		} else {
			onScroll();
		}
	} else {
		var delayMs = Math.max(0, Number(mpthConfig.triggerDelay || 0)) * 1000;
		setTimeout(openPopup, delayMs);
	}
})();
