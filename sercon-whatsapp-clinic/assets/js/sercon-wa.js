/* Sercon WhatsApp Clínica v2.1.2 */
(function () {
	'use strict';

	var cfg  = window.SerconWA || {};
	var root = document.getElementById('sercon-wa');
	if (!root || !cfg.phone) { return; }

	var $  = function (sel, ctx) { return (ctx || root).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || root).querySelectorAll(sel)); };

	var panel  = $('.swa-panel');
	var body   = $('.swa-body');
	var launch = $('.swa-launch');
	var label  = $('.swa-label');
	var foot   = $('.swa-foot');
	var input  = $('.swa-input');
	var form   = $('.swa-form');
	var exitEl = $('.swa-exit');
	var clinic = cfg.clinic || 'Clínica';
	var readyTimer;

	/* ---------- Utilidades ---------- */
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

	function el(tag, cls, text) {
		var n = document.createElement(tag);
		if (cls) { n.className = cls; }
		if (text !== undefined) { n.textContent = text; }
		return n;
	}

	function fill(tpl) {
		return String(tpl || '').replace(/\{page\}/g, document.title).replace(/\{url\}/g, location.href);
	}

	/**
	 * Quita emojis y símbolos gráficos del texto que va a WhatsApp.
	 * WhatsApp Web / Escritorio no decodifica bien los emojis que llegan por enlace
	 * wa.me y los muestra como "�". Letras con tilde, ñ, ° y * (negrita) se conservan.
	 */
	function cleanText(text) {
		return String(text || '')
			.replace(/[\u{1F000}-\u{1FAFF}\u{2190}-\u{21FF}\u{2300}-\u{23FF}\u{2460}-\u{24FF}\u{25A0}-\u{27BF}\u{2900}-\u{297F}\u{2B00}-\u{2BFF}\u{3030}\u{303D}\u{3297}\u{3299}\u{E000}-\u{F8FF}\u{FE00}-\u{FE0F}\u{200D}\u{20E3}\u{E0020}-\u{E007F}\u{FFFD}]/gu, '')
			.replace(/[\uD800-\uDFFF]/g, '')      // restos de pares sustitutos sueltos
			.replace(/[ \t]{2,}/g, ' ')
			.replace(/ +([,.;:!?])/g, '$1')
			.replace(/^[ \t]+|[ \t]+$/gm, '')
			.replace(/\n{3,}/g, '\n\n')
			.trim();
	}

	function send(message, labelText) {
		var url = 'https://wa.me/' + encodeURIComponent(cfg.phone) + '?text=' + encodeURIComponent(cleanText(message));
		track('whatsapp_click', labelText || 'mensaje libre');
		store('serconWA_sent', '1');
		var w = window.open(url, '_blank');
		if (w) { w.opener = null; } else { location.href = url; }
	}


	function logActivity(type, spec) {
		if (!cfg.activity || !cfg.ajax) { return; }
		try {
			var fd = new FormData();
			fd.append('action', 'sercon_wa_log');
			fd.append('type', type);
			fd.append('spec', spec);
			if (navigator.sendBeacon) { navigator.sendBeacon(cfg.ajax, fd); } else { fetch(cfg.ajax, { method: 'POST', body: fd, keepalive: true }); }
		} catch (e) { /* noop */ }
	}

	/* ---------- Panel ---------- */
	function open(auto) {
		if (root.classList.contains('is-active')) { return; }
		root.classList.add('is-active', 'is-seen');
		panel.setAttribute('aria-hidden', 'false');
		launch.setAttribute('aria-expanded', 'true');
		store('serconWA_seen', '1');
		clearTimeout(readyTimer);
		if (!root.classList.contains('is-ready')) {
			readyTimer = setTimeout(function () { root.classList.add('is-ready'); }, 1400);
		}
		track('whatsapp_open', auto === true ? 'auto' : (auto || 'manual'));
	}

	function close() {
		root.classList.remove('is-active');
		panel.setAttribute('aria-hidden', 'true');
		launch.setAttribute('aria-expanded', 'false');
	}

	/* ---------- Vistas ---------- */
	function setView(name) {
		root.setAttribute('data-view', name);
		$$('.swa-view').forEach(function (v) { v.hidden = v.getAttribute('data-view') !== name; });
		$$('.swa-result').forEach(function (r) { r.innerHTML = ''; });
		$$('.swa-list').forEach(function (l) { l.hidden = false; });
		$$('.swa-chip input').forEach(function (c) { c.checked = false; });
		$$('.swa-sym-go').forEach(function (g) { g.disabled = true; });
		body.scrollTop = 0;
		if (name !== 'home') { root.classList.add('is-ready'); }
	}

	/* ---------- Formulario de cita ---------- */
	function pad(n) { return (n < 10 ? '0' : '') + n; }

	function openCita(opts) {
		opts = opts || {};
		open('cita');
		setView('cita');
		var today = new Date();
		var date  = $('[name="date"]', form);
		date.min  = today.getFullYear() + '-' + pad(today.getMonth() + 1) + '-' + pad(today.getDate());
		var mode = $('[name="mode"][value="' + (opts.mode || 'presencial') + '"]', form);
		if (mode) { mode.checked = true; }
		if (opts.spec) {
			var sel = $('[name="spec"]', form);
			var re  = opts.spec instanceof RegExp ? opts.spec : null;
			Array.prototype.some.call(sel.options, function (op) {
				if (re ? re.test(op.value) : op.value.toLowerCase() === String(opts.spec).toLowerCase()) { sel.value = op.value; return true; }
				return false;
			});
		}
		if (opts.note) { $('[name="note"]', form).value = opts.note; }
		hideError();
		setTimeout(function () { var n = $('[name="name"]', form); if (n && window.innerWidth > 600) { n.focus(); } }, 350);
	}

	function hideError() {
		var e = $('.swa-error', form);
		e.hidden = true;
		$$('.is-invalid', form).forEach(function (f) { f.classList.remove('is-invalid'); });
	}

	function showError(msg, field) {
		var e = $('.swa-error', form);
		e.textContent = msg;
		e.hidden = false;
		if (field) {
			var wrap = field.closest('.swa-field, .swa-consent');
			if (wrap) { wrap.classList.add('is-invalid'); }
			field.focus();
		}
	}

	function niceDate(v) {
		var p = v.split('-');
		var d = new Date(+p[0], +p[1] - 1, +p[2]);
		try { return d.toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long' }); } catch (e) { return v; }
	}

	if (form) {
		form.addEventListener('input', hideError);
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			hideError();
			var name    = $('[name="name"]', form);
			var spec    = $('[name="spec"]', form);
			var date    = $('[name="date"]', form);
			var consent = $('[name="consent"]', form);
			var shift   = $('[name="shift"]:checked', form);
			var mode    = $('[name="mode"]:checked', form);
			var note    = $('[name="note"]', form).value.trim();

			if (name.value.trim().length < 2) { return showError('Por favor, escribe tu nombre.', name); }
			if (!spec.value) { return showError('Selecciona una especialidad.', spec); }
			if (!date.value) { return showError('Elige tu fecha preferida.', date); }
			if (date.min && date.value < date.min) { return showError('La fecha no puede ser anterior a hoy.', date); }
			if (!consent.checked) { return showError('Para continuar debes aceptar la Política de Privacidad.', consent); }

			var virtual = mode && mode.value === 'virtual';
			var lines = [
				'Hola ' + clinic + ', quiero reservar ' + (virtual ? 'una *consulta virtual (videollamada)*.' : 'una *cita*.'),
				'',
				'*Nombre:* ' + name.value.trim(),
				'*Especialidad:* ' + spec.value,
				'*Fecha preferida:* ' + niceDate(date.value) + (shift ? ' (' + shift.value + ')' : ''),
				'*Modalidad:* ' + (virtual ? 'Virtual (videollamada)' : 'Presencial')
			];
			if (note) { lines.push('*Comentario:* ' + note); }
			lines.push('', 'Acepto la Política de Privacidad (Ley N.° 29733).');
			logActivity(virtual ? 'virtual' : 'cita', spec.value);
			send(lines.join('\n'), (virtual ? 'videoconsulta: ' : 'cita: ') + spec.value);
		});
	}

	/* ---------- Orientación por síntomas ---------- */
	var symView = $('[data-view="sintomas"]');
	if (symView) {
		var goBtn = $('.swa-sym-go', symView);
		symView.addEventListener('change', function () {
			goBtn.disabled = !$$('.swa-chip input:checked', symView).length;
			$('.swa-result', symView).innerHTML = '';
		});
		goBtn.addEventListener('click', function () {
			var checked = $$('.swa-chip input:checked', symView);
			var names   = checked.map(function (c) { return c.value; });
			var urgent  = checked.some(function (c) { return c.getAttribute('data-urgent') === '1'; });
			var specs   = [];
			checked.forEach(function (c) {
				var s = c.getAttribute('data-spec');
				if (c.getAttribute('data-urgent') !== '1' && specs.indexOf(s) === -1) { specs.push(s); }
			});
			var res = $('.swa-result', symView);
			res.innerHTML = '';

			if (urgent) {
				var card = el('div', 'swa-alert');
				card.appendChild(el('strong', '', '⚠️ Tus síntomas pueden ser una emergencia'));
				card.appendChild(el('p', '', 'Acude de inmediato al servicio de Emergencia más cercano o llama a una ambulancia. No esperes una cita.'));
				var acts = el('div', 'swa-actions');
				if (cfg.emergency) {
					var a1 = el('a', 'swa-btn swa-btn--urgent', '📞 Llamar a la clínica');
					a1.href = 'tel:' + cfg.emergency;
					acts.appendChild(a1);
				}
				var a2 = el('a', 'swa-btn swa-btn--urgent-o', '🚑 SAMU 106');
				a2.href = 'tel:106';
				acts.appendChild(a2);
				var b3 = el('button', 'swa-btn swa-btn--wa', '💬 Avisar por WhatsApp');
				b3.type = 'button';
				b3.addEventListener('click', function () {
					send('*URGENCIA* - Hola ' + clinic + ', necesito atención inmediata.\n*Síntomas:* ' + names.join(', ') + '.', 'síntomas: urgencia');
				});
				acts.appendChild(b3);
				card.appendChild(acts);
				res.appendChild(card);
				track('whatsapp_symptoms', 'urgente');
			} else {
				var box = el('div', 'swa-reco');
				box.appendChild(el('span', 'swa-reco-k', specs.length > 1 ? 'Te recomendamos estas especialidades:' : 'Te recomendamos:'));
				specs.forEach(function (s) {
					var row = el('div', 'swa-reco-row');
					row.appendChild(el('strong', '', s));
					var b = el('button', 'swa-btn swa-btn--primary', 'Reservar cita');
					b.type = 'button';
					b.addEventListener('click', function () { openCita({ spec: s, note: 'Síntomas: ' + names.join(', ') }); });
					row.appendChild(b);
					box.appendChild(row);
				});
				res.appendChild(box);
				track('whatsapp_symptoms', specs.join(', '));
			}
			setTimeout(function () { res.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }, 50);
		});
	}

	/* ---------- Preparación para exámenes ---------- */
	var exView = $('[data-view="examenes"]');
	if (exView) {
		var list = $('.swa-list', exView);
		$$('.swa-list-item', exView).forEach(function (item) {
			item.addEventListener('click', function () {
				var name = item.getAttribute('data-name');
				var res  = $('.swa-result', exView);
				res.innerHTML = '';
				list.hidden = true;

				var card = el('div', 'swa-prep');
				card.appendChild(el('span', 'swa-reco-k', 'Cómo prepararte para:'));
				card.appendChild(el('strong', 'swa-prep-t', name));
				card.appendChild(el('p', '', item.getAttribute('data-prep') || 'Consulta las indicaciones con la clínica.'));
				var acts = el('div', 'swa-actions');
				var b1 = el('button', 'swa-btn swa-btn--primary', '📅 Agendar este examen');
				b1.type = 'button';
				b1.addEventListener('click', function () {
					openCita({ spec: /ecograf/i.test(name) ? /ecograf/i : /laborator/i, note: 'Examen: ' + name });
				});
				var b2 = el('button', 'swa-btn swa-btn--ghost', '← Ver otros exámenes');
				b2.type = 'button';
				b2.addEventListener('click', function () { res.innerHTML = ''; list.hidden = false; body.scrollTop = 0; });
				acts.appendChild(b1);
				acts.appendChild(b2);
				card.appendChild(acts);
				res.appendChild(card);
				body.scrollTop = 0;
				track('whatsapp_exam_prep', name);
			});
		});
	}

	/* ---------- Eventos generales ---------- */
	launch.addEventListener('click', function () { root.classList.contains('is-active') ? close() : open(false); });
	if (label) { label.addEventListener('click', function () { open(false); }); }
	$('.swa-close').addEventListener('click', close);
	$('.swa-back').addEventListener('click', function () { setView('home'); });

	$$('.swa-opt').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var action = btn.getAttribute('data-action');
			if (action === 'cita') { return openCita({ mode: 'presencial' }); }
			if (action === 'virtual') { return openCita({ mode: 'virtual' }); }
			if (action === 'sintomas' || action === 'examenes') { return setView(action); }
			send(btn.getAttribute('data-msg'), btn.getAttribute('data-label'));
		});
	});

	foot.addEventListener('submit', function (e) {
		e.preventDefault();
		var text = input.value.trim();
		send(text ? text : fill(cfg.defaultMsg), text ? 'mensaje escrito' : 'mensaje por defecto');
		input.value = '';
	});

	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		if (exitEl && !exitEl.hidden) { hideExit(); return; }
		if (root.classList.contains('is-active')) { close(); launch.focus(); }
	});

	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('.swa-inline-btn');
		if (a) { track('whatsapp_click', a.textContent.trim()); store('serconWA_sent', '1'); }
	});

	/* ---------- Mensaje de salida ---------- */
	var started = Date.now();

	function showExit() {
		if (!exitEl || !cfg.exit) { return; }
		if (store('serconWA_exit') || store('serconWA_sent')) { return; }
		if (root.classList.contains('is-active')) { return; }
		if (Date.now() - started < 5000) { return; }
		store('serconWA_exit', '1');
		exitEl.hidden = false;
		requestAnimationFrame(function () { exitEl.classList.add('is-on'); });
		$('.swa-exit-yes', exitEl).focus();
		track('whatsapp_exit_shown', '');
	}

	function hideExit() {
		exitEl.classList.remove('is-on');
		setTimeout(function () { exitEl.hidden = true; }, 250);
	}

	if (exitEl && cfg.exit) {
		$('.swa-exit-yes', exitEl).addEventListener('click', function () {
			hideExit();
			track('whatsapp_exit_accept', '');
			openCita({ mode: 'presencial' });
		});
		$('.swa-exit-no', exitEl).addEventListener('click', hideExit);
		$('.swa-exit-x', exitEl).addEventListener('click', hideExit);
		exitEl.addEventListener('click', function (e) { if (e.target === exitEl) { hideExit(); } });

		// Escritorio: el mouse sale por la parte superior de la ventana.
		document.addEventListener('mouseout', function (e) {
			if (!e.relatedTarget && e.clientY <= 0) { showExit(); }
		});

		// Móvil: subida rápida después de haber bajado (gesto típico antes de salir).
		var maxY = 0, lastY = window.scrollY, lastT = Date.now();
		window.addEventListener('scroll', function () {
			var y = window.scrollY, t = Date.now();
			maxY = Math.max(maxY, y);
			if (window.innerWidth <= 768 && maxY > 600 && lastY - y > 140 && t - lastT <= 350) { showExit(); }
			if (t - lastT > 350 || y > lastY) { lastY = y; lastT = t; }
		}, { passive: true });
	}


	/* ---------- Saludo según la hora ---------- */
	(function () {
		var h = new Date().getHours();
		var txt = (h >= 5 && h < 12) ? '¡Buenos días! ☀️' : (h >= 12 && h < 19) ? '¡Buenas tardes! 🌤️' : '¡Buenas noches! 🌙';
		$$('.swa-saludo').forEach(function (n) { n.textContent = txt; });
	})();

	/* ---------- Opiniones de Google (rotación) ---------- */
	(function () {
		var quotes = $$('.swa-quote');
		if (quotes.length < 2) { return; }
		var i = 0;
		setInterval(function () {
			if (!root.classList.contains('is-active')) { return; }
			quotes[i].classList.remove('is-on');
			i = (i + 1) % quotes.length;
			quotes[i].classList.add('is-on');
		}, 5000);
	})();

	/* ---------- Sacudida por inactividad ---------- */
	(function () {
		if (!cfg.nudge) { return; }
		var count = 0, timer;
		var wait = Math.max(10, parseInt(cfg.nudgeDelay, 10) || 25) * 1000;
		function schedule() {
			clearTimeout(timer);
			if (count >= 3) { return; }
			timer = setTimeout(nudge, wait);
		}
		function nudge() {
			if (root.classList.contains('is-active') || (exitEl && !exitEl.hidden) || document.hidden) { return schedule(); }
			count++;
			root.classList.remove('is-nudge');
			void root.offsetWidth; // reinicia la animación
			root.classList.add('is-nudge');
			setTimeout(function () { root.classList.remove('is-nudge'); }, 1600);
			schedule();
		}
		['mousemove', 'scroll', 'keydown', 'touchstart', 'click'].forEach(function (ev) {
			window.addEventListener(ev, schedule, { passive: true });
		});
		schedule();
	})();

	/* ---------- Avisos de actividad real (anónimos) ---------- */
	function agoText(min) {
		if (min < 60) { return 'hace ' + min + ' min'; }
		var h = Math.round(min / 60);
		if (h < 24) { return 'hace ' + h + (h === 1 ? ' hora' : ' horas'); }
		var d = Math.round(h / 24);
		return d === 1 ? 'ayer' : 'hace ' + d + ' días';
	}

	(function () {
		if (!cfg.activity || !cfg.ajax || !window.fetch) { return; }
		if (store('serconWA_toastOff')) { return; }
		var shown = parseInt(store('serconWA_toasts') || '0', 10);
		if (shown >= 3) { return; }
		var queue = [], toast, hideT;

		function build(item) {
			var t = el('div', 'swa-toast');
			t.setAttribute('role', 'status');
			var ic = el('span', 'swa-toast-ic', item.icon);
			var tx = el('div', 'swa-toast-tx');
			var main = el('span', 'swa-toast-main');
			item.parts.forEach(function (p) { main.appendChild(p.b ? el('b', '', p.t) : document.createTextNode(p.t)); });
			tx.appendChild(main);
			if (item.sub) { tx.appendChild(el('small', '', item.sub)); }
			var x = el('button', 'swa-toast-x');
			x.type = 'button';
			x.setAttribute('aria-label', 'Cerrar aviso');
			x.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>';
			x.addEventListener('click', function (e) { e.stopPropagation(); hide(); store('serconWA_toastOff', '1'); queue = []; });
			t.appendChild(ic);
			t.appendChild(tx);
			t.appendChild(x);
			t.addEventListener('click', function () { hide(); openCita({ mode: 'presencial' }); });
			return t;
		}

		function hide() {
			if (!toast) { return; }
			var t = toast;
			toast = null;
			t.classList.remove('is-on');
			setTimeout(function () { t.remove(); }, 400);
		}

		function next() {
			if (!queue.length || shown >= 3) { return; }
			if (root.classList.contains('is-active') || (exitEl && !exitEl.hidden) || document.hidden) {
				setTimeout(next, 8000);
				return;
			}
			toast = build(queue.shift());
			root.appendChild(toast);
			requestAnimationFrame(function () { requestAnimationFrame(function () { if (toast) { toast.classList.add('is-on'); } }); });
			shown++;
			store('serconWA_toasts', String(shown));
			track('whatsapp_activity_shown', '');
			clearTimeout(hideT);
			hideT = setTimeout(function () { hide(); setTimeout(next, 18000); }, 6500);
		}

		launch.addEventListener('click', hide);

		setTimeout(function () {
			fetch(cfg.ajax + '?action=sercon_wa_activity', { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (!res || !res.success) { return; }
					var d = res.data || {};
					(d.events || []).slice(0, 3).forEach(function (e) {
						var virtual = e.type === 'virtual';
						var parts = [{ t: 'Alguien solicitó ' + (virtual ? 'una videoconsulta' : 'una cita') + (e.spec ? (virtual ? ' de ' : ' en ') : '') }];
						if (e.spec) { parts.push({ t: e.spec, b: true }); }
						queue.push({ icon: virtual ? '💻' : '🗓️', parts: parts, sub: agoText(e.ago) + ' · por WhatsApp' });
					});
					if (d.week) {
						queue.splice(1, 0, { icon: '🔥', parts: [{ t: d.week + ' personas', b: true }, { t: ' solicitaron su cita esta semana' }], sub: 'Reserva la tuya en 1 minuto' });
					}
					setTimeout(next, 4000);
				})
				.catch(function () { /* noop */ });
		}, 4000);
	})();

	/* ---------- Saludo automático (una vez por sesión) ---------- */
	if (store('serconWA_seen')) {
		root.classList.add('is-seen');
	} else if (cfg.autoOpen) {
		setTimeout(function () { if (!exitEl || exitEl.hidden) { open(true); } }, Math.max(0, parseInt(cfg.delay, 10) || 0) * 1000);
	}
})();
