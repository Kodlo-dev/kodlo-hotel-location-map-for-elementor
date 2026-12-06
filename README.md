# Kodlo Hotel Location Map for Elementor

Put the hotel, nearby places, and directions in one Elementor widget. Visitors can read the location list before loading the interactive map. Once the map is active, the list and markers work together.

This plugin is distributed through GitHub. [Kodlo](https://kodlo.dev/)

## A useful location guide before and after the map loads

- **Build your own location guide.** Set the hotel coordinates and add categorized points of interest in Elementor. Configure labels, markers, list styling, and map layout for your property.
- **Connect the map and list.** List interactions can focus a location on the map. Marker popups can link to an external route provider using the saved coordinates.
- **Load remote tiles after a click.** Privacy mode can display a local placeholder until the visitor chooses to load the map. The location list remains visible without map tiles or JavaScript.
- **Choose a tile provider.** Use CARTO Light, OpenStreetMap Standard, or a custom tile URL. A CARTO Basemaps key can be configured when your plan or setup requires it.
- **Reuse widget settings.** Export widget content, repeater fields, styles, and responsive values as JSON and import them in another Elementor widget. Review site-specific image and dynamic references after transfer.
- **Support keyboard and motion preferences.** The widget uses native controls, visible focus, live announcements, and reduced-motion handling.

## Requirements

WordPress 6.4 or later, PHP 8.0 or later, and active Elementor. The widget works without Elementor Pro.

## Installation

1. On the repository page, select **Code → Download ZIP** and extract the archive.
2. Rename the extracted folder to `kodlo-hotel-location-map-for-elementor`. Upload that folder to `wp-content/plugins/` so `kodlo-hotel-location-map-for-elementor.php` sits directly inside it.
3. In WordPress, go to **Plugins → Installed Plugins** and activate **Kodlo Hotel Location Map for Elementor**.
4. Add **Kodlo Hotel Location Map** from the **Kodlo** category in Elementor. Replace the example hotel, coordinates, and locations with your property's information.
5. Choose the tile and route providers, then review the placeholder, attribution, privacy copy, and layouts at different widths.

When upgrading from the earlier **Hotel Location Map for Elementor** package, deactivate the earlier package before activating this one. The existing Elementor widget identifier and CARTO setting carry over.

## Frequently asked questions

### Can visitors see the location list before accepting the map?

Yes. The list is rendered by WordPress and remains available if the map is waiting for a click, tiles fail to load, or JavaScript is disabled.

### Does it need a Google Maps key?

The widget uses Leaflet and compatible map tiles. Configure any key required by your tile provider. For CARTO Light, set the key under **Elementor → Settings → Integrations → Kodlo Hotel Location Map: map services**. The browser sends that key with tile requests.

### Are settings portable between sites?

The widget can import its own JSON settings. Check referenced images, dynamic content, and global styles on the destination site.

## Privacy and external services

Leaflet is bundled locally. Your selected tile provider receives browser requests when the map loads. External route links take visitors to the selected provider. Set appropriate provider attribution and describe these services in your privacy information.

## Support and security

Use [GitHub Issues](https://github.com/Kodlo-dev/kodlo-hotel-location-map-for-elementor/issues) for reproducible bugs and feature requests.

Report suspected vulnerabilities privately through the contact option on [Kodlo.dev](https://kodlo.dev/). Include the affected version and reproduction steps with sensitive data removed.

## Donations

- **USDT (TRON (TRC20))** `TZ6pz6UJBqjzQtVLTw4SL2WYQ9owfhAt1H`
- **USDC (Solana)** `H8tHSrYPjQM4K8S3WaXidM3mekqszUWF4LKXPsFecxvV`
- **BTC (Bitcoin)** `14hqnFoLyzNnYqf6849HK2mZqhEnLxKWRm`
- **ZEC (Zcash)** `t1JywZkZjFYwTA6roXhE2EzTAmcUruYHh1L`
- **ETH (Ethereum)** `0xaa7d6941200262354ea3eb286f8252f646f8e3af`

Use the network listed for each asset.

## License

GPL-2.0-or-later. The bundled Leaflet 1.9.4 files carry their [BSD 2-Clause license](assets/vendor/leaflet/LICENSE).
