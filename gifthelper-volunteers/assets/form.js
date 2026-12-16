/* Gift Helper volunteer form: guardian box, select-all dates, friendly checks before sending. */
(function () {
	'use strict';
	var form = document.querySelector('.gh-form');
	if (!form) { return; }

	var age = form.querySelector('#gh-age');
	var guardian = form.querySelector('[data-gh-guardian]');
	function syncGuardian() {
		if (!guardian) { return; }
		var minor = age && age.value === 'under18';
		guardian.hidden = !minor;
		var box = guardian.querySelector('input');
		if (box) { box.required = minor; if (!minor) { box.checked = false; } }
	}
	if (age) { age.addEventListener('change', syncGuardian); syncGuardian(); }

	var toggle = form.querySelector('[data-gh-toggle="dates"]');
	var dateBoxes = form.querySelectorAll('[data-gh-group="dates"] input:not([disabled])');
	function syncToggle() {
		if (!toggle) { return; }
		var all = Array.prototype.every.call(dateBoxes, function (b) { return b.checked; });
		toggle.textContent = all ? 'Clear dates' : 'Select all dates';
	}
	if (toggle) {
		toggle.addEventListener('click', function () {
			var all = Array.prototype.every.call(dateBoxes, function (b) { return b.checked; });
			Array.prototype.forEach.call(dateBoxes, function (b) { b.checked = !all; });
			syncToggle();
			clearGroupError('dates');
		});
		Array.prototype.forEach.call(dateBoxes, function (b) { b.addEventListener('change', syncToggle); });
		syncToggle();
	}

	function setError(el, key, msg) {
		var id = 'gh-err-' + key;
		var p = document.getElementById(id);
		if (!p) {
			p = document.createElement('p');
			p.className = 'gh-error';
			p.id = id;
			var anchor = el.closest('.gh-check') || el.closest('.gh-chips') || el;
			anchor.parentNode.insertBefore(p, anchor.nextSibling);
		}
		p.textContent = msg;
		if (el.matches('input:not([type="checkbox"]), select, textarea')) {
			el.setAttribute('aria-invalid', 'true');
			el.setAttribute('aria-describedby', id);
		}
		return p;
	}
	function clearError(key, el) {
		var p = document.getElementById('gh-err-' + key);
		if (p) { p.remove(); }
		if (el) { el.removeAttribute('aria-invalid'); }
	}
	function clearGroupError(key) { clearError(key); }

	form.addEventListener('input', function (e) {
		if (e.target.name && e.target.getAttribute('aria-invalid')) { clearError(e.target.name, e.target); }
	});
	form.addEventListener('change', function (e) {
		var n = e.target.name || '';
		if (n === 'dates[]') { clearGroupError('dates'); }
		else if (n === 'shifts[]') { clearGroupError('shifts'); }
		else if (n) { clearError(n, e.target); }
	});

	form.addEventListener('submit', function (e) {
		var first = null;
		function fail(el, key, msg) { var p = setError(el, key, msg); if (!first) { first = el.closest('.gh-field, .gh-group, .gh-check') || p; } }

		[['first_name', 'Please enter your first name.'], ['last_name', 'Please enter your last name.'],
		 ['age_group', 'Please choose your age group.'], ['gender', 'Please choose an option.']].forEach(function (f) {
			var el = form.elements[f[0]];
			if (el && !el.value.trim()) { fail(el, f[0], f[1]); }
		});
		var email = form.elements.email;
		if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim())) { fail(email, 'email', 'Please enter a valid email address.'); }
		var phone = form.elements.phone;
		var digits = phone ? phone.value.replace(/\D/g, '') : '';
		if (phone && (digits.length < 9 || digits.length > 15 || !/^[0-9+()\s.\-]+$/.test(phone.value.trim()))) {
			fail(phone, 'phone', 'Please enter a valid phone number, for example 082 123 4567.');
		}
		if (!form.querySelector('input[name="dates[]"]:checked')) { fail(form.querySelector('input[name="dates[]"]'), 'dates', 'Please choose at least one date.'); }
		if (!form.querySelector('input[name="shifts[]"]:checked')) { fail(form.querySelector('input[name="shifts[]"]'), 'shifts', 'Please choose at least one shift.'); }
		var v = form.elements.volunteer_ack;
		if (v && !v.checked) { fail(v, 'volunteer_ack', 'Please confirm that you are volunteering your time freely.'); }
		var pr = form.elements.privacy_ack;
		if (pr && !pr.checked) { fail(pr, 'privacy_ack', 'Please agree to how we will use your details.'); }
		var g = form.elements.guardian_ack;
		if (g && age && age.value === 'under18' && !g.checked) { fail(g, 'guardian_ack', 'Volunteers under 18 need a parent or guardian to agree.'); }

		if (first) {
			e.preventDefault();
			first.scrollIntoView({ behavior: 'smooth', block: 'center' });
			var focusable = first.querySelector ? first.querySelector('input, select, textarea') : null;
			if (focusable) { setTimeout(function () { focusable.focus({ preventScroll: true }); }, 350); }
			return;
		}
		var btn = form.querySelector('button[type="submit"]');
		if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }
	});

	var alertBox = document.getElementById('gh-alert');
	if (alertBox) { alertBox.focus(); }
})();
