/* Sercon WhatsApp Clínica v1.0.0 */
(function () {
	'use strict';

	var cfg = window.SerconWA || {};
	var root = document.getElementById('sercon-wa');
	if (!root || !cfg.phone) { return; }

	var panel   = root.querySelector('.swa-panel');
	var launch  = root.querySelector('.swa-launch');
	var label   = root.querySelector('.swa-label');
	var closeBt = root.querySelector('.swa-close');
	var form    = root.querySelector('.swa-foot');
	var input   = root.querySelector('.swa-input');
	var KEY     = 'serconWA_seen';
	var readyTimer;

	function store(k, v) {
		try { if (v === undefined) { return sessionStorage.getItem(k); } sessionStorage.setItem(k, v); } catch (e) { return null; }
	}

	function track(event, detail) {
		if (!cfg.track) { return; }
		var data = { event_category: 'WhatsApp', event_label: detail || '', page_location: location.href };
		try {
			if (typeof window.gtag === 'function') { window.gtag('event', event, data); }
			if (Array.isArray(window.dataLayer)) { window.dataLayer.push(Object.assign({ event: event }, data)); }
			if (typeof window.fbq === 'function' && event === 'whatsapp_click') { window.fbq('track', 'Contact', { content_name: detail || 'WhatsApp' }); }
		} catch (e) { /* noop */ }
	}

	function fill(tpl) {
		return String(tpl || '')
			.replace(/\{page\}/g, document.title)
			.replace(/\{url\}/g, location.href);
	}

	function open(auto) {
		if (root.classList.contains('is-active')) { return; }
		root.classList.add('is-active', 'is-seen');
		panel.setAttribute('aria-hidden', 'false');
		launch.setAttribute('aria-expanded', 'true');
		store(KEY, '1');
		// Efecto "escribiendo..." antes del saludo automático
		clearTimeout(readyTimer);
		if (!root.classList.contains('is-ready')) {
			readyTimer = setTimeout(function () { root.classList.add('is-ready'); }, 1400);
		}
		track('whatsapp_open', auto ? 'auto' : 'manual');
	}

	function close() {
		root.classList.remove('is-active');
		panel.setAttribute('aria-hidden', 'true');
		launch.setAttribute('aria-expanded', 'false');
	}

	function send(message, labelText) {
		var url = 'https://wa.me/' + encodeURIComponent(cfg.phone) + '?text=' + encodeURIComponent(message);
		track('whatsapp_click', labelText || 'mensaje libre');
		var w = window.open(url, '_blank');
		if (w) { w.opener = null; } else { location.href = url; }
	}

	launch.addEventListener('click', function () {
		root.classList.contains('is-active') ? close() : open(false);
	});
	if (label) { label.addEventListener('click', function () { open(false); }); }
	closeBt.addEventListener('click', close);

	root.querySelectorAll('.swa-opt').forEach(function (btn) {
		btn.addEventListener('click', function () {
			send(btn.getAttribute('data-msg'), btn.getAttribute('data-label'));
		});
	});

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var text = input.value.trim();
		send(text ? text : fill(cfg.defaultMsg), text ? 'mensaje escrito' : 'mensaje por defecto');
		input.value = '';
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && root.classList.contains('is-active')) { close(); launch.focus(); }
	});

	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('.swa-inline-btn');
		if (a) { track('whatsapp_click', a.textContent.trim()); }
	});

	// Saludo automático (una vez por sesión)
	if (store(KEY)) {
		root.classList.add('is-seen');
	} else if (cfg.autoOpen) {
		setTimeout(function () { open(true); }, Math.max(0, parseInt(cfg.delay, 10) || 0) * 1000);
	}
})();
