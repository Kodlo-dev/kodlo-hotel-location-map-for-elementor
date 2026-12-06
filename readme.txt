=== Kodlo Hotel Location Map for Elementor ===
Contributors: kodlo
Donate link: https://github.com/Kodlo-dev/kodlo-hotel-location-map-for-elementor#donations
Tags: elementor, hotel, map, leaflet, openstreetmap
Requires at least: 6.4
Requires PHP: 8.0
Stable tag: 1.0.11
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build an Elementor hotel map with a location list, category filters, route links, and click-to-load tiles.

== Description ==

Create a guide to your hotel's surroundings. Add a hotel marker and points of interest with descriptions, categories, and travel notes. Guests can explore the list, filter by category, select a marker, or open directions from a popup.

= Features =

* One Elementor widget with editable hotel information, categories, and nearby locations.
* Synchronized list and map with category filters, marker popups, and configurable view controls.
* Responsive layouts and separate styling for the list, map, markers, popups, and buttons.
* A WordPress-rendered location list that stays readable without JavaScript.
* Click-to-load remote tiles with a local placeholder, optional session consent, and local Leaflet assets.
* CARTO Light, OpenStreetMap Standard, and custom tiles with attribution.
* Optional route links to Google Maps, OpenStreetMap, or a custom destination.
* Local JSON import and export with Elementor History support.
* German translations and WPML configuration for editable Elementor text fields and repeaters.

= Donations =

Use the address for the asset and network listed below.

* **USDT (TRC20)** `TZ6pz6UJBqjzQtVLTw4SL2WYQ9owfhAt1H`
* **USDC (Solana)** `H8tHSrYPjQM4K8S3WaXidM3mekqszUWF4LKXPsFecxvV`
* **BTC (Bitcoin)** `14hqnFoLyzNnYqf6849HK2mZqhEnLxKWRm`
* **ZEC (Zcash)** `t1JywZkZjFYwTA6roXhE2EzTAmcUruYHh1L`
* **ETH (Ethereum)** `0xaa7d6941200262354ea3eb286f8252f646f8e3af`

== Installation ==

1. Activate Elementor.
2. Upload and activate Kodlo Hotel Location Map for Elementor.
3. Add **Kodlo Hotel Location Map** from the **Kodlo** Elementor category.
4. Replace the example hotel and locations, select your tile provider, and preview before publishing.

== Frequently Asked Questions ==

= Do I need an API key? =

OpenStreetMap Standard uses public tiles without a key. For CARTO Light, add a CARTO Basemaps key under Elementor > Settings > Integrations > Kodlo Hotel Location Map: map services to remove CARTO's watermark. The key is visible in tile requests. Custom providers may have their own requirements.

= When does the map contact the tile provider? =

Privacy mode is on by default. Visitors can read the location list before choosing **Load map**. Loading the map connects to the selected tile provider. Opening a route connects to the selected route provider. Review their terms and describe those connections in your site's privacy notice.

= Does the plugin calculate distances and travel times? =

Enter distances and travel times as editorial text. The coordinates position markers and can be used in the external route links.

= Can I reuse a map on another site? =

Open **Content > Import / Export** in Elementor. Export current settings as JSON and import the file into another map widget. Use Elementor History to undo an import, and save to keep it. Review images, dynamic content, global styles, and any private provider settings when transferring a file.

== Changelog ==

= 1.0.11 =
* Added a map services section to Elementor → Settings → Integrations with a CARTO Basemaps API key field.
* Appended the stored CARTO key as the `key` parameter to CARTO Light tiles and to custom tile URLs on basemaps.cartocdn.com that do not already contain a key.
* Linked the Base map control to the Integrations settings.

= 1.0.10 =
* Matched the Import JSON button style to Export JSON.
* Registered settings transfer handlers when the editor API is ready, including scripts loaded after Elementor initialization.
* Added editor-script cache invalidation and regression coverage for early and late initialization.

= 1.0.9 =
* Added a native Import / Export section for widget settings in JSON format, including content, repeaters, styles and responsive values.
* Validated imported files before applying settings through Elementor's editor command with History support.

= 1.0.8 =
* Removed the Standard scrollbar width selector and fixed it to Auto so the pixel size, radius, and spacing controls remain active.
* Moved the privacy-placeholder text color into its own control in the Privacy placeholder Style section.

= 1.0.7 =
* Restored the Standard scrollbar width control with browser-standard Auto/Thin behavior; Auto retains the custom pixel size, radius, and spacing controls.
* Kept the new privacy-placeholder and load-map button styles cache-safe through the synchronized release version.
* Confirmed that uninstall does not delete Elementor widget data or plugin settings.

= 1.0.6 =
* Made CARTO Light the standard base map, with explicit OpenStreetMap and custom-provider choices.
* Added a customizable local blurred map placeholder, complete load-map button styling, and reliable numeric scrollbar variables for Chromium/Safari while retaining Firefox Auto/Thin support.
* Re-audited German frontend defaults and made the privacy copy provider-neutral.
* Hid dependent Elementor settings when their source feature is disabled while retaining settings still used by popups or the initial map state.
* Kept vertical map breakout outside normal document flow so the widget and sidebar retain their configured height.

= 1.0.5 =
* Expanded map breakout to one side or two adjacent sides with independent horizontal and vertical values.
* Made sidebar scrollbar controls priority-safe and added an independent location-number color control.
* Reduced the required Leaflet attribution to a compact 9 px size with subdued semi-transparent text and background.
* Changed hotel and location coordinate controls to full-width text inputs while retaining numeric runtime validation.

= 1.0.4 =
* Added map breakout, sidebar scrollbar, hotel-marker styling, and an option to hide the active-category underline.
* Removed the custom attribution element and moved attribution to Leaflet's standard bottom-left control.

= 1.0.3 =
* Added repeatable categories, German frontend defaults, popup/button/header style controls, and optional icon view controls over the map.
* Moved route links to map popups and reused existing session consent.
* Moved coordinate and long-label controls onto full-width editor rows.

= 1.0.2 =
* Prevented theme button styles from overriding map controls and location rows.
* Fixed sidebar text wrapping and adjusted the default layout.

= 1.0.1 =
* Fixed a false missing-Elementor notice caused by checking Widget_Base before Elementor initializes its widget manager.

= 1.0.0 =
* Initial release.
