(function () {
	'use strict';

	var Mirad = (window.MiradOptions = window.MiradOptions || {});
	Mirad.fields = Mirad.fields || {};

	function initFields(root) {
		if (!root) {
			return;
		}

		root.querySelectorAll('.mirad-color').forEach(function (el) {
			if (Mirad.fields.color) {
				Mirad.fields.color.init(el);
			}
		});

		root.querySelectorAll('.mirad-image').forEach(function (el) {
			if (Mirad.fields.image) {
				Mirad.fields.image.init(el);
			}
		});

		root.querySelectorAll('.mirad-repeater').forEach(function (el) {
			if (Mirad.fields.repeater) {
				Mirad.fields.repeater.init(el);
			}
		});

		initMultiSelects(root);
	}

	Mirad.initFields = initFields;

	var multiSelectDismissBound = false;

	function bindMultiSelectDismiss() {
		if (multiSelectDismissBound) {
			return;
		}

		multiSelectDismissBound = true;

		document.addEventListener('click', function (event) {
			document.querySelectorAll('details[data-multiselect][open]').forEach(function (details) {
				if (!details.contains(event.target)) {
					details.open = false;
				}
			});
		});

		document.addEventListener('keydown', function (event) {
			if (event.key !== 'Escape') {
				return;
			}

			document.querySelectorAll('details[data-multiselect][open]').forEach(function (details) {
				details.open = false;
				var summary = details.querySelector('summary');

				if (summary) {
					summary.focus();
				}
			});
		});
	}

	function initMultiSelects(root) {
		root.querySelectorAll('details[data-multiselect]').forEach(function (details) {
			if (details.__miradMulti) {
				return;
			}

			details.__miradMulti = true;

			var summary = details.querySelector('.mirad-multiselect__summary');
			var placeholder = details.dataset.placeholder || '';
			var boxes = details.querySelectorAll('input[type="checkbox"]');

			function update() {
				if (!summary) {
					return;
				}

				var labels = [];

				boxes.forEach(function (box) {
					if (!box.checked) {
						return;
					}

					var label = box.closest('label');
					var text = label ? label.querySelector('.mirad-multiselect__label') : null;

					labels.push(text ? text.textContent.trim() : box.value);
				});

				var separator = (window.MiradOptionsData && window.MiradOptionsData.direction === 'rtl') ? '، ' : ', ';
				summary.textContent = labels.length ? labels.join(separator) : placeholder;
				summary.classList.toggle('is-placeholder', !labels.length);
			}

			boxes.forEach(function (box) {
				box.addEventListener('change', update);
			});

			update();
		});

		bindMultiSelectDismiss();
	}

	function parsePath(name) {
		if (typeof name !== 'string') {
			return null;
		}

		var match = name.match(/^mirad_values((?:\[[^\]]*\])+)$/);

		if (!match) {
			return null;
		}

		var tokens = [];
		var regex = /\[([^\]]*)\]/g;
		var token;

		while ((token = regex.exec(match[1])) !== null) {
			tokens.push(token[1]);
		}

		return tokens;
	}

	function setPath(root, tokens, value) {
		var current = root;
		var index;
		var key;

		for (index = 0; index < tokens.length; index += 1) {
			key = tokens[index];

			if (index === tokens.length - 1) {
				if (key === '') {
					if (Array.isArray(current)) {
						current.push(value);
					}
					return;
				}

				if (Array.isArray(current)) {
					current.push(value);
				} else {
					current[key] = value;
				}
				return;
			}

			if (key === '') {
				return;
			}

			if (!current[key] || typeof current[key] !== 'object') {
				current[key] = tokens[index + 1] === '' ? [] : {};
			}

			current = current[key];
		}
	}

	function setAt(root, tokens, value) {
		var current = root;
		var index;
		var key;

		if (!tokens || !tokens.length) {
			return;
		}

		for (index = 0; index < tokens.length; index += 1) {
			key = tokens[index];

			if (key === '') {
				return;
			}

			if (index === tokens.length - 1) {
				current[key] = value;
				return;
			}

			if (!current[key] || typeof current[key] !== 'object') {
				current[key] = {};
			}

			current = current[key];
		}
	}

	function collectValues(form) {
		var values = {};
		var data = new FormData(form);

		if (window.tinymce && typeof window.tinymce.triggerSave === 'function') {
			try {
				window.tinymce.triggerSave();
			} catch (error) {
				// Ignore editors that are not ready yet.
			}
		}

		data.forEach(function (value, name) {
			var tokens = parsePath(name);

			if (tokens) {
				setPath(values, tokens, value);
			}
		});

		form.querySelectorAll('.mirad-field[data-type="switcher"] input[type="checkbox"]').forEach(function (checkbox) {
			var tokens = parsePath(checkbox.name);

			if (tokens && !checkbox.checked) {
				setAt(values, tokens, false);
			}
		});

		form.querySelectorAll('select[multiple]').forEach(function (select) {
			if (select.disabled || select.selectedOptions.length) {
				return;
			}

			var tokens = parsePath(select.name.replace(/\[\]$/, ''));

			if (tokens) {
				setAt(values, tokens, []);
			}
		});

		form.querySelectorAll('details[data-multiselect]').forEach(function (details) {
			if (details.getAttribute('aria-disabled') === 'true') {
				return;
			}

			var boxes = details.querySelectorAll('input[type="checkbox"]');
			var anyChecked = Array.prototype.some.call(boxes, function (box) {
				return box.checked;
			});

			if (!boxes.length || anyChecked) {
				return;
			}

			var tokens = parsePath(boxes[0].name.replace(/\[\]$/, ''));

			if (tokens) {
				setAt(values, tokens, []);
			}
		});

		form.querySelectorAll('.mirad-field[data-type="buttonset"]').forEach(function (field) {
			var inputs = field.querySelectorAll('input[type="checkbox"]');

			if (!inputs.length) {
				return;
			}

			var anyChecked = Array.prototype.some.call(inputs, function (input) {
				return input.checked;
			});

			if (!anyChecked) {
				var tokens = parsePath(inputs[0].name.replace(/\[\]$/, ''));

				if (tokens) {
					setAt(values, tokens, []);
				}
			}
		});

		form.querySelectorAll('.mirad-image__value').forEach(function (hidden) {
			var tokens = parsePath(hidden.name);

			if (!tokens) {
				return;
			}

			if (!hidden.value) {
				setAt(values, tokens, { id: 0, url: '' });
				return;
			}

			try {
				setAt(values, tokens, JSON.parse(hidden.value));
			} catch (error) {
				setAt(values, tokens, { id: 0, url: '' });
			}
		});

		return values;
	}

	function readFieldValue(field) {
		var type = field.dataset.type;

		if (type === 'switcher') {
			var switchInput = field.querySelector('input[type="checkbox"]');
			return switchInput ? switchInput.checked : false;
		}

		if (type === 'buttonset') {
			var checked = field.querySelector('input:checked');
			var multiple = field.querySelectorAll('input[type="checkbox"]').length > 0;

			if (multiple) {
				return Array.prototype.map.call(field.querySelectorAll('input[type="checkbox"]:checked'), function (input) {
					return input.value;
				});
			}

			return checked ? checked.value : '';
		}

		if (type === 'select') {
			var select = field.querySelector('select');

			if (!select) {
				return '';
			}

			if (select.multiple) {
				return Array.prototype.map.call(select.selectedOptions, function (option) {
					return option.value;
				});
			}

			return select.value;
		}

		var input = field.querySelector('input:not([type="hidden"]), textarea, select');

		return input ? input.value : '';
	}

	function dependencyMet(actual, operator, expected) {
		switch (operator) {
			case '==':
				return actual == expected; // eslint-disable-line eqeqeq
			case '!=':
				return actual != expected; // eslint-disable-line eqeqeq
			case 'in':
				return (Array.isArray(expected) ? expected : [expected]).map(String).indexOf(String(actual)) !== -1;
			case 'not_in':
				return (Array.isArray(expected) ? expected : [expected]).map(String).indexOf(String(actual)) === -1;
			case 'empty':
				return actual === '' || actual === null || typeof actual === 'undefined' || (Array.isArray(actual) && actual.length === 0);
			case 'not_empty':
				return !(actual === '' || actual === null || typeof actual === 'undefined' || (Array.isArray(actual) && actual.length === 0));
			case '>':
				return parseFloat(actual) > parseFloat(expected);
			case '<':
				return parseFloat(actual) < parseFloat(expected);
			case '>=':
				return parseFloat(actual) >= parseFloat(expected);
			case '<=':
				return parseFloat(actual) <= parseFloat(expected);
		}

		return true;
	}

	function initApp(app) {
		if (app.__miradApp) {
			return;
		}

		var data = window.MiradOptionsData;

		if (!data) {
			return;
		}

		app.__miradApp = true;

		var form = app.querySelector('[data-mirad-form]');
		var saveButton = app.querySelector('[data-save]');
		var resetButton = app.querySelector('[data-reset]');
		var saveLabel = app.querySelector('.mirad-savebar__label');
		var status = app.querySelector('[data-save-status]');
		var sections = Array.prototype.slice.call(app.querySelectorAll('.mirad-section'));
		var navLinks = Array.prototype.slice.call(app.querySelectorAll('[data-section-target]'));
		var strings = data.strings || {};
		var dirty = false;
		var saving = false;
		var panelId = app.dataset.miradPanel || data.panelId;
		var dependencyFrame = null;
		var defaultSaveLabel = saveLabel ? saveLabel.textContent : '';

		function setLoading(loading) {
			saving = loading;

			if (saveButton) {
				saveButton.classList.toggle('is-loading', loading);
				saveButton.disabled = loading;
			}

			if (saveLabel) {
				saveLabel.textContent = loading ? (strings.saving || defaultSaveLabel) : defaultSaveLabel;
			}
		}

		function markDirty() {
			dirty = true;

			if (status) {
				status.textContent = strings.dirty || '';
			}
		}

		function clearDirty() {
			dirty = false;

			if (status) {
				status.textContent = '';
			}

			app.querySelectorAll('.mirad-nav__dot').forEach(function (dot) {
				dot.hidden = true;
			});
		}

		function activateSection(id, focus) {
			if (!id) {
				return;
			}

			sections.forEach(function (section) {
				var active = section.dataset.section === id;
				section.hidden = !active;

				if (active) {
					section.setAttribute('data-active', '1');
				} else {
					section.setAttribute('data-active', '0');
				}
			});

			navLinks.forEach(function (link) {
				var active = link.dataset.sectionTarget === id;
				link.classList.toggle('is-active', active);
				link.setAttribute('aria-selected', active ? 'true' : 'false');

				if (active && focus) {
					link.focus();
				}
			});

			if (window.history && typeof window.history.replaceState === 'function') {
				window.history.replaceState(null, '', '#' + id);
			}
		}

		function initialSection() {
			var hash = (window.location.hash || '').replace(/^#/, '');

			if (hash) {
				var section = document.getElementById(hash);

				if (section && app.contains(section) && section.dataset.section) {
					return section.dataset.section;
				}
			}

			var active = app.querySelector('.mirad-section[data-active="1"]');

			if (active) {
				return active.dataset.section;
			}

			return sections.length ? sections[0].dataset.section : '';
		}

		function sourceValue(fieldId) {
			var source = app.querySelector('.mirad-field[data-field-id="' + fieldId + '"]');

			return source ? readFieldValue(source) : null;
		}

		function singleDependencyMet(dependency) {
			if (!dependency || !dependency.field) {
				return true;
			}

			var actual = sourceValue(dependency.field);

			if (actual === null) {
				return true;
			}

			return dependencyMet(actual, dependency.operator || '==', dependency.value);
		}

		function dependencyGroupMet(dependency) {
			if (!dependency) {
				return true;
			}

			if (Array.isArray(dependency.conditions)) {
				var results = dependency.conditions.map(singleDependencyMet);
				var relation = dependency.relation === 'any' ? 'any' : 'all';

				if (!results.length) {
					return true;
				}

				return relation === 'any' ? results.indexOf(true) !== -1 : results.indexOf(false) === -1;
			}

			return singleDependencyMet(dependency);
		}

		function applyDependencies() {
			app.querySelectorAll('.mirad-section__fields > .mirad-field[data-dependency]').forEach(function (field) {
				var dependency;

				try {
					dependency = JSON.parse(field.dataset.dependency);
				} catch (error) {
					return;
				}

				var met = dependencyGroupMet(dependency);

				field.classList.toggle('is-hidden', !met);
				field.setAttribute('aria-hidden', met ? 'false' : 'true');
			});
		}

		function scheduleDependencies() {
			if (dependencyFrame) {
				return;
			}

			dependencyFrame = window.requestAnimationFrame(function () {
				dependencyFrame = null;
				applyDependencies();
			});
		}

		function markSectionDirty(field) {
			var section = field ? field.closest('.mirad-section') : null;

			if (!section) {
				return;
			}

			var link = app.querySelector('[data-section-target="' + section.dataset.section + '"] .mirad-nav__dot');

			if (link) {
				link.hidden = false;
			}
		}

		function onMutate(event) {
			var field = event.target ? event.target.closest('.mirad-field') : null;

			markDirty();
			markSectionDirty(field);
			scheduleDependencies();
		}

		function clearErrors() {
			app.querySelectorAll('.mirad-field.is-invalid').forEach(function (field) {
				field.classList.remove('is-invalid');
				var error = field.querySelector('[data-field-error]');

				if (error) {
					error.textContent = '';
					error.hidden = true;
				}

				field.querySelectorAll('[aria-invalid="true"]').forEach(function (input) {
					input.removeAttribute('aria-invalid');
				});
			});
		}

		function showErrors(errors) {
			clearErrors();

			var first = null;

			Object.keys(errors || {}).forEach(function (fieldId) {
				var field = app.querySelector('.mirad-field[data-field-id="' + fieldId + '"]');

				if (!field) {
					return;
				}

				field.classList.add('is-invalid');
				var error = field.querySelector('[data-field-error]');

				if (error) {
					var messages = errors[fieldId];
					messages = Array.isArray(messages) ? messages : (messages ? [String(messages)] : []);
					error.textContent = messages.join(' ');
					error.hidden = false;
				}

				field.querySelectorAll('input, select, textarea').forEach(function (input) {
					input.setAttribute('aria-invalid', 'true');
				});

				if (!first) {
					first = field;
				}
			});

			if (first) {
				first.scrollIntoView({ behavior: 'smooth', block: 'center' });
				var focusable = first.querySelector('input:not([type="hidden"]), select, textarea, button');

				if (focusable) {
					focusable.focus({ preventScroll: true });
				}
			}
		}

		function applyServerValues(values) {
			Object.keys(values || {}).forEach(function (fieldId) {
				var field = app.querySelector('.mirad-field[data-field-id="' + fieldId + '"]');

				if (!field) {
					return;
				}

				var value = values[fieldId];
				var type = field.dataset.type;

				if (type === 'color') {
					var color = field.querySelector('.mirad-color');

					if (color && Mirad.fields.color) {
						Mirad.fields.color.setValue(color, typeof value === 'string' ? value : '');
					}
					return;
				}

				if (type === 'image') {
					var image = field.querySelector('.mirad-image');
					var imageValue = { id: 0, url: '' };

					if (value && typeof value === 'object') {
						imageValue = value;
					} else if (typeof value === 'number' || /^[0-9]+$/.test(String(value || ''))) {
						imageValue = { id: parseInt(value, 10) || 0, url: '' };
					} else if (typeof value === 'string' && value) {
						imageValue = { id: 0, url: value };
					}

					if (image && Mirad.fields.image) {
						Mirad.fields.image.setValue(image, imageValue);
					}
					return;
				}

				if (type === 'switcher') {
					var checkbox = field.querySelector('input[type="checkbox"]');

					if (checkbox) {
						checkbox.checked = !!value;
					}
					return;
				}

				if (type === 'buttonset') {
					var selectedValues = (Array.isArray(value) ? value : [value]).map(String);

					field.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach(function (input) {
						input.checked = selectedValues.indexOf(input.value) !== -1;
					});

					return;
				}

				if (type === 'repeater') {
					return;
				}

				if (type === 'select') {
					var multiselect = field.querySelector('details[data-multiselect]');

					if (multiselect) {
						var selectedValues = Array.isArray(value) ? value.map(String) : [];

						multiselect.querySelectorAll('input[type="checkbox"]').forEach(function (box) {
							box.checked = selectedValues.indexOf(box.value) !== -1;
						});

						var firstBox = multiselect.querySelector('input[type="checkbox"]');

						if (firstBox) {
							firstBox.dispatchEvent(new Event('change', { bubbles: true }));
						}

						return;
					}
				}

				var input = field.querySelector('input:not([type="hidden"]), textarea, select');

				if (!input) {
					return;
				}

				if (input.tagName === 'SELECT' && input.multiple && Array.isArray(value)) {
					Array.prototype.forEach.call(input.options, function (option) {
						option.selected = value.map(String).indexOf(option.value) !== -1;
					});
					return;
				}

				if (input.type === 'checkbox' || input.type === 'radio') {
					return;
				}

				input.value = value === null || typeof value === 'undefined' ? '' : String(value);

				if (input.tagName === 'TEXTAREA' && window.tinymce) {
					var editor = window.tinymce.get(input.id);

					if (editor) {
						editor.setContent(String(value));
					}
				}
			});
		}

		function save() {
			if (saving || !form) {
				return;
			}

			clearErrors();
			setLoading(true);

			if (status) {
				status.textContent = strings.saving || '';
			}

			var loadingToast = Mirad.toast ? Mirad.toast.show({
				type: 'loading',
				message: strings.saving || 'â€¦',
				duration: 0
			}) : null;

			var url = String(data.restUrl || '').replace(/\/$/, '') + '/panels/' + encodeURIComponent(panelId);

			window.fetch(url, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': data.nonce
				},
				body: JSON.stringify({ values: collectValues(form) })
			}).then(function (response) {
				return response.json().catch(function () {
					return null;
				}).then(function (body) {
					return { response: response, body: body };
				});
			}).then(function (result) {
				if (loadingToast) {
					loadingToast.close();
				}

				var response = result.response;
				var body = result.body;

				if (!response.ok) {
					if (response.status === 422 && body && body.errors) {
						showErrors(body.errors);
						Mirad.toast.danger(body.message || strings.validationFailed);
						return;
					}

					if (response.status === 401 || response.status === 403) {
						Mirad.toast.danger(strings.forbidden, {
							action: {
								label: 'Reload',
								onClick: function () {
									window.location.reload();
								}
							}
						});
						return;
					}

					Mirad.toast.danger((body && body.message) || strings.saveFailed);
					return;
				}

				if (!body) {
					Mirad.toast.danger(strings.saveFailed);
					return;
				}

				data.values = body.values || data.values;
				applyServerValues(data.values);
				clearDirty();

				if (body.code === 'saved') {
					Mirad.toast.success(body.message || strings.saved);
				} else {
					Mirad.toast.info(body.message || strings.noChanges);
				}
			}).catch(function () {
				if (loadingToast) {
					loadingToast.close();
				}

				Mirad.toast.danger(strings.networkError);
			}).finally(function () {
				setLoading(false);
			});
		}

		function reset() {
			if (saving) {
				return;
			}

			var confirmed = window.confirm(strings.resetConfirm || 'Reset all settings in this panel to their defaults?');

			if (!confirmed) {
				return;
			}

			saving = true;

			if (saveButton) {
				saveButton.disabled = true;
			}

			if (resetButton) {
				resetButton.disabled = true;
			}

			var loadingToast = Mirad.toast ? Mirad.toast.show({
				type: 'loading',
				message: strings.resetting || strings.saving || '…',
				duration: 0
			}) : null;

			var url = String(data.restUrl || '').replace(/\/$/, '') + '/panels/' + encodeURIComponent(panelId) + '/reset';

			window.fetch(url, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': data.nonce
				},
				body: JSON.stringify({ scope: 'all' })
			}).then(function (response) {
				return response.json().catch(function () {
					return null;
				}).then(function (body) {
					return { response: response, body: body };
				});
			}).then(function (result) {
				if (loadingToast) {
					loadingToast.close();
				}

				if (!result.response.ok) {
					if (result.response.status === 401 || result.response.status === 403) {
						Mirad.toast.danger(strings.forbidden, {
							action: {
								label: 'Reload',
								onClick: function () {
									window.location.reload();
								}
							}
						});
						return;
					}

					Mirad.toast.danger((result.body && result.body.message) || strings.saveFailed);
					return;
				}

				data.values = (result.body && result.body.values) || {};
				applyServerValues(data.values);
				clearDirty();
				Mirad.toast.success((result.body && result.body.message) || strings.reset);

				window.setTimeout(function () {
					window.location.reload();
				}, 700);
			}).catch(function () {
				if (loadingToast) {
					loadingToast.close();
				}

				Mirad.toast.danger(strings.networkError);
			}).finally(function () {
				saving = false;

				if (saveButton) {
					saveButton.disabled = false;
				}

				if (resetButton) {
					resetButton.disabled = false;
				}
			});
		}

		if (resetButton) {
			resetButton.addEventListener('click', reset);
		}

		initFields(app);

		var start = initialSection();

		if (start) {
			activateSection(start, false);
		}

		applyDependencies();

		if (form) {
			form.addEventListener('input', onMutate);
			form.addEventListener('change', onMutate);
			form.addEventListener('submit', function (event) {
				event.preventDefault();
				save();
			});

			form.addEventListener('keydown', function (event) {
				if ((event.ctrlKey || event.metaKey) && (event.key === 's' || event.key === 'S')) {
					event.preventDefault();
					save();
				}
			});
		}

		navLinks.forEach(function (link, index) {
			link.addEventListener('click', function (event) {
				event.preventDefault();
				activateSection(link.dataset.sectionTarget, false);
			});

			link.addEventListener('keydown', function (event) {
				var keys = ['ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight', 'Home', 'End'];
				var position = keys.indexOf(event.key);

				if (position === -1) {
					return;
				}

				event.preventDefault();
				var target = index;

				if (event.key === 'Home') {
					target = 0;
				} else if (event.key === 'End') {
					target = navLinks.length - 1;
				} else {
					var forward = event.key === 'ArrowDown' || event.key === 'ArrowRight';
					target = (index + (forward ? 1 : -1) + navLinks.length) % navLinks.length;
				}

				var next = navLinks[target];

				if (next) {
					activateSection(next.dataset.sectionTarget, true);
				}
			});
		});

		window.addEventListener('beforeunload', function (event) {
			if (!dirty || saving) {
				return undefined;
			}

			event.preventDefault();
			event.returnValue = strings.confirmLeave || '';
			return event.returnValue;
		});
	}

	function boot() {
		document.querySelectorAll('.mirad-app[data-mirad-panel]').forEach(initApp);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();


