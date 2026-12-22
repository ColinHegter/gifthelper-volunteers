/* Gift Helper: roles and time-slot builder (event request and event details), club picker. */
(function () {
	'use strict';

	function each(list, fn) { Array.prototype.forEach.call(list, fn); }

	function reindex(builder) {
		var name = builder.getAttribute('data-name') || 'roles';
		var roles = builder.querySelectorAll('[data-gh-brole]');
		each(roles, function (role, i) {
			var num = role.querySelector('[data-gh-num]');
			if (num) { num.textContent = i + 1; }
			each(role.querySelectorAll('[data-k]'), function (el) {
				var row = el.closest('[data-gh-time]');
				var k = el.getAttribute('data-k');
				if (row) {
					var j = Array.prototype.indexOf.call(row.parentNode.children, row);
					el.name = name + '[' + i + '][times][' + j + '][' + k + ']';
				} else {
					el.name = name + '[' + i + '][' + k + ']';
				}
			});
			var rm = role.querySelector('[data-gh-remove-role]');
			if (rm) { rm.hidden = roles.length < 2 && !builder.hasAttribute('data-optional'); }
		});
		total(builder);
	}

	function clear(el) {
		each(el.querySelectorAll('input'), function (i) {
			if (i.type === 'number') { i.value = i.getAttribute('data-k') === 'needed' ? 4 : ''; } else { i.value = ''; }
		});
	}

	// "That makes 27 shifts" helper.
	function total(builder) {
		var out = builder.parentNode.querySelector('[data-gh-total]');
		if (!out) { return; }
		var n = 0, places = 0;
		each(builder.querySelectorAll('[data-gh-brole]'), function (role) {
			var from = role.querySelector('[data-k="from"]').value, to = role.querySelector('[data-k="to"]').value || from;
			if (!from) { return; }
			var days = Math.round((new Date(to) - new Date(from)) / 864e5) + 1;
			if (!(days > 0)) { return; }
			each(role.querySelectorAll('[data-gh-time]'), function (row) {
				if (row.querySelector('[data-k="start"]').value && row.querySelector('[data-k="end"]').value) {
					n += days;
					places += days * (parseInt(row.querySelector('[data-k="needed"]').value, 10) || 0);
				}
			});
		});
		out.textContent = n ? 'That makes ' + n + ' shift' + (n === 1 ? '' : 's') + ' and ' + places + ' volunteer place' + (places === 1 ? '' : 's') + '.' : '';
	}

	each(document.querySelectorAll('[data-gh-builder]'), function (builder) {
		var form = builder.closest('form') || document;
		var addRole = builder.parentNode.querySelector('[data-gh-add-role]');
		var template = builder.querySelector('[data-gh-brole]');

		builder.addEventListener('click', function (e) {
			var t = e.target.closest('button');
			if (!t) { return; }
			var role = t.closest('[data-gh-brole]');
			if (t.hasAttribute('data-gh-add-time')) {
				var body = role.querySelector('[data-gh-times]');
				var last = body.querySelector('[data-gh-time]:last-child');
				var row = last.cloneNode(true);
				clear(row);
				body.appendChild(row);
				reindex(builder);
				row.querySelector('input').focus();
			} else if (t.hasAttribute('data-gh-remove-time')) {
				var rows = role.querySelectorAll('[data-gh-time]');
				if (rows.length > 1) { t.closest('[data-gh-time]').remove(); } else { clear(rows[0]); }
				reindex(builder);
			} else if (t.hasAttribute('data-gh-remove-role')) {
				if (builder.querySelectorAll('[data-gh-brole]').length > 1 || builder.hasAttribute('data-optional')) {
					role.remove();
				}
				reindex(builder);
			}
		});
		builder.addEventListener('input', function () { total(builder); });

		if (addRole) {
			addRole.addEventListener('click', function () {
				var src = builder.querySelector('[data-gh-brole]') || template;
				var role = src.cloneNode(true);
				role.hidden = false;
				clear(role);
				var rows = role.querySelectorAll('[data-gh-time]');
				each(rows, function (r, i) { if (i > 0) { r.remove(); } });
				builder.appendChild(role);
				reindex(builder);
				role.querySelector('input').focus();
			});
		}
		if (builder.hasAttribute('data-optional')) { template.remove(); }
		reindex(builder);
		form.addEventListener('submit', function () { reindex(builder); });
	});

	// Event request: show the new-club fields only for "My club isn't listed".
	var club = document.querySelector('[data-gh-club]');
	if (club) {
		var sync = function () {
			var isNew = club.value === '0';
			each(document.querySelectorAll('[data-gh-newclub]'), function (el) { el.hidden = !isNew; });
			each(document.querySelectorAll('[data-gh-oldclub]'), function (el) { el.hidden = isNew; });
		};
		club.addEventListener('change', sync);
		sync();
	}

	// T-shirt sizes row: shown only when the T-shirt question is asked.
	each(document.querySelectorAll('[data-gh-sizes]'), function (row) {
		var form = row.closest('form');
		var sync = function () {
			var on = form.querySelector('input[name="field[tshirt]"]:checked');
			row.hidden = !on || on.value === 'off';
		};
		each(form.querySelectorAll('input[name="field[tshirt]"]'), function (r) { r.addEventListener('change', sync); });
		sync();
	});

	var alertBox = document.querySelector('.gh-reqform') && document.getElementById('gh-alert');
	if (alertBox) { alertBox.focus(); }
})();
