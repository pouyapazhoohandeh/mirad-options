(function () {
	'use strict';

	var Mirad = (window.MiradOptions = window.MiradOptions || {});
	var MAX_TOASTS = 3;

	function getRoot() {
		var root = document.getElementById('mirad-toast-root');

		if (!root) {
			root = document.createElement('div');
			root.id = 'mirad-toast-root';
			root.className = 'mirad-toast-root';
			root.setAttribute('aria-live', 'polite');
			root.setAttribute('aria-atomic', 'false');
			document.body.appendChild(root);
		}

		return root;
	}

	var ICONS = {
		info: 'i',
		loading: '◌',
		success: '✔',
		warning: '⚠',
		danger: '✖'
	};

	function show(options) {
		var opts = options || {};
		var type = opts.type || 'info';
		var root = getRoot();
		var existing = root.querySelectorAll('.mirad-toast');

		while (existing.length >= MAX_TOASTS) {
			existing[0].remove();
			existing = root.querySelectorAll('.mirad-toast');
		}

		var toast = document.createElement('div');
		toast.className = 'mirad-toast mirad-toast--' + (type === 'loading' ? 'info' : type);
		toast.setAttribute('role', type === 'warning' || type === 'danger' ? 'alert' : 'status');

		var icon = document.createElement('span');
		icon.className = 'mirad-toast__icon';
		icon.setAttribute('aria-hidden', 'true');
		icon.textContent = ICONS[type] || ICONS.info;

		var body = document.createElement('div');
		body.className = 'mirad-toast__body';

		var message = document.createElement('div');
		message.className = 'mirad-toast__message';
		message.textContent = String(opts.message || '');
		body.appendChild(message);

		if (opts.action && typeof opts.action.label === 'string') {
			var actionWrap = document.createElement('div');
			actionWrap.className = 'mirad-toast__action';

			var actionButton = document.createElement('button');
			actionButton.type = 'button';
			actionButton.className = 'mirad-btn mirad-btn--ghost';
			actionButton.style.minHeight = '30px';
			actionButton.style.padding = '4px 10px';
			actionButton.textContent = opts.action.label;
			actionButton.addEventListener('click', function () {
				if (typeof opts.action.onClick === 'function') {
					opts.action.onClick();
				}
				close();
			});

			actionWrap.appendChild(actionButton);
			body.appendChild(actionWrap);
		}

		var closeButton = document.createElement('button');
		closeButton.type = 'button';
		closeButton.className = 'mirad-toast__close';
		closeButton.setAttribute('aria-label', opts.closeLabel || 'Close');
		closeButton.textContent = '×';

		toast.appendChild(icon);
		toast.appendChild(body);
		toast.appendChild(closeButton);
		root.appendChild(toast);

		var duration = typeof opts.duration === 'number' ? opts.duration : 4000;
		var timer = null;
		var remaining = duration;
		var startedAt = 0;
		var paused = false;
		var closed = false;

		function startTimer() {
			if (duration <= 0 || closed) {
				return;
			}

			startedAt = Date.now();
			timer = window.setTimeout(close, remaining);
		}

		function pauseTimer() {
			if (!timer || paused) {
				return;
			}

			paused = true;
			window.clearTimeout(timer);
			timer = null;
			remaining -= Date.now() - startedAt;
		}

		function resumeTimer() {
			if (!paused || closed) {
				return;
			}

			paused = false;
			startTimer();
		}

		function close() {
			if (closed) {
				return;
			}

			closed = true;

			if (timer) {
				window.clearTimeout(timer);
			}

			toast.classList.add('is-leaving');
			toast.style.opacity = '0';
			toast.style.transform = 'translateY(6px)';
			toast.style.transition = 'opacity 160ms ease, transform 160ms ease';

			window.setTimeout(function () {
				toast.remove();
			}, 180);
		}

		function update(next) {
			var nextOptions = next || {};

			if (typeof nextOptions.message === 'string') {
				message.textContent = nextOptions.message;
			}

			if (nextOptions.type) {
				toast.className = 'mirad-toast mirad-toast--' + (nextOptions.type === 'loading' ? 'info' : nextOptions.type);
				icon.textContent = ICONS[nextOptions.type] || ICONS.info;
			}
		}

		closeButton.addEventListener('click', close);
		toast.addEventListener('mouseenter', pauseTimer);
		toast.addEventListener('mouseleave', resumeTimer);
		toast.addEventListener('focusin', pauseTimer);
		toast.addEventListener('focusout', function (event) {
			if (!toast.contains(event.relatedTarget)) {
				resumeTimer();
			}
		});

		startTimer();

		return {
			close: close,
			update: update,
			element: toast
		};
	}

	document.addEventListener('keydown', function (event) {
		if (event.key !== 'Escape') {
			return;
		}

		var toasts = document.querySelectorAll('.mirad-toast');

		if (toasts.length) {
			var last = toasts[toasts.length - 1];
			var closeButton = last.querySelector('.mirad-toast__close');

			if (closeButton) {
				closeButton.click();
			}
		}
	});

	Mirad.toast = {
		show: show,
		success: function (message, options) {
			return show(Object.assign({}, options || {}, { type: 'success', message: message }));
		},
		info: function (message, options) {
			return show(Object.assign({}, options || {}, { type: 'info', message: message }));
		},
		warning: function (message, options) {
			return show(Object.assign({}, options || {}, { type: 'warning', message: message }));
		},
		danger: function (message, options) {
			return show(Object.assign({}, options || {}, { type: 'danger', message: message, duration: 0 }));
		}
	};
})();
