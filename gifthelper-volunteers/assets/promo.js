/* Gift Helper promotion: share buttons (native share with the poster on phones), copy buttons, and "still needed" shift picking. */
(function () {
	'use strict';

	function flash(btn, text) {
		var label = btn.querySelector('span') || btn;
		var old = label.textContent;
		label.textContent = text;
		btn.classList.add('is-done');
		setTimeout(function () { label.textContent = old; btn.classList.remove('is-done'); }, 2000);
	}

	function copy(text, btn) {
		function fallback() {
			var ta = document.createElement('textarea');
			ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
			document.body.appendChild(ta); ta.select();
			try { document.execCommand('copy'); flash(btn, 'Copied!'); } catch (e) { window.prompt('Copy this:', text); }
			document.body.removeChild(ta);
		}
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(function () { flash(btn, 'Copied!'); }, fallback);
		} else { fallback(); }
	}

	// Copy buttons: data-gh-copy="text" or data-gh-copy-from="#element-id".
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-gh-copy], [data-gh-copy-from]');
		if (!btn) { return; }
		var src = btn.getAttribute('data-gh-copy-from');
		var el = src ? document.querySelector(src) : null;
		copy(el ? (el.value || el.textContent) : btn.getAttribute('data-gh-copy'), btn);
	});

	// Native share (phones): share the poster image with the text where supported, else text + link.
	Array.prototype.forEach.call(document.querySelectorAll('[data-gh-share]'), function (box) {
		var btn = box.querySelector('[data-gh-native]');
		if (!btn || !navigator.share) { return; }
		btn.hidden = false;
		var url = box.getAttribute('data-url'), text = box.getAttribute('data-text'), img = box.getAttribute('data-image');
		var file = null;
		if (img && window.fetch && window.File) {
			fetch(img).then(function (r) { return r.blob(); }).then(function (b) {
				var f = new File([b], 'gifthelper-volunteers.jpg', { type: 'image/jpeg' });
				if (navigator.canShare && navigator.canShare({ files: [f] })) { file = f; }
			}).catch(function () {});
		}
		btn.addEventListener('click', function () {
			var data = { title: 'Volunteers needed – Christmas gift wrapping', text: text + ' ' + url };
			if (file) { data.files = [file]; } else { data.url = url; data.text = text; }
			navigator.share(data).catch(function () {});
		});
	});

	// "Shifts that still need you": tick that date and shift in the form.
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-gh-pick-date]');
		if (!b) { return; }
		var form = document.querySelector('.gh-form');
		if (!form) { return; }
		['date', 'shift'].forEach(function (k) {
			var v = b.getAttribute('data-gh-pick-' + k);
			var box = form.querySelector('input[name="' + k + 's[]"][value="' + v + '"]');
			if (box && !box.checked) { box.checked = true; box.dispatchEvent(new Event('change', { bubbles: true })); }
		});
		b.classList.add('is-picked');
		var step = form.querySelector('[data-gh-group="dates"]');
		if (step && step.scrollIntoView) { step.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
	});
}());
