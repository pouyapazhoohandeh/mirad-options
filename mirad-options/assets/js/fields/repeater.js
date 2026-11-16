(function () {
	'use strict';

	var Mirad = (window.MiradOptions = window.MiradOptions || {});
	Mirad.fields = Mirad.fields || {};

	function randomKey() {
		var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
		var key = '';

		for (var i = 0; i < 10; i += 1) {
			key += chars.charAt(Math.floor(Math.random() * chars.length));
		}

		return key;
	}

	function getRowAfter(container, y) {
		var rows = Array.prototype.slice.call(container.querySelectorAll('[data-repeater-row]:not(.is-dragging)'));

		return rows.reduce(function (closest, row) {
			var box = row.getBoundingClientRect();
			var offset = y - box.top - box.height / 2;

			if (offset < 0 && offset > closest.offset) {
				return { offset: offset, element: row };
			}

			return closest;
		}, { offset: Number.NEGATIVE_INFINITY, element: null }).element;
	}

	function init(root) {
		if (root.__miradRepeater) {
			return root.__miradRepeater;
		}

		var rows = root.querySelector('[data-repeater-rows]');
		var template = root.querySelector('template.mirad-repeater__template');
		var addButton = root.querySelector('[data-repeater-add]');
		var max = parseInt(root.dataset.max, 10) || 50;
		var sortable = root.dataset.sortable === '1';
		var collapsed = root.dataset.collapsed === '1';
		var titleField = root.dataset.titleField || '';
		var nextIndex = parseInt(root.dataset.nextIndex, 10) || 0;
		var dragging = null;
		var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
		var signal = controller ? controller.signal : undefined;

		if (!rows || !template || !addButton) {
			return null;
		}

		function rowCount() {
			return rows.querySelectorAll('[data-repeater-row]').length;
		}

		function updateAddState() {
			addButton.disabled = rowCount() >= max;
		}

		function emitChange() {
			rows.dispatchEvent(new Event('change', { bubbles: true }));
		}

		function syncTitle(row) {
			if (!titleField) {
				return;
			}

			var target = row.querySelector('[data-field-id="' + titleField + '"] input, [data-field-id="' + titleField + '"] textarea, [data-field-id="' + titleField + '"] select');
			var label = row.querySelector('.mirad-repeater__row-title');

			if (!label) {
				return;
			}

			if (target && String(target.value || '').trim() !== '') {
				label.textContent = String(target.value).trim();
			}
		}

		function allRows() {
			return Array.prototype.slice.call(rows.querySelectorAll('[data-repeater-row]'));
		}

		function addRow() {
			if (rowCount() >= max) {
				return null;
			}

			var index = String(nextIndex);
			nextIndex += 1;
			root.dataset.nextIndex = String(nextIndex);

			var wrapper = document.createElement('div');
			wrapper.innerHTML = template.innerHTML.replace(/__i__/g, index).trim();

			var row = wrapper.firstElementChild;

			if (!row) {
				return null;
			}

			if (collapsed) {
				row.classList.add('is-collapsed');
			}

			if (sortable) {
				row.draggable = true;
			}

			var keyInput = row.querySelector('.mirad-repeater__key');

			if (keyInput && !keyInput.value) {
				keyInput.value = randomKey();
			}

			rows.appendChild(row);

			if (Mirad.initFields) {
				Mirad.initFields(row);
			}

			syncTitle(row);
			updateAddState();
			emitChange();

			var focusable = row.querySelector('input:not([type="hidden"]), select, textarea');

			if (focusable) {
				focusable.focus();
			}

			return row;
		}

		addButton.addEventListener('click', function (event) {
			event.preventDefault();
			addRow();
		}, signal ? { signal: signal } : false);

		rows.addEventListener('click', function (event) {
			var row = event.target.closest('[data-repeater-row]');

			if (!row) {
				return;
			}

			if (event.target.closest('[data-repeater-remove]')) {
				event.preventDefault();
				row.remove();
				updateAddState();
				emitChange();
				return;
			}

			if (event.target.closest('[data-repeater-toggle]')) {
				event.preventDefault();
				row.classList.toggle('is-collapsed');
			}
		}, signal ? { signal: signal } : false);

		rows.addEventListener('input', function (event) {
			var row = event.target.closest('[data-repeater-row]');

			if (row) {
				syncTitle(row);
			}
		}, signal ? { signal: signal } : false);

		if (sortable) {
			rows.addEventListener('pointerdown', function (event) {
				var handle = event.target.closest('[data-repeater-drag]');
				var row = event.target.closest('[data-repeater-row]');

				if (handle && row) {
					row.dataset.dragArmed = '1';
				}
			}, signal ? { signal: signal } : false);

			document.addEventListener('pointerup', function () {
				allRows().forEach(function (row) {
					delete row.dataset.dragArmed;
				});
			}, signal ? { signal: signal } : false);

			rows.addEventListener('dragstart', function (event) {
				var row = event.target.closest('[data-repeater-row]');

				if (!row || row.dataset.dragArmed !== '1') {
					event.preventDefault();
					return;
				}

				dragging = row;
				row.classList.add('is-dragging');

				if (event.dataTransfer) {
					event.dataTransfer.effectAllowed = 'move';
					event.dataTransfer.setData('text/plain', '');
				}
			}, signal ? { signal: signal } : false);

			rows.addEventListener('dragend', function () {
				if (dragging) {
					dragging.classList.remove('is-dragging');
					dragging = null;
					emitChange();
				}
			}, signal ? { signal: signal } : false);

			rows.addEventListener('dragover', function (event) {
				if (!dragging) {
					return;
				}

				event.preventDefault();
				var after = getRowAfter(rows, event.clientY);

				if (after) {
					rows.insertBefore(dragging, after);
				} else {
					rows.appendChild(dragging);
				}
			}, signal ? { signal: signal } : false);

			rows.querySelectorAll('[data-repeater-row]').forEach(function (row) {
				row.draggable = true;
			});
		}

		allRows().forEach(function (row) {
			if (sortable) {
				row.draggable = true;
			}

			if (collapsed) {
				row.classList.add('is-collapsed');
			}

			syncTitle(row);
		});

		updateAddState();

		var api = {
			addRow: addRow,
			destroy: function () {
				if (controller) {
					controller.abort();
				}

				delete root.__miradRepeater;
			}
		};

		root.__miradRepeater = api;

		return api;
	}

	Mirad.fields.repeater = {
		init: init,
		getValue: function (root) {
			return Array.prototype.slice.call(root.querySelectorAll('[data-repeater-row]')).map(function (row) {
				var value = {};

				row.querySelectorAll('input, select, textarea').forEach(function (field) {
					if (!field.name) {
						return;
					}

					var match = field.name.match(/\[([^\]]+)\]$/);

					if (match) {
						value[match[1]] = field.type === 'checkbox' ? field.checked : field.value;
					}
				});

				return value;
			});
		},
		setValue: function () {},
		destroy: function (root) {
			if (root.__miradRepeater) {
				root.__miradRepeater.destroy();
			}
		}
	};
})();
