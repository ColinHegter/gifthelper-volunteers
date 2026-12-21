/* Gift Helper sign-up form: guardian box, overlapping shifts, "still needed" shortcuts, friendly checks before sending. */
(function () {
	'use strict';
	var form = document.querySelector('.gh-form[data-minors]');
	if (!form) { return; }
	function each(list, fn) { Array.prototype.forEach.call(list, fn); }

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

	// Shifts that overlap one already ticked (same day, times overlap) can't be ticked.
	var slots = form.querySelectorAll('input[name="shifts[]"]');
	function clash(a, b) {
		return a !== b && a.dataset.day === b.dataset.day && a.dataset.start < b.dataset.end && b.dataset.start < a.dataset.end;
	}
	function syncClashes() {
		each(slots, function (s) {
			if (s.hasAttribute('data-past')) { return; }
			var blocked = !s.checked && Array.prototype.some.call(slots, function (o) { return o.checked && clash(s, o); });
			s.disabled = blocked || s.closest('.is-past') !== null;
			s.closest('.gh-chip').classList.toggle('is-clash', blocked);
		});
	}
	each(slots, function (s) { s.addEventListener('change', syncClashes); });
	syncClashes();

	// "Shifts that still need you": tick that shift and scroll to it.
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-gh-pick]');
		if (!b) { return; }
		var box = form.querySelector('input[name="shifts[]"][value="' + b.getAttribute('data-gh-pick') + '"]');
		if (!box) { return; }
		if (!box.disabled) { box.checked = true; syncClashes(); clearError('shifts'); }
		box.closest('.gh-chip').scrollIntoView({ behavior: 'smooth', block: 'center' });
		b.classList.add('is-picked');
	});

	function setError(el, key, msg) {
		var id = 'gh-err-' + key;
		var p = document.getElementById(id);
		if (!p) {
			p = document.createElement('p');
			p.className = 'gh-error';
			p.id = id;
			var anchor = el.closest('.gh-check') || el.closest('.gh-radios') || el.closest('.gh-role') || el;
			anchor.parentNode.insertBefore(p, anchor.nextSibling);
		}
		p.textContent = msg;
		if (el.matches('input:not([type="checkbox"]):not([type="radio"]), select, textarea')) {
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

	form.addEventListener('input', function (e) {
		if (e.target.name && e.target.getAttribute('aria-invalid')) { clearError(e.target.name.replace(/^answers\[(.*)\]$/, 'q_$1'), e.target); }
	});
	form.addEventListener('change', function (e) {
		var n = e.target.name || '';
		if (n === 'shifts[]') { clearError('shifts'); }
		else if (n.indexOf('answers[') === 0) { clearError(n.replace(/^answers\[(.*)\]$/, 'q_$1'), e.target); }
		else if (n) { clearError(n, e.target); }
	});

	form.addEventListener('submit', function (e) {
		var first = null;
		function fail(el, key, msg) { var p = setError(el, key, msg); if (!first) { first = el.closest('.gh-field, .gh-role, .gh-check, .gh-step') || p; } }

		[['first_name', 'Please enter your first name.'], ['last_name', 'Please enter your last name.'], ['age_group', 'Please choose your age group.']].forEach(function (f) {
			var el = form.elements[f[0]];
			if (el && !el.value.trim()) { fail(el, f[0], f[1]); }
		});
		if (age && age.value === 'under18' && form.getAttribute('data-minors') === 'adults') { fail(age, 'age_group', 'Sorry, this event needs volunteers aged 18 or over.'); }
		var gender = form.elements.gender;
		if (gender && gender.required && !gender.value) { fail(gender, 'gender', 'Please choose an option.'); }
		var email = form.elements.email;
		if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim())) { fail(email, 'email', 'Please enter a valid email address.'); }
		var phone = form.elements.phone;
		var digits = phone ? phone.value.replace(/\D/g, '') : '';
		if (phone && (digits.length < 9 || digits.length > 15 || !/^[0-9+()\s.\-]+$/.test(phone.value.trim()))) {
			fail(phone, 'phone', 'Please enter a valid phone number, for example 082 123 4567.');
		}
		if (slots.length && !form.querySelector('input[name="shifts[]"]:checked')) { fail(slots[0], 'shifts', 'Please choose at least one ' + (slots.length > 1 ? 'shift.' : 'time.')); }
		each(form.querySelectorAll('[name^="answers["][required]'), function (el) {
			if (!el.value.trim()) { fail(el, el.name.replace(/^answers\[(.*)\]$/, 'q_$1'), 'Please answer this question.'); }
		});
		var notes = form.elements.notes;
		if (notes && notes.required && !notes.value.trim()) { fail(notes, 'notes', 'Please fill this in.'); }
		var pref = form.querySelector('input[name="pref"]');
		if (pref && !form.querySelector('input[name="pref"]:checked')) { fail(pref, 'pref', 'Please choose one option.'); }
		var v = form.elements.volunteer_ack;
		if (v && !v.checked) { fail(v, 'volunteer_ack', 'Please confirm that you are volunteering your time freely.'); }
		var pr = form.elements.privacy_ack;
		if (pr && !pr.checked) { fail(pr, 'privacy_ack', 'Please agree to how we will use your details.'); }
		var g = form.elements.guardian_ack;
		if (g && age && age.value === 'under18' && !g.checked) { fail(g, 'guardian_ack', 'Volunteers under 18 need a parent or guardian to agree.'); }

		if (first) {
			e.preventDefault();
			first.scrollIntoView({ behavior: 'smooth', block: 'center' });
			var focusable = first.querySelector ? first.querySelector('input:not([disabled]), select, textarea') : null;
			if (focusable) { setTimeout(function () { focusable.focus({ preventScroll: true }); }, 350); }
			return;
		}
		// Disabled boxes aren't sent; re-enable ticked ones just in case.
		each(slots, function (s) { if (s.checked) { s.disabled = false; } });
		var btn = form.querySelector('button[type="submit"]');
		if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }
	});

	var alertBox = document.getElementById('gh-alert');
	if (alertBox) { alertBox.focus(); }
})();
