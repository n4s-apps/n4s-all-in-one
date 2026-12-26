/* n4s Cookie-Banner: Anzeige, Speichern der Wahl, Laden der blockierten Inhalte. Einstellungen: window.n4sConsentCfg (consent.php). */
(function () {
	'use strict';
	var C = window.n4sConsentCfg, D = document, KEY = 'n4s_consent', box = null, back = null;
	if (!C || window.n4sConsentOpen) { return; }

	// Bekannte eigene Cookies der Dienste, die beim Widerruf gelöscht werden.
	var COOKIES = {
		statistics: /^(_ga|_gid|_gat|_gcl_|_pk_|_hj|_clck|_clsk)/,
		marketing: /^(_fbp|_fbc|_gcl_|_ttp|_tt_|_pin_|_li_|li_)/
	};

	/* Gespeicherte Wahl: Liste der Kategorien oder null (noch keine Wahl oder ältere Bannerversion). */
	function read() {
		var m = D.cookie.match(/(?:^|; )n4s_consent=([^;]*)/), p;
		if (!m || C.preview) { return null; }
		p = decodeURIComponent(m[1]).split(':');
		if (+p[0] < C.v) { return null; } // neuere Version: Seite kommt noch aus einem Cache
		return p[1] ? p[1].split(',') : [];
	}
	function write(a) {
		D.cookie = KEY + '=' + encodeURIComponent(C.v + ':' + a.join(',')) + ';path=/;max-age=15552000;SameSite=Lax' + (location.protocol === 'https:' ? ';Secure' : '');
	}
	function el(tag, cls, text) {
		var e = D.createElement(tag);
		if (cls) { e.className = cls; }
		if (text) { e.textContent = text; }
		return e;
	}
	function button(cls, text, fn) {
		var b = el('button', cls, text);
		b.type = 'button';
		b.addEventListener('click', fn);
		return b;
	}
	/* Logo: gewähltes Bild oder Logo der Website (so wie im Kopf der Seite, auch wenn das Theme es fest eingebaut hat). */
	function logoNode() {
		var src = C.logo, e = null, r, k, home = C.site.replace(/\/$/, '');
		if (C.site) {
			each(D.querySelectorAll('.custom-logo,.wp-block-site-logo img,header [class*="logo"] img,header [class*="logo"] svg,header img[class*="logo"],header svg[class*="logo"],header a[rel~="home"] img,header a[rel~="home"] svg,header a img,header a svg'), function (n) {
				var a = n.closest('a');
				r = n.getBoundingClientRect();
				if (e || !r.width || !r.height || (a && a.href.split('#')[0].replace(/\/$/, '') !== home && !/logo/i.test(a.className + n.getAttribute('class')))) { return; }
				e = n;
			});
			if (e && e.tagName.toLowerCase() === 'svg') {
				r = e.getBoundingClientRect();
				k = Math.min(1, 130 / r.width, 48 / r.height);
				e = e.cloneNode(true);
				e.removeAttribute('id');
				e.setAttribute('class', 'n4sc-logo');
				e.setAttribute('aria-hidden', 'true');
				e.style.cssText = 'width:' + Math.round(r.width * k) + 'px;height:' + Math.round(r.height * k) + 'px';
				return e;
			}
			if (e) { src = e.currentSrc || e.src || src; }
		}
		if (!src) { return null; }
		e = el('img', 'n4sc-logo');
		e.src = src;
		e.alt = '';
		return e;
	}
	/* Farben der angezeigten Seite (Theme, Farbschema): Hintergrund und Schrift von body, Überschrift aus dem Inhalt. */
	function rgb(v) {
		var m = /^rgba?\(([\d.]+)[, ]+([\d.]+)[, ]+([\d.]+)(?:[,/ ]+([\d.]+%?))?\)$/.exec(v || ''), x = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(v || '');
		var f = /^color\(srgb ([\d.]+) ([\d.]+) ([\d.]+)\)$/.exec(v || '');
		if (f) { return [f[1] * 255, f[2] * 255, f[3] * 255]; }
		if (x) { return [parseInt(x[1], 16), parseInt(x[2], 16), parseInt(x[3], 16)]; }
		return m && (m[4] === undefined || parseFloat(m[4]) >= (m[4].indexOf('%') > 0 ? 50 : 0.5)) ? [+m[1], +m[2], +m[3]] : null;
	}
	function lum(c) {
		var l = c.map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
		return 0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2];
	}
	function contrast(a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
	function mix(a, b, t) { return a.map(function (v, i) { return Math.round(v + (b[i] - v) * t); }); }
	function style(e) { return e ? window.getComputedStyle(e) : {}; }
	function colors() {
		var body = style(D.body), bg = rgb(body.backgroundColor) || rgb(style(D.documentElement).backgroundColor) || [255, 255, 255];
		var tx = rgb(body.color), hd = rgb(style(D.querySelector('main h1,main h2,article h1,article h2,h1,h2')).color), ac = rgb(C.color[0]), on = rgb(C.color[1]), ln, i, v;
		if (!tx || contrast(tx, bg) < 4.5) { tx = contrast([29, 35, 39], bg) >= 4.5 ? [29, 35, 39] : (lum(bg) > 0.18 ? [0, 0, 0] : [255, 255, 255]); }
		if (!hd || contrast(hd, bg) < 4.5) { hd = tx; }
		if (contrast(ac, bg) < 1.3) { ac = tx; on = bg; } // Hauptfarbe wie der Hintergrund: Buttons wären nicht zu sehen
		for (ln = ac, i = 1; i <= 10 && contrast(ln, bg) < 4.5; i++) { ln = mix(ac, tx, i / 10); }
		v = { ac: ac, on: on, ln: ln, bg: bg, tx: tx, hd: hd, sf: mix(bg, tx, 0.06), bd: mix(bg, tx, 0.22), off: mix(bg, tx, 0.55) };
		Object.keys(v).forEach(function (k) { D.documentElement.style.setProperty('--n4sc-' + k, 'rgb(' + v[k].join(',') + ')'); });
	}
	function each(list, fn) { Array.prototype.forEach.call(list, fn); }

	function consentMode(a) {
		if (!C.cm || !window.gtag) { return; }
		var g = function (k) { return a.indexOf(k) > -1 ? 'granted' : 'denied'; };
		window.gtag('consent', 'update', {
			analytics_storage: g('statistics'), ad_storage: g('marketing'), ad_user_data: g('marketing'),
			ad_personalization: g('marketing'), functionality_storage: g('functional'), personalization_storage: g('functional')
		});
	}
	function log(a) {
		if (!C.log || C.preview) { return; }
		var f = new FormData();
		f.append('action', 'n4s_consent_log');
		f.append('v', C.v);
		f.append('c', a.join(','));
		if (navigator.sendBeacon) { navigator.sendBeacon(C.log, f); } else if (window.fetch) { window.fetch(C.log, { method: 'POST', body: f, keepalive: true }); }
	}
	function dropCookies(cats) {
		var parts = location.hostname.split('.'), domains = [''], i;
		for (i = 0; i < parts.length - 1; i++) { domains.push(';domain=.' + parts.slice(i).join('.')); }
		each(D.cookie.split('; '), function (c) {
			var name = c.split('=')[0];
			if (cats.some(function (k) { return COOKIES[k] && COOKIES[k].test(name); })) {
				domains.forEach(function (d) { D.cookie = name + '=;path=/;max-age=0' + d; });
			}
		});
	}

	/* Platzhalter für ein blockiertes Element. */
	function placeholder(f) {
		if (f.n4sPh || !f.parentNode) { return; }
		var d = el('div', 'n4s-ph'), h = parseInt(f.getAttribute('height'), 10), w = f.getAttribute('width');
		if (f.tagName === 'IMG' && (h < 5 || +w < 5)) { return; } // Zählpixel
		if (h) { d.style.minHeight = Math.min(h, 600) + 'px'; }
		if (/^\d+$/.test(w || '')) { d.style.maxWidth = w + 'px'; }
		if (window.getComputedStyle(f).position === 'absolute') { // eingebettet in einen Rahmen mit festem Seitenverhältnis
			d.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:100%;min-height:0';
		}
		d.appendChild(el('span', '', C.t.ph.replace('%s', f.getAttribute('data-n4s-name'))));
		d.appendChild(button('n4sc-btn', C.t.load, function () {
			var a = (read() || []).slice(), c = f.getAttribute('data-n4s-cat');
			if (a.indexOf(c) < 0) { a.push(c); }
			save(a);
		}));
		f.parentNode.insertBefore(d, f);
		f.n4sPh = d;
	}
	/* Erlaubte Inhalte laden, übrige mit Platzhalter zeigen. */
	function activate(a) {
		each(D.querySelectorAll('script[data-n4s-cat]'), function (s) {
			if (a.indexOf(s.getAttribute('data-n4s-cat')) < 0) { return; }
			var n = D.createElement('script'), u = s.getAttribute('data-n4s-src'), t = s.getAttribute('data-n4s-type');
			each(s.attributes, function (x) { if (!/^(type$|data-n4s-)/.test(x.name)) { n.setAttribute(x.name, x.value); } });
			if (t) { n.type = t; }
			if (u) { n.async = s.hasAttribute('async'); n.src = u; } else { n.text = s.text; }
			s.parentNode.replaceChild(n, s);
		});
		each(D.querySelectorAll('iframe[data-n4s-cat],img[data-n4s-cat]'), function (f) {
			if (a.indexOf(f.getAttribute('data-n4s-cat')) < 0) { placeholder(f); return; }
			if (f.n4sPh) { f.n4sPh.parentNode.removeChild(f.n4sPh); f.n4sPh = null; }
			f.removeAttribute('hidden');
			f.src = f.getAttribute('data-n4s-src');
			f.removeAttribute('data-n4s-cat');
		});
	}

	function save(a) {
		var old = read() || [], gone = old.filter(function (k) { return a.indexOf(k) < 0; });
		if (!C.preview) { write(a); }
		consentMode(a);
		log(a);
		close();
		if (gone.length) { // Widerruf: schon geladene Skripte lassen sich nur durch Neuladen beenden.
			dropCookies(gone);
			location.reload();
			return;
		}
		activate(a);
		fab();
		try { D.dispatchEvent(new CustomEvent('n4s-consent', { detail: a })); } catch (e) { /* alte Browser */ }
	}
	function close() {
		if (!box) { return; }
		box.parentNode.removeChild(box);
		box = null;
		if (back && back.focus && D.contains(back)) { back.focus({ preventScroll: true }); }
		back = null;
	}

	/* Text mit [[Beschriftung]] als Link zu den erweiterten Einstellungen. */
	function paragraph(text, fn) {
		var p = el('p');
		text.split(/(\[\[.+?\]\])/).forEach(function (s) {
			var m = /^\[\[(.+)\]\]$/.exec(s);
			if (m) { p.appendChild(button('n4sc-link', m[1], fn)); } else if (s) { p.appendChild(D.createTextNode(s)); }
		});
		return p;
	}

	function open(more) {
		var had = read(), cur = had || [], state = {}, card = el('div', 'n4sc-card'), head = el('div', 'n4sc-head'), body = el('div', 'n4sc-body');
		var first = el('div'), second = el('div'), btns = el('div', 'n4sc-btns'), foot = el('div', 'n4sc-foot'), saveBtn, moreBtn, switches = [];
		if (box) { box.parentNode.removeChild(box); } else { back = D.activeElement; }
		colors(); // das Theme kann inzwischen zwischen hell und dunkel gewechselt haben
		box = el('div', C.pos === 'bottom' ? 'n4sc-bottom' : '');
		box.id = 'n4s-consent';
		card.setAttribute('role', 'dialog');
		card.setAttribute('aria-labelledby', 'n4s-consent-title');
		card.tabIndex = -1;
		C.cats.forEach(function (c) { state[c.k] = cur.indexOf(c.k) > -1; });

		function toggle(key, label) {
			var l = el('label', 'n4sc-tile'), i = el('input', 'n4sc-sw');
			i.type = 'checkbox';
			i.checked = key ? state[key] : true;
			i.disabled = !key;
			if (key) {
				switches.push([key, i]);
				i.addEventListener('change', function () {
					state[key] = i.checked;
					switches.forEach(function (x) { x[1].checked = state[x[0]]; });
					saveBtn.hidden = false;
				});
			}
			l.appendChild(i);
			l.appendChild(el('span', '', label));
			return l;
		}
		function show(on) {
			first.hidden = on;
			second.hidden = !on;
			box.classList.toggle('n4sc-modal', on);
			if (on) { saveBtn.hidden = false; card.setAttribute('aria-modal', 'true'); } else { card.removeAttribute('aria-modal'); }
			moreBtn.textContent = on ? C.t.back : C.t.more;
			body.scrollTop = 0;
			card.focus({ preventScroll: true });
		}
		function category(key, label, text, services) {
			var d = el('div', 'n4sc-cat'), ul;
			d.appendChild(toggle(key, label));
			d.appendChild(el('p', '', text));
			if (services.length) {
				ul = el('ul');
				services.forEach(function (s) { ul.appendChild(el('li', '', s)); });
				d.appendChild(ul);
			}
			second.appendChild(d);
		}

		var title = el('h2', 'n4sc-title', C.title);
		title.id = 'n4s-consent-title';
		head.appendChild(title);
		var logo = logoNode();
		if (logo) { head.appendChild(logo); }
		if (had) {
			var x = button('n4sc-x', '×', close);
			x.setAttribute('aria-label', C.t.close);
			head.appendChild(x);
		}
		body.appendChild(head);

		C.text.forEach(function (t) { first.appendChild(paragraph(t, function () { show(true); })); });
		var tiles = el('div', 'n4sc-tiles');
		tiles.appendChild(toggle('', C.nec.l));
		C.cats.forEach(function (c) { tiles.appendChild(toggle(c.k, c.l)); });
		first.appendChild(tiles);
		body.appendChild(first);

		category('', C.nec.l, C.nec.d, C.nec.s);
		C.cats.forEach(function (c) { category(c.k, c.l, c.d, c.s); });
		body.appendChild(second);
		card.appendChild(body);

		btns.appendChild(button('n4sc-btn', C.t.all, function () { save(C.cats.map(function (c) { return c.k; })); }));
		btns.appendChild(button('n4sc-btn', C.t.none, function () { save([]); }));
		saveBtn = button('n4sc-btn n4sc-save', C.t.save, function () { save(C.cats.map(function (c) { return c.k; }).filter(function (k) { return state[k]; })); });
		saveBtn.hidden = true;
		btns.appendChild(saveBtn);
		card.appendChild(btns);

		moreBtn = button('n4sc-link', C.t.more, function () { show(second.hidden); });
		foot.appendChild(moreBtn);
		C.links.forEach(function (l) {
			var a = el('a', '', l[0]);
			a.href = l[1];
			foot.appendChild(a);
		});
		card.appendChild(foot);

		box.appendChild(card);
		D.body.appendChild(box);
		box.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				if (had) { close(); } else if (!second.hidden) { show(false); }
			} else if (e.key === 'Tab' && !second.hidden) { // erweiterte Einstellungen: Fokus bleibt im Fenster
				var f = Array.prototype.filter.call(card.querySelectorAll('button,a,input'), function (n) { return !n.disabled && n.offsetParent; }), i = f.indexOf(D.activeElement);
				if (e.shiftKey ? i < 1 : i === f.length - 1) { e.preventDefault(); f[e.shiftKey ? f.length - 1 : 0].focus(); }
			}
		});
		show(!!more);
	}

	/* Dauerhafter Knopf unten links. */
	function fab() {
		if (!C.fab || D.getElementById('n4s-consent-fab')) { return; }
		var b = button('', '', function () { open(true); });
		b.id = 'n4s-consent-fab';
		b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-9-9 4 4 0 0 0 4 5 4 4 0 0 0 5 4z"/><path d="M8.5 9.5h.01M8 15h.01M13 16.5h.01M12 11.5h.01"/></svg>';
		b.appendChild(el('span', '', C.t.fab));
		b.title = C.t.fab;
		if (C.fab === 2) { b.className = 'n4sc-ic'; }
		D.body.appendChild(b);
	}
	/* Datenschutzerklärung und Impressum bleiben ohne Banner lesbar. */
	function legalPage() {
		var here = location.href.split('#')[0].replace(/\/$/, '');
		return !C.preview && C.links.some(function (l) { return l[1].split('#')[0].replace(/\/$/, '') === here; });
	}

	window.n4sConsentOpen = function () { open(true); };
	D.addEventListener('click', function (e) {
		var t = e.target.closest && e.target.closest('.n4s-consent-open,a[href="#n4s-consent"]');
		if (t) { e.preventDefault(); open(true); }
	});
	function start() {
		var a = read();
		colors();
		activate(a || []);
		if (a) { if (C.show) { fab(); } } else if (C.show) { if (legalPage()) { fab(); } else { open(false); } }
	}
	if (D.readyState === 'loading') { D.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
