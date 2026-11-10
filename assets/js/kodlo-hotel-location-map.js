(function () {
	'use strict';

	var SESSION_KEY = 'hlme_map_consent_v1';

	function escapeHtml(value) {
		return String(value).replace(/[&<>'"]/g, function (character) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[character];
		});
	}

	function channel(value) {
		var normalized = value / 255;
		return normalized <= 0.04045 ? normalized / 12.92 : Math.pow((normalized + 0.055) / 1.055, 2.4);
	}

	function automaticTextColor(background) {
		var color = String(background || '').trim();
		var red;
		var green;
		var blue;
		var hex = color.replace('#', '');
		if (/^[0-9a-f]{3}$/i.test(hex)) {
			hex = hex.split('').map(function (character) { return character + character; }).join('');
		}
		if (/^[0-9a-f]{6}$/i.test(hex)) {
			red = parseInt(hex.slice(0, 2), 16);
			green = parseInt(hex.slice(2, 4), 16);
			blue = parseInt(hex.slice(4, 6), 16);
		} else {
			var rgb = color.match(/^rgba?\(\s*(\d+)\D+(\d+)\D+(\d+)/i);
			if (!rgb) {
				return '#000000';
			}
			red = Number(rgb[1]);
			green = Number(rgb[2]);
			blue = Number(rgb[3]);
		}
		if ([red, green, blue].some(function (component) { return component < 0 || component > 255; })) {
			return '#000000';
		}
		var luminance = 0.2126 * channel(red) + 0.7152 * channel(green) + 0.0722 * channel(blue);
		var blackContrast = (luminance + 0.05) / 0.05;
		var whiteContrast = 1.05 / (luminance + 0.05);
		return blackContrast >= whiteContrast ? '#000000' : '#ffffff';
	}

	function resolvedCustomPropertyColor(root, propertyName, fallback) {
		var probe = document.createElement('span');
		probe.style.color = 'var(' + propertyName + ')';
		probe.hidden = true;
		root.appendChild(probe);
		var resolved = window.getComputedStyle(probe).color;
		probe.remove();
		return resolved || fallback;
	}

	function sessionConsentGranted() {
		try {
			return window.sessionStorage.getItem(SESSION_KEY) === 'granted';
		} catch (error) {
			return false;
		}
	}

	function rememberSessionConsent() {
		try {
			window.sessionStorage.setItem(SESSION_KEY, 'granted');
		} catch (error) {
			// Storage can be unavailable in privacy-focused browser modes.
		}
	}

	function initWidget(root) {
		if (!root || root.dataset.hlmeInitialized === 'true') {
			return;
		}

		var config;
		try {
			config = JSON.parse(root.getAttribute('data-hlme-config') || '{}');
		} catch (error) {
			return;
		}

		root.dataset.hlmeInitialized = 'true';
		root.querySelectorAll('.hlme-enhancement').forEach(function (element) {
			element.hidden = false;
		});

		var mapElement = root.querySelector('.hlme-map');
		var loadingElement = root.querySelector('.hlme-map-loading');
		var errorElement = root.querySelector('.hlme-map-error');
		var privacyGate = root.querySelector('.hlme-privacy-gate');
		var loadButton = root.querySelector('.hlme-load-map-button');
		var liveRegion = root.querySelector('.hlme-live-region');
		var filterButtons = Array.prototype.slice.call(root.querySelectorAll('.hlme-filter-button'));
		var viewButtons = Array.prototype.slice.call(root.querySelectorAll('.hlme-view-button'));
		var rows = Array.prototype.slice.call(root.querySelectorAll('.hlme-location-row'));
		var map = null;
		var markers = {};
		var activeIndex = null;
		var currentCategory = config.defaultCategory || 'all';
		var currentView = config.defaultView === 'whole_city' ? 'whole_city' : 'center';
		var reduceMotion = Boolean(config.reducedMotion && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

		root.style.setProperty('--hlme-marker-text', config.markerTextMode === 'custom' ? config.markerTextColor : automaticTextColor(resolvedCustomPropertyColor(root, '--hlme-accent-dark', config.accentColor)));

		function visibleLocations() {
			return (config.locations || []).filter(function (location) {
				return currentCategory === 'all' || location.category === currentCategory;
			});
		}

		function announceCount() {
			if (liveRegion) {
				liveRegion.textContent = String(config.resultsText || '{count} locations shown.').replace('{count}', String(visibleLocations().length));
			}
		}

		function setMarkerActive(index, active) {
			var marker = markers[index];
			var markerElement = marker && marker.getElement ? marker.getElement() : null;
			if (markerElement) {
				markerElement.classList.toggle('is-active', active);
				marker.setZIndexOffset(active ? 600 : 0);
			}
		}

		function activate(index, fromList) {
			if (activeIndex !== null && activeIndex !== index) {
				setMarkerActive(activeIndex, false);
				var oldRow = root.querySelector('[data-location-index="' + activeIndex + '"]');
				if (oldRow) {
					oldRow.classList.remove('is-active');
					var oldButton = oldRow.querySelector('.hlme-location-select');
					if (oldButton) {
						oldButton.setAttribute('aria-pressed', 'false');
					}
				}
			}
			activeIndex = index;
			setMarkerActive(index, true);
			var row = root.querySelector('[data-location-index="' + index + '"]');
			if (row) {
				row.classList.add('is-active');
				var rowButton = row.querySelector('.hlme-location-select');
				if (rowButton) {
					rowButton.setAttribute('aria-pressed', 'true');
				}
				if (!fromList) {
					row.scrollIntoView({ block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
				}
			}
			if (fromList && map && markers[index]) {
				map.flyTo(markers[index].getLatLng(), Math.max(map.getZoom(), 16), { animate: !reduceMotion, duration: reduceMotion ? 0 : 0.6 });
				markers[index].openPopup();
			}
		}

		function popupContent(location) {
			var wrapper = document.createElement('div');
			wrapper.className = 'hlme-popup-content';
			var title = document.createElement('strong');
			title.className = 'hlme-popup-title';
			title.textContent = location.name;
			wrapper.appendChild(title);
			var meta = document.createElement('p');
			meta.className = 'hlme-popup-meta';
			meta.textContent = [location.primary, location.secondary].filter(Boolean).join(' · ');
			wrapper.appendChild(meta);
			if (location.route_url) {
				var route = document.createElement('a');
				route.className = 'hlme-popup-route';
				route.href = location.route_url;
				route.target = '_blank';
				route.rel = 'noopener noreferrer';
				route.textContent = config.routeLabel;
				wrapper.appendChild(route);
			}
			return wrapper;
		}

		function hotelPopupContent() {
			var wrapper = document.createElement('div');
			wrapper.className = 'hlme-popup-content';
			var title = document.createElement('strong');
			title.className = 'hlme-popup-title';
			title.textContent = config.hotel.name;
			wrapper.appendChild(title);
			if (config.hotel.address) {
				var address = document.createElement('p');
				address.className = 'hlme-popup-meta';
				address.textContent = config.hotel.address;
				wrapper.appendChild(address);
			}
			return wrapper;
		}

		function markerIcon(location) {
			return window.L.divIcon({
				className: 'hlme-poi-marker-wrap',
				iconSize: [32, 32],
				iconAnchor: [16, 16],
				popupAnchor: [0, -18],
				html: '<span class="hlme-poi-marker">' + escapeHtml(location.index) + '</span>'
			});
		}

		function updateBounds() {
			if (!map || !window.L) {
				return;
			}
			var locations = visibleLocations();
			if (currentView === 'center') {
				var nearLocations = locations.filter(function (location) { return location.near; });
				if (nearLocations.length < 2) {
					nearLocations = locations.filter(function (location) { return location.travel_mode !== 'transit'; });
				}
				if (nearLocations.length) {
					locations = nearLocations;
				}
			}
			var points = locations.map(function (location) { return [location.lat, location.lng]; });
			points.push([config.hotel.lat, config.hotel.lng]);
			map.fitBounds(window.L.latLngBounds(points), {
				animate: !reduceMotion,
				padding: [config.padding, config.padding],
				maxZoom: currentView === 'center' ? config.centerMaxZoom : config.wholeCityMaxZoom
			});
		}

		function applyFilter(category) {
			currentCategory = category;
			filterButtons.forEach(function (button) {
				button.setAttribute('aria-pressed', String(button.dataset.category === category));
			});
			(config.locations || []).forEach(function (location) {
				var show = category === 'all' || location.category === category;
				var row = root.querySelector('[data-location-index="' + location.index + '"]');
				if (row) {
					row.hidden = !show;
				}
				if (map && markers[location.index]) {
					if (show && !map.hasLayer(markers[location.index])) {
						markers[location.index].addTo(map);
					} else if (!show && map.hasLayer(markers[location.index])) {
						map.removeLayer(markers[location.index]);
					}
				}
			});
			if (activeIndex !== null) {
				var activeRow = root.querySelector('[data-location-index="' + activeIndex + '"]');
				if (activeRow && activeRow.hidden) {
					activeRow.classList.remove('is-active');
					var activeButton = activeRow.querySelector('.hlme-location-select');
					if (activeButton) {
						activeButton.setAttribute('aria-pressed', 'false');
					}
					setMarkerActive(activeIndex, false);
					activeIndex = null;
				}
			}
			updateBounds();
			announceCount();
		}

		function setView(view) {
			currentView = view;
			viewButtons.forEach(function (button) {
				button.setAttribute('aria-pressed', String(button.dataset.view === view));
			});
			updateBounds();
		}

		function showMapError() {
			if (errorElement) {
				errorElement.hidden = false;
				errorElement.textContent = config.mapUnavailable;
			}
			if (loadingElement) {
				loadingElement.hidden = true;
			}
		}

		function initializeMap() {
			if (map || !mapElement) {
				return;
			}
			if (privacyGate) {
				privacyGate.hidden = true;
			}
			if (!window.L || !config.tileUrl) {
				showMapError();
				return;
			}
			mapElement.removeAttribute('aria-hidden');
			map = window.L.map(mapElement, {
				scrollWheelZoom: config.scrollWheelZoom === 'always',
				dragging: config.dragging,
				keyboard: config.keyboard,
				zoomControl: config.zoomControl,
				attributionControl: false
			});
			var bottomRightControlCorner = mapElement.querySelector('.leaflet-bottom.leaflet-right');
			if (bottomRightControlCorner) {
				bottomRightControlCorner.remove();
			}
			if (config.attribution && window.L.control && typeof window.L.control.attribution === 'function') {
				map.attributionControl = window.L.control.attribution({ position: 'bottomleft', prefix: false }).addTo(map);
			}

			var tileLayer = window.L.tileLayer(config.tileUrl, {
				minZoom: config.minZoom,
				maxZoom: config.maxZoom,
				subdomains: config.tileSubdomains || 'abc',
				attribution: config.attribution || ''
			});
			tileLayer.on('tileerror', showMapError);
			tileLayer.on('load', function () {
				if (loadingElement) {
					loadingElement.hidden = true;
				}
			});
			tileLayer.addTo(map);

			var hotelMarkerSize = Math.max(12, Math.min(80, Number(config.hotelMarkerSize) || 16));
			var hotelIcon = window.L.divIcon({
				className: 'hlme-hotel-marker-wrap',
				iconSize: [hotelMarkerSize, hotelMarkerSize],
				iconAnchor: [hotelMarkerSize / 2, hotelMarkerSize / 2],
				popupAnchor: [0, -(hotelMarkerSize / 2 + 4)],
				html: '<span class="hlme-hotel-marker-dot"></span><span class="hlme-hotel-marker-label">' + escapeHtml(config.hotel.label) + '</span>'
			});
			window.L.marker([config.hotel.lat, config.hotel.lng], { icon: hotelIcon, zIndexOffset: 1000, keyboard: config.keyboard, title: config.hotel.name })
				.addTo(map)
				.bindPopup(hotelPopupContent());

			(config.locations || []).forEach(function (location) {
				var marker = window.L.marker([location.lat, location.lng], {
					icon: markerIcon(location),
					title: location.name,
					keyboard: config.keyboard,
					riseOnHover: true
				}).bindPopup(popupContent(location));
				marker.on('click', function () { activate(location.index, false); });
				marker.on('mouseover', function () { setMarkerActive(location.index, true); });
				marker.on('mouseout', function () { if (activeIndex !== location.index) { setMarkerActive(location.index, false); } });
				markers[location.index] = marker;
			});

			if (config.scrollWheelZoom === 'after_interaction') {
				map.getContainer().addEventListener('focusin', function () { map.scrollWheelZoom.enable(); }, { once: true });
				map.getContainer().addEventListener('pointerdown', function () { map.scrollWheelZoom.enable(); }, { once: true });
			}

			applyFilter(currentCategory);
			setView(currentView);
			window.setTimeout(function () {
				map.invalidateSize();
				updateBounds();
			}, 0);
		}

		filterButtons.forEach(function (button) {
			button.addEventListener('click', function () { applyFilter(button.dataset.category); });
		});
		viewButtons.forEach(function (button) {
			button.addEventListener('click', function () { setView(button.dataset.view); });
		});
		rows.forEach(function (row) {
			var index = Number(row.dataset.locationIndex);
			var select = row.querySelector('.hlme-location-select');
			if (!select) {
				return;
			}
			select.addEventListener('click', function () { activate(index, true); });
			select.addEventListener('mouseenter', function () { setMarkerActive(index, true); });
			select.addEventListener('mouseleave', function () { if (activeIndex !== index) { setMarkerActive(index, false); } });
			select.addEventListener('focus', function () { setMarkerActive(index, true); });
			select.addEventListener('blur', function () { if (activeIndex !== index) { setMarkerActive(index, false); } });
		});

		applyFilter(currentCategory);

		if (loadButton) {
			loadButton.addEventListener('click', function () {
				if (config.rememberSession) {
					rememberSessionConsent();
				}
				initializeMap();
			});
		}

		function scheduleMapInitialization() {
			if (config.lazy && 'IntersectionObserver' in window) {
				var observer = new IntersectionObserver(function (entries) {
					if (entries.some(function (entry) { return entry.isIntersecting; })) {
						observer.disconnect();
						initializeMap();
					}
				}, { rootMargin: '200px 0px' });
				observer.observe(root);
			} else {
				initializeMap();
			}
		}

		if (config.privacy) {
			if (sessionConsentGranted()) {
				if (privacyGate) {
					privacyGate.hidden = true;
				}
				scheduleMapInitialization();
			}
			return;
		}

		scheduleMapInitialization();
	}

	function initWithin(scope) {
		var root = scope && scope.matches && scope.matches('.hlme-widget') ? scope : null;
		if (root) {
			initWidget(root);
		}
		(scope || document).querySelectorAll('.hlme-widget').forEach(initWidget);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initWithin(document); });
	} else {
		initWithin(document);
	}

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/hlme_hotel_location_map.default', function ($scope) {
				initWithin($scope && $scope[0] ? $scope[0] : $scope);
			});
		}
	});
}());
