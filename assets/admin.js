(function () {
	'use strict';

	// Confirm before restoring defaults (Settings tab).
	var confirmButtons = document.querySelectorAll('[data-vprb-confirm]');
	Array.prototype.forEach.call(confirmButtons, function (el) {
		el.addEventListener('click', function (event) {
			if (!window.confirm(el.getAttribute('data-vprb-confirm'))) {
				event.preventDefault();
			}
		});
	});

	// Copy report (Diagnostics tab).
	var btn = document.getElementById('vprb-copy');
	var area = document.getElementById('vprb-report');
	var status = document.getElementById('vprb-copy-status');
	if (!btn || !area) { return; }

	function say(msg) { if (status) { status.textContent = msg; } }

	btn.addEventListener('click', function () {
		var l10n = window.vprbL10n || { copied: 'Copied!', failed: 'Copy failed.' };
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(area.value).then(function () { say(l10n.copied); }, function () { say(l10n.failed); });
			return;
		}
		area.focus();
		area.select();
		try { say(document.execCommand('copy') ? l10n.copied : l10n.failed); } catch (e) { say(l10n.failed); }
	});
})();
