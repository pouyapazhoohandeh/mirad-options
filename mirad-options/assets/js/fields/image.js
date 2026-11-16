(function () {
	'use strict';

	var Mirad = (window.MiradOptions = window.MiradOptions || {});
	Mirad.fields = Mirad.fields || {};

	function init(root) {
		if (root.__miradImage) {
			return root.__miradImage;
		}

		var hidden = root.querySelector('.mirad-image__value');
		var selectButton = root.querySelector('.mirad-image__select');
		var removeButton = root.querySelector('.mirad-image__remove');
		var frame = root.querySelector('.mirad-image__frame');
		var urlLabel = root.querySelector('.mirad-image__url');

		if (!hidden || !selectButton || !frame) {
			return null;
		}

		var library = root.dataset.library || 'image';
		var mediaFrame = null;

		function readValue() {
			var raw = hidden.value || '';

			if (!raw) {
				return { id: 0, url: '' };
			}

			try {
				var parsed = JSON.parse(raw);

				return {
					id: parseInt(parsed.id, 10) || 0,
					url: typeof parsed.url === 'string' ? parsed.url : ''
				};
			} catch (error) {
				return { id: 0, url: '' };
			}
		}

		function renderPreview(data) {
			frame.textContent = '';

			if (data.url) {
				var image = document.createElement('img');
				image.className = 'mirad-image__preview';
				image.src = data.url;
				image.alt = '';
				image.loading = 'lazy';
				frame.appendChild(image);
			} else {
				var placeholder = document.createElement('span');
				placeholder.className = 'mirad-image__placeholder';
				placeholder.textContent = (window.MiradOptionsData && window.MiradOptionsData.strings && window.MiradOptionsData.strings.noImage) || 'No image selected';
				frame.appendChild(placeholder);
			}

			if (urlLabel) {
				urlLabel.textContent = data.url || '';
			}

			if (removeButton) {
				removeButton.hidden = !data.url;
			}
		}

		function setValue(data, emit) {
			var clean = {
				id: parseInt(data && data.id, 10) || 0,
				url: data && typeof data.url === 'string' ? data.url : ''
			};

			hidden.value = (clean.id || clean.url) ? JSON.stringify(clean) : '';
			renderPreview(clean);

			if (emit) {
				hidden.dispatchEvent(new Event('input', { bubbles: true }));
				hidden.dispatchEvent(new Event('change', { bubbles: true }));
			}
		}

		function openFrame() {
			if (!window.wp || !window.wp.media) {
				return;
			}

			if (!mediaFrame) {
				mediaFrame = window.wp.media({
					title: (window.MiradOptionsData && window.MiradOptionsData.strings && window.MiradOptionsData.strings.selectImage) || 'Select image',
					button: { text: (window.MiradOptionsData && window.MiradOptionsData.strings && window.MiradOptionsData.strings.selectImage) || 'Select image' },
					library: { type: library },
					multiple: false
				});

				mediaFrame.on('select', function () {
					var attachment = mediaFrame.state().get('selection').first().toJSON();
					var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;

					setValue({ id: attachment.id, url: url }, true);
				});
			}

			var current = readValue();

			if (current.id) {
				var selection = mediaFrame.state().get('selection');
				selection.reset();
				selection.add(window.wp.media.attachment(current.id));
			}

			mediaFrame.open();
		}

		selectButton.addEventListener('click', function (event) {
			event.preventDefault();
			openFrame();
		});

		if (removeButton) {
			removeButton.addEventListener('click', function (event) {
				event.preventDefault();

				if (mediaFrame) {
					mediaFrame.state().get('selection').reset();
				}

				setValue({ id: 0, url: '' }, true);
			});
		}

		renderPreview(readValue());

		var api = {
			getValue: function () {
				return hidden.value;
			},
			setValue: function (data) {
				setValue(data, false);
			},
			destroy: function () {
				if (mediaFrame) {
					mediaFrame.close();
					mediaFrame = null;
				}

				delete root.__miradImage;
			}
		};

		root.__miradImage = api;

		return api;
	}

	Mirad.fields.image = {
		init: init,
		getValue: function (root) {
			var hidden = root.querySelector('.mirad-image__value');
			return hidden ? hidden.value : '';
		},
		setValue: function (root, data) {
			if (root.__miradImage) {
				root.__miradImage.setValue(data);
			}
		},
		destroy: function (root) {
			if (root.__miradImage) {
				root.__miradImage.destroy();
			}
		}
	};
})();
