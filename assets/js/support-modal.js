(function () {
	'use strict';

	function init(widget) {
		if (widget.dataset.tpReady === '1') {
			return;
		}

		widget.dataset.tpReady = '1';

		var launcher = widget.querySelector('[data-tp-open]');
		var overlay = widget.querySelector('[data-tp-overlay]');
		var dialog = widget.querySelector('[data-tp-dialog]');
		var closeButton = widget.querySelector('[data-tp-close]');
		var actionLink = widget.querySelector('[data-tp-action]');

		if (!launcher || !overlay || !dialog || !closeButton) {
			return;
		}

		var lastFocus = null;

		function focusables() {
			return Array.prototype.filter.call(
				dialog.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'),
				function (element) {
					return element.offsetParent !== null;
				}
			);
		}

		function open() {
			lastFocus = document.activeElement;
			overlay.hidden = false;
			widget.classList.add('is-open');
			document.body.classList.add('tp-support-lock');

			var focusable = focusables();

			if (focusable.length) {
				focusable[0].focus();
			} else {
				dialog.focus();
			}
		}

		function close() {
			overlay.hidden = true;
			widget.classList.remove('is-open');
			document.body.classList.remove('tp-support-lock');

			if (lastFocus && typeof lastFocus.focus === 'function') {
				lastFocus.focus();
			}
		}

		launcher.addEventListener('click', function (event) {
			event.preventDefault();
			open();
		});

		closeButton.addEventListener('click', function (event) {
			event.preventDefault();
			close();
		});

		overlay.addEventListener('click', function (event) {
			if (event.target === overlay) {
				close();
			}
		});

		document.addEventListener('keydown', function (event) {
			if (overlay.hidden) {
				return;
			}

			if (event.key === 'Escape') {
				event.preventDefault();
				close();
				return;
			}

			if (event.key !== 'Tab') {
				return;
			}

			var items = focusables();

			if (!items.length) {
				return;
			}

			var first = items[0];
			var last = items[items.length - 1];

			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		});

		if (actionLink) {
			actionLink.addEventListener('click', function () {
				window.setTimeout(close, 120);
			});
		}

	}

	function boot() {
		document.querySelectorAll('[data-tp-support]').forEach(init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
