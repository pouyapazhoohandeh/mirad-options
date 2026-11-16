(function () {
	'use strict';

	var Mirad = (window.MiradOptions = window.MiradOptions || {});
	Mirad.fields = Mirad.fields || {};

	var STRINGS = (window.MiradOptionsData && window.MiradOptionsData.strings) || {};

	function clamp(value, min, max) {
		return Math.min(max, Math.max(min, value));
	}

	function pad2(value) {
		var hex = Math.round(value).toString(16);
		return hex.length === 1 ? '0' + hex : hex;
	}

	function parseColor(input) {
		if (typeof input !== 'string') {
			return null;
		}

		var value = input.trim().toLowerCase();

		if (!value || value.length > 64) {
			return null;
		}

		var hexMatch = value.match(/^#?([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/);

		if (hexMatch) {
			var hex = hexMatch[1];

			if (hex.length <= 4) {
				hex = hex.split('').map(function (char) {
					return char + char;
				}).join('');
			}

			return {
				r: parseInt(hex.slice(0, 2), 16),
				g: parseInt(hex.slice(2, 4), 16),
				b: parseInt(hex.slice(4, 6), 16),
				a: hex.length === 8 ? Math.round((parseInt(hex.slice(6, 8), 16) / 255) * 1000) / 1000 : 1
			};
		}

		var rgbMatch = value.match(/^rgba?\(\s*([\d.]+%?)\s*[,\s]\s*([\d.]+%?)\s*[,\s]\s*([\d.]+%?)\s*(?:[,\/]\s*([\d.]+%?)\s*)?\)$/);

		if (!rgbMatch) {
			return null;
		}

		var channels = [];

		for (var i = 1; i <= 3; i += 1) {
			var channel = rgbMatch[i];
			var percent = channel.charAt(channel.length - 1) === '%';
			var numeric = parseFloat(percent ? channel.slice(0, -1) : channel);

			if (isNaN(numeric)) {
				return null;
			}

			numeric = percent ? numeric * 2.55 : numeric;

			if (numeric < 0 || numeric > 255.0001) {
				return null;
			}

			channels.push(Math.round(numeric));
		}

		var alpha = 1;

		if (rgbMatch[4]) {
			var alphaPercent = rgbMatch[4].charAt(rgbMatch[4].length - 1) === '%';
			alpha = parseFloat(alphaPercent ? rgbMatch[4].slice(0, -1) : rgbMatch[4]);
			alpha = alphaPercent ? alpha / 100 : alpha;

			if (isNaN(alpha) || alpha < 0 || alpha > 1) {
				return null;
			}
		}

		return {
			r: channels[0],
			g: channels[1],
			b: channels[2],
			a: Math.round(alpha * 1000) / 1000
		};
	}

	function rgbToHsv(r, g, b) {
		r /= 255;
		g /= 255;
		b /= 255;

		var max = Math.max(r, g, b);
		var min = Math.min(r, g, b);
		var delta = max - min;
		var h = 0;
		var s = max === 0 ? 0 : delta / max;
		var v = max;

		if (delta !== 0) {
			if (max === r) {
				h = ((g - b) / delta) % 6;
			} else if (max === g) {
				h = (b - r) / delta + 2;
			} else {
				h = (r - g) / delta + 4;
			}

			h *= 60;

			if (h < 0) {
				h += 360;
			}
		}

		return { h: h, s: s, v: v };
	}

	function hsvToRgb(h, s, v) {
		var c = v * s;
		var x = c * (1 - Math.abs(((h / 60) % 2) - 1));
		var m = v - c;
		var r = 0;
		var g = 0;
		var b = 0;

		if (h < 60) {
			r = c; g = x; b = 0;
		} else if (h < 120) {
			r = x; g = c; b = 0;
		} else if (h < 180) {
			r = 0; g = c; b = x;
		} else if (h < 240) {
			r = 0; g = x; b = c;
		} else if (h < 300) {
			r = x; g = 0; b = c;
		} else {
			r = c; g = 0; b = x;
		}

		return {
			r: Math.round((r + m) * 255),
			g: Math.round((g + m) * 255),
			b: Math.round((b + m) * 255)
		};
	}

	function stateFromRgba(rgba) {
		var hsv = rgbToHsv(rgba.r, rgba.g, rgba.b);

		return { h: hsv.h, s: hsv.s, v: hsv.v, a: rgba.a };
	}

	function rgbaFromState(state, alphaAllowed) {
		var rgb = hsvToRgb(state.h, state.s, state.v);

		return {
			r: rgb.r,
			g: rgb.g,
			b: rgb.b,
			a: alphaAllowed ? clamp(state.a, 0, 1) : 1
		};
	}

	function alphaString(alpha) {
		return String(Math.round(alpha * 1000) / 1000);
	}

	function formatColor(state, mode, alphaAllowed) {
		var rgba = rgbaFromState(state, alphaAllowed);
		var base = mode === 'rgb' ? 'rgb' : 'hex';

		if (base === 'hex') {
			var hex = '#' + pad2(rgba.r) + pad2(rgba.g) + pad2(rgba.b);

			return rgba.a < 1 ? hex + pad2(rgba.a * 255) : hex;
		}

		if (rgba.a < 1) {
			return 'rgba(' + rgba.r + ', ' + rgba.g + ', ' + rgba.b + ', ' + alphaString(rgba.a) + ')';
		}

		return 'rgb(' + rgba.r + ', ' + rgba.g + ', ' + rgba.b + ')';
	}

	function emitInput(input) {
		input.dispatchEvent(new Event('input', { bubbles: true }));
		input.dispatchEvent(new Event('change', { bubbles: true }));
	}

	function buildPopover(root, ctx) {
		var alphaAllowed = root.dataset.alpha === '1';
		var popover = document.createElement('div');
		popover.className = 'mirad-colorpop';
		popover.setAttribute('role', 'dialog');
		popover.setAttribute('aria-label', root.dataset.label || 'Color picker');

		var sv = document.createElement('div');
		sv.className = 'mirad-colorpop__sv';
		sv.setAttribute('tabindex', '0');
		sv.setAttribute('role', 'slider');
		sv.setAttribute('aria-label', 'Saturation and brightness');
		sv.setAttribute('aria-valuemin', '0');
		sv.setAttribute('aria-valuemax', '100');

		var svHandle = document.createElement('span');
		svHandle.className = 'mirad-colorpop__sv-handle';
		sv.appendChild(svHandle);

		var hue = document.createElement('div');
		hue.className = 'mirad-colorpop__slider mirad-colorpop__hue';
		hue.setAttribute('tabindex', '0');
		hue.setAttribute('role', 'slider');
		hue.setAttribute('aria-label', 'Hue');
		hue.setAttribute('aria-valuemin', '0');
		hue.setAttribute('aria-valuemax', '360');

		var hueHandle = document.createElement('span');
		hueHandle.className = 'mirad-colorpop__slider-handle';
		hue.appendChild(hueHandle);

		var alpha = document.createElement('div');
		alpha.className = 'mirad-colorpop__slider mirad-colorpop__alpha';
		alpha.setAttribute('tabindex', '0');
		alpha.setAttribute('role', 'slider');
		alpha.setAttribute('aria-label', 'Alpha');
		alpha.setAttribute('aria-valuemin', '0');
		alpha.setAttribute('aria-valuemax', '1');

		var alphaHandle = document.createElement('span');
		alphaHandle.className = 'mirad-colorpop__slider-handle';
		alpha.appendChild(alphaHandle);

		var row = document.createElement('div');
		row.className = 'mirad-colorpop__row';

		var format = document.createElement('select');
		format.className = 'mirad-colorpop__format';
		format.setAttribute('aria-label', 'Color format');

		['hex', 'rgb'].forEach(function (mode) {
			var option = document.createElement('option');
			option.value = mode;
			option.textContent = mode.toUpperCase();
			format.appendChild(option);
		});

		if (alphaAllowed) {
			var rgbaOption = document.createElement('option');
			rgbaOption.value = 'rgba';
			rgbaOption.textContent = 'RGBA';
			format.appendChild(rgbaOption);
		}

		var hexInput = document.createElement('input');
		hexInput.type = 'text';
		hexInput.className = 'mirad-colorpop__hex';
		hexInput.setAttribute('dir', 'ltr');
		hexInput.setAttribute('spellcheck', 'false');
		hexInput.setAttribute('autocomplete', 'off');

		row.appendChild(format);
		row.appendChild(hexInput);

		var palette = document.createElement('div');
		palette.className = 'mirad-colorpop__palette';

		var actions = document.createElement('div');
		actions.className = 'mirad-colorpop__actions';

		var applyButton = document.createElement('button');
		applyButton.type = 'button';
		applyButton.className = 'mirad-colorpop__btn';
		applyButton.textContent = 'OK';

		var eyeButton = document.createElement('button');
		eyeButton.type = 'button';
		eyeButton.className = 'mirad-colorpop__btn';
		eyeButton.textContent = 'Eyedropper';

		actions.appendChild(eyeButton);
		actions.appendChild(applyButton);

		popover.appendChild(sv);
		popover.appendChild(hue);

		if (alphaAllowed) {
			popover.appendChild(alpha);
		}

		popover.appendChild(row);
		popover.appendChild(palette);
		popover.appendChild(actions);

		return {
			popover: popover,
			sv: sv,
			svHandle: svHandle,
			hue: hue,
			hueHandle: hueHandle,
			alpha: alpha,
			alphaHandle: alphaHandle,
			format: format,
			hexInput: hexInput,
			palette: palette,
			eyeButton: eyeButton,
			applyButton: applyButton
		};
	}

	function init(root, ctx) {
		if (root.__miradColor) {
			return root.__miradColor;
		}

		var input = root.querySelector('.mirad-color__input');
		var swatch = root.querySelector('.mirad-color__swatch');
		var chip = root.querySelector('.mirad-color__chip');

		if (!input || !swatch || !chip) {
			return null;
		}

		var alphaAllowed = root.dataset.alpha === '1';
		var allowEmpty = root.dataset.allowEmpty !== '0';
		var palette = [];

		try {
			palette = JSON.parse(root.dataset.palette || '[]');
		} catch (error) {
			palette = [];
		}

		var initial = parseColor(input.value) || parseColor('#0063ba');
		var state = stateFromRgba(initial);
		var displayFormat = root.dataset.format === 'rgb' ? 'rgb' : (/^rgba?\(/i.test(input.value) ? 'rgb' : 'hex');
		var lastValid = input.value || '';
		var ui = null;
		var open = false;
		var previousFocus = null;

		if (!Array.isArray(palette)) {
			palette = [];
		}

		function updateVisuals() {
			var rgba = rgbaFromState(state, alphaAllowed);
			var opaque = 'rgb(' + rgba.r + ', ' + rgba.g + ', ' + rgba.b + ')';

			chip.style.setProperty('--mirad-chip', input.value ? rgbaToCanonical() : 'transparent');
			root.style.setProperty('--mirad-hue', String(Math.round(state.h)));

			if (ui) {
				ui.sv.style.setProperty('--mirad-hue', String(Math.round(state.h)));
				ui.svHandle.style.left = (state.s * 100) + '%';
				ui.svHandle.style.top = ((1 - state.v) * 100) + '%';
				ui.hueHandle.style.left = ((state.h / 360) * 100) + '%';
				ui.alphaHandle.style.left = (rgba.a * 100) + '%';
				ui.alpha.style.setProperty('--mirad-alpha-color', opaque);

				if (document.activeElement !== ui.hexInput) {
					ui.hexInput.value = formatColor(state, displayFormat === 'rgb' ? 'rgb' : 'hex', alphaAllowed);
				}

				ui.format.value = displayFormat;
				ui.sv.setAttribute('aria-valuetext', 'Saturation ' + Math.round(state.s * 100) + '%, brightness ' + Math.round(state.v * 100) + '%');
				ui.hue.setAttribute('aria-valuenow', String(Math.round(state.h)));
				ui.alpha.setAttribute('aria-valuenow', String(Math.round(rgba.a * 100) / 100));
			}
		}

		function rgbaToCanonical() {
			return formatColor(state, displayFormat === 'rgb' ? 'rgb' : 'hex', alphaAllowed);
		}

		function syncInput() {
			input.value = rgbaToCanonical();
			lastValid = input.value;
			updateVisuals();
			emitInput(input);
		}

		function setStateFromInput(raw) {
			var parsed = parseColor(raw);

			if (!parsed) {
				return false;
			}

			state = stateFromRgba(parsed);
			return true;
		}

		function markValid() {
			root.classList.remove('is-invalid');
			input.removeAttribute('aria-invalid');
		}

		function markInvalid() {
			root.classList.add('is-invalid');
			input.setAttribute('aria-invalid', 'true');
		}

		swatch.addEventListener('click', function (event) {
			event.preventDefault();
			toggle();
		});

		input.addEventListener('input', function () {
			var raw = input.value.trim();

			if ('' === raw) {
				if (allowEmpty) {
					markValid();
					chip.style.setProperty('--mirad-chip', 'transparent');
					lastValid = '';
				} else {
					markInvalid();
				}
				return;
			}

			if (setStateFromInput(raw)) {
				markValid();

				if (root.dataset.format === 'preserve') {
					displayFormat = /^#?[0-9a-f]{3,8}$/i.test(raw) ? 'hex' : 'rgb';
				}

				updateVisuals();
			} else {
				markInvalid();
			}
		});

		input.addEventListener('blur', function () {
			var raw = input.value.trim();

			if ('' === raw) {
				if (allowEmpty) {
					markValid();
					lastValid = '';
					chip.style.setProperty('--mirad-chip', 'transparent');
				} else {
					input.value = lastValid;
					markValid();
				}
				return;
			}

			if (setStateFromInput(raw)) {
				markValid();
				input.value = rgbaToCanonical();
				lastValid = input.value;
				updateVisuals();
			} else {
				input.value = lastValid;
				markValid();
				updateVisuals();
			}
		});

		input.addEventListener('keydown', function (event) {
			if (event.key === 'Enter') {
				event.preventDefault();
				input.blur();
			}
		});

		function ensureUi() {
			if (ui) {
				return ui;
			}

			ui = buildPopover(root, ctx);
			document.body.appendChild(ui.popover);
			root.appendChild(ui.popover);

			var paletteColors = palette.slice();

			if (ui.eyeButton) {
				if (!('EyeDropper' in window) || root.dataset.eyedropper === '0') {
					ui.eyeButton.hidden = true;
				}
			}

			paletteColors.forEach(function (color) {
				var parsed = parseColor(String(color));

				if (!parsed) {
					return;
				}

				var button = document.createElement('button');
				button.type = 'button';
				button.className = 'mirad-colorpop__swatch';
				button.style.background = String(color);
				button.setAttribute('aria-label', String(color));
				button.title = String(color);
				button.addEventListener('click', function () {
					state = stateFromRgba(parsed);
					syncInput();
					updateVisuals();
				});
				ui.palette.appendChild(button);
			});

			bindUi(ui);
			return ui;
		}

		function bindUi(uiRef) {
			var svDragging = false;
			var hueDragging = false;
			var alphaDragging = false;

			function svUpdate(event) {
				var rect = uiRef.sv.getBoundingClientRect();
				var x = clamp((event.clientX - rect.left) / rect.width, 0, 1);
				var y = clamp((event.clientY - rect.top) / rect.height, 0, 1);

				state.s = x;
				state.v = 1 - y;
				syncInput();
			}

			uiRef.sv.addEventListener('pointerdown', function (event) {
				event.preventDefault();
				svDragging = true;
				uiRef.sv.setPointerCapture(event.pointerId);
				svUpdate(event);
			});

			uiRef.sv.addEventListener('pointermove', function (event) {
				if (svDragging) {
					svUpdate(event);
				}
			});

			uiRef.sv.addEventListener('pointerup', function () {
				svDragging = false;
			});

			uiRef.sv.addEventListener('keydown', function (event) {
				var step = event.shiftKey ? 0.1 : 0.01;

				if (event.key === 'ArrowLeft') { state.s = clamp(state.s - step, 0, 1); }
				else if (event.key === 'ArrowRight') { state.s = clamp(state.s + step, 0, 1); }
				else if (event.key === 'ArrowUp') { state.v = clamp(state.v + step, 0, 1); }
				else if (event.key === 'ArrowDown') { state.v = clamp(state.v - step, 0, 1); }
				else { return; }

				event.preventDefault();
				syncInput();
			});

			function hueUpdate(event) {
				var rect = uiRef.hue.getBoundingClientRect();
				var x = clamp((event.clientX - rect.left) / rect.width, 0, 1);
				state.h = x * 360;
				syncInput();
			}

			uiRef.hue.addEventListener('pointerdown', function (event) {
				event.preventDefault();
				hueDragging = true;
				uiRef.hue.setPointerCapture(event.pointerId);
				hueUpdate(event);
			});

			uiRef.hue.addEventListener('pointermove', function (event) {
				if (hueDragging) {
					hueUpdate(event);
				}
			});

			uiRef.hue.addEventListener('pointerup', function () {
				hueDragging = false;
			});

			uiRef.hue.addEventListener('keydown', function (event) {
				var step = event.shiftKey ? 10 : 1;

				if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') {
					state.h = (state.h - step + 360) % 360;
				} else if (event.key === 'ArrowRight' || event.key === 'ArrowUp') {
					state.h = (state.h + step) % 360;
				} else {
					return;
				}

				event.preventDefault();
				syncInput();
			});

			if (alphaAllowed && uiRef.alpha) {
				function alphaUpdate(event) {
					var rect = uiRef.alpha.getBoundingClientRect();
					state.a = clamp((event.clientX - rect.left) / rect.width, 0, 1);
					syncInput();
				}

				uiRef.alpha.addEventListener('pointerdown', function (event) {
					event.preventDefault();
					alphaDragging = true;
					uiRef.alpha.setPointerCapture(event.pointerId);
					alphaUpdate(event);
				});

				uiRef.alpha.addEventListener('pointermove', function (event) {
					if (alphaDragging) {
						alphaUpdate(event);
					}
				});

				uiRef.alpha.addEventListener('pointerup', function () {
					alphaDragging = false;
				});

				uiRef.alpha.addEventListener('keydown', function (event) {
					var step = event.shiftKey ? 0.1 : 0.01;

					if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') {
						state.a = clamp(state.a - step, 0, 1);
					} else if (event.key === 'ArrowRight' || event.key === 'ArrowUp') {
						state.a = clamp(state.a + step, 0, 1);
					} else {
						return;
					}

					event.preventDefault();
					syncInput();
				});
			}

			uiRef.format.addEventListener('change', function () {
				displayFormat = uiRef.format.value === 'rgba' ? 'rgb' : uiRef.format.value;
				syncInput();
			});

			uiRef.hexInput.addEventListener('input', function () {
				var raw = uiRef.hexInput.value.trim();

				if (setStateFromInput(raw)) {
					if (root.dataset.format === 'preserve') {
						displayFormat = /^#?[0-9a-f]{3,8}$/i.test(raw) ? 'hex' : 'rgb';
					}

					input.value = rgbaToCanonical();
					lastValid = input.value;
					updateVisuals();
					emitInput(input);
				}
			});

			uiRef.hexInput.addEventListener('blur', function () {
				uiRef.hexInput.value = formatColor(state, displayFormat === 'rgb' ? 'rgb' : 'hex', alphaAllowed);
			});

			uiRef.applyButton.addEventListener('click', function () {
				input.blur();
				close();
			});

			if ('EyeDropper' in window && root.dataset.eyedropper !== '0') {
				uiRef.eyeButton.addEventListener('click', function () {
					if (!window.EyeDropper) {
						return;
					}

					var picker = new window.EyeDropper();

					picker.open().then(function (result) {
						var parsed = parseColor(result.sRGBHex);

						if (parsed) {
							state = stateFromRgba(parsed);
							syncInput();
							updateVisuals();
						}
					}).catch(function () {
						// User cancelled the eyedropper.
					});
				});
			}
		}

		function positionPopover() {
			var rect = swatch.getBoundingClientRect();
			var width = ui.popover.offsetWidth;
			var height = ui.popover.offsetHeight;
			var top = rect.bottom + 8;
			var left = rect.left;

			if (top + height > window.innerHeight - 8) {
				top = Math.max(8, rect.top - height - 8);
			}

			if (left + width > window.innerWidth - 8) {
				left = Math.max(8, window.innerWidth - width - 8);
			}

			ui.popover.style.top = top + 'px';
			ui.popover.style.left = left + 'px';
		}

		function onDocumentPointer(event) {
			if (!open) {
				return;
			}

			if (ui.popover.contains(event.target) || root.contains(event.target)) {
				return;
			}

			close();
		}

		function onKeydown(event) {
			if (!open) {
				return;
			}

			if (event.key === 'Escape') {
				event.preventDefault();
				close();
				swatch.focus();
			}
		}

		function openPopover() {
			ensureUi();
			open = true;
			previousFocus = document.activeElement;
			ui.popover.style.display = 'block';
			document.body.appendChild(ui.popover);
			root.appendChild(ui.popover);
			positionPopover();
			updateVisuals();
			ui.hexInput.focus();
			ui.hexInput.select();
			document.addEventListener('pointerdown', onDocumentPointer, true);
			document.addEventListener('keydown', onKeydown, true);
		}

		function close() {
			if (!open) {
				return;
			}

			open = false;
			ui.popover.style.display = 'none';
			document.removeEventListener('pointerdown', onDocumentPointer, true);
			document.removeEventListener('keydown', onKeydown, true);

			if (previousFocus && typeof previousFocus.focus === 'function') {
				previousFocus.focus();
			}
		}

		function toggle() {
			if (open) {
				close();
			} else {
				openPopover();
			}
		}

		updateVisuals();

		var api = {
			root: root,
			open: openPopover,
			close: close,
			getValue: function () {
				return input.value;
			},
			setValue: function (value) {
				var parsed = parseColor(String(value));

				if (!parsed) {
					input.value = '';
					lastValid = '';
					chip.style.setProperty('--mirad-chip', 'transparent');
					return;
				}

				state = stateFromRgba(parsed);
				input.value = String(value);
				lastValid = input.value;
				updateVisuals();
			},
			destroy: function () {
				close();

				if (ui && ui.popover.parentNode) {
					ui.popover.parentNode.removeChild(ui.popover);
				}

				delete root.__miradColor;
			}
		};

		root.__miradColor = api;

		return api;
	}

	Mirad.fields.color = {
		init: init,
		parse: parseColor,
		format: formatColor,
		getValue: function (root) {
			var input = root.querySelector('.mirad-color__input');
			return input ? input.value : '';
		},
		setValue: function (root, value) {
			var instance = root.__miradColor;

			if (instance) {
				instance.setValue(value);
				return;
			}

			var input = root.querySelector('.mirad-color__input');

			if (input) {
				input.value = value;
			}
		},
		destroy: function (root) {
			if (root.__miradColor) {
				root.__miradColor.destroy();
			}
		}
	};
})();

