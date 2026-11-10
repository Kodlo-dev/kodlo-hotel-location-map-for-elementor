/* global elementor, kodloHlmeSettingsTransfer */
(function ($) {
	'use strict';

	const maxBytes = 2 * 1024 * 1024;
	const widgetType = 'hlme_hotel_location_map';
	const forbiddenKeys = ['__proto__', 'prototype', 'constructor'];
	const bindings = ['__globals__', '__dynamic__'];
	const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);
	const owns = (object, key) => Object.prototype.hasOwnProperty.call(object, key);

	function validateTree(value, depth = 0) {
		if (depth > 20 || (typeof value === 'number' && !Number.isFinite(value))) {
			throw new Error(kodloHlmeSettingsTransfer.invalid);
		}
		if (value && typeof value === 'object') {
			Object.keys(value).forEach((key) => {
				if (forbiddenKeys.includes(key)) {
					throw new Error(kodloHlmeSettingsTransfer.invalid);
				}
				validateTree(value[key], depth + 1);
			});
		}
	}

	function dataControls(controls) {
		const result = {};
		Object.entries(controls).forEach(([name, control]) => {
			const definition = elementor.config.controls[control.type];
			if (definition && !(definition.features || []).includes('ui')) {
				result[control.name || name] = Object.assign({}, definition, control);
			}
		});
		return result;
	}

	function validateSettings(settings, controls, repeater = false) {
		if (!isObject(settings)) {
			throw new Error(kodloHlmeSettingsTransfer.invalid);
		}
		Object.entries(settings).forEach(([name, value]) => {
			if ((repeater && name === '_id') || bindings.includes(name)) {
				if (name === '_id' ? typeof value !== 'string' : !isObject(value)) {
					throw new Error(kodloHlmeSettingsTransfer.invalid);
				}
				if (bindings.includes(name)) {
					Object.entries(value).forEach(([key, reference]) => {
						if (!owns(controls, key) || typeof reference !== 'string') {
							throw new Error(kodloHlmeSettingsTransfer.invalid);
						}
					});
				}
				return;
			}
			if (!owns(controls, name)) {
				throw new Error(kodloHlmeSettingsTransfer.invalid);
			}
			const control = controls[name];
			if (control.type === 'repeater') {
				if (!Array.isArray(value)) {
					throw new Error(kodloHlmeSettingsTransfer.invalid);
				}
				const fields = dataControls(control.fields);
				const ids = new Set();
				value.forEach((row) => {
					validateSettings(row, fields, true);
					if (row._id && ids.has(row._id)) {
						throw new Error(kodloHlmeSettingsTransfer.invalid);
					}
					ids.add(row._id);
				});
				return;
			}
			validateValue(value, control.multiple ? [] : control.default);
		});
	}

	function validateValue(value, defaultValue) {
		if (isObject(defaultValue)) {
			if (!isObject(value)) {
				throw new Error(kodloHlmeSettingsTransfer.invalid);
			}
			Object.keys(defaultValue).forEach((key) => {
				if (owns(value, key)) {
					validateValue(value[key], defaultValue[key]);
				}
			});
		} else if (Array.isArray(defaultValue)) {
			if (!Array.isArray(value)) {
				throw new Error(kodloHlmeSettingsTransfer.invalid);
			}
		} else if (value === null || typeof value === 'object' || !['string', 'number', 'boolean'].includes(typeof value)) {
			throw new Error(kodloHlmeSettingsTransfer.invalid);
		}
	}

	let registered = false;

	function registerControl() {
		if (registered || !window.elementor?.modules?.controls?.Base || !window.elementor.addControlView) {
			return;
		}
		registered = true;
		elementor.addControlView('hlme_settings_transfer', elementor.modules.controls.Base.extend({
			events: function () {
				return Object.assign({}, elementor.modules.controls.Base.prototype.events, {
					'click .hlme-export-settings': 'exportSettings',
					'change .hlme-settings-file': 'selectFile',
					'click .hlme-import-settings': 'importSettings'
				});
			},

			status: function (message) {
				if (!this.isDestroyed) {
					this.$('.hlme-transfer-status').text(message);
				}
			},

			selectFile: function () {
				this.$('.hlme-import-settings').prop('disabled', !this.$('.hlme-settings-file')[0].files.length);
				this.status('');
			},

			exportSettings: function () {
				try {
					const controls = dataControls(this.container.controls);
					const current = this.container.settings.toJSON();
					const settings = {};
					Object.keys(controls).concat(bindings).forEach((key) => {
						if (owns(current, key)) {
							settings[key] = current[key];
						}
					});
					const json = JSON.stringify({
						format: 'hlme-settings', schema_version: 1, widget_type: widgetType,
						plugin_version: kodloHlmeSettingsTransfer.version, settings
					}, null, 2);
					validateTree(JSON.parse(json));
					validateSettings(JSON.parse(json).settings, controls);
					const blob = new Blob([json], { type: 'application/json' });
					if (blob.size > maxBytes) {
						throw new Error(kodloHlmeSettingsTransfer.tooLarge);
					}
					const url = URL.createObjectURL(blob);
					const link = document.createElement('a');
					link.href = url;
					link.download = 'kodlo-hotel-location-map-settings-' + new Date().toISOString().slice(0, 10) + '.json';
					document.body.appendChild(link);
					link.click();
					link.remove();
					window.setTimeout(() => URL.revokeObjectURL(url), 1000);
					this.status(kodloHlmeSettingsTransfer.exported);
				} catch (error) {
					this.status(error.message || kodloHlmeSettingsTransfer.failed);
				}
			},

			importSettings: async function () {
				const file = this.$('.hlme-settings-file')[0].files[0];
				if (!file || this.hlmeReading) {
					return;
				}
				this.hlmeReading = true;
				this.$('.hlme-import-settings').prop('disabled', true);
				try {
					if (file.size > maxBytes) {
						throw new Error(kodloHlmeSettingsTransfer.tooLarge);
					}
					const payload = JSON.parse((await file.text()).replace(/^\uFEFF/, ''));
					if (this.isDestroyed) {
						return;
					}
					validateTree(payload);
					if (!isObject(payload) || payload.format !== 'hlme-settings' || payload.schema_version !== 1 ||
						payload.widget_type !== widgetType || !isObject(payload.settings) || !Object.keys(payload.settings).length) {
						throw new Error(kodloHlmeSettingsTransfer.invalid);
					}
					validateSettings(payload.settings, dataControls(this.container.controls));
					// Clear bindings for imported fields so old global/dynamic values cannot mask them.
					const settings = payload.settings;
					bindings.forEach((key) => {
						const references = Object.assign({}, this.container.settings.get(key) || {});
						Object.keys(settings).forEach((name) => delete references[name]);
						settings[key] = Object.assign(references, settings[key] || {});
					});
					await window.$e.run('document/elements/settings', {
						container: this.container, settings, options: { external: true }
					});
					this.status(kodloHlmeSettingsTransfer.imported);
				} catch (error) {
					this.status(error instanceof SyntaxError ? kodloHlmeSettingsTransfer.invalid : error.message || kodloHlmeSettingsTransfer.failed);
				} finally {
					this.hlmeReading = false;
					if (!this.isDestroyed) {
						this.$('.hlme-import-settings').prop('disabled', false);
					}
				}
			}
		}));
	}

	$(window).on('elementor/init', registerControl);
	registerControl();
})(jQuery);
