=== Interactive Map Manager ===
Tags: map, leaflet, openstreetmap, ACF, regions, map-points, geocoding
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later

A WordPress plugin for interactive maps with Map Points, Regions, location search, polygon editing, custom colours, popups, cards, and automatic single-page map focus.

== Features ==

* Registers Map Point and Region post types if they are not already registered by another plugin.
* Reuses existing ACF fields and adds any missing fields locally when ACF is active.
* Includes native editor fields if ACF is not active.
* Map Point location search: enter a place/address, click Find Coordinates, choose a result, and populate latitude/longitude.
* Map Point coordinate picker: drag the marker or click the map to fine-tune coordinates.
* Region polygon editor using Leaflet.draw and GeoJSON.
* ACF colour pickers for individual points and regions.
* Public REST endpoints: /wp-json/interactive-map-manager/v1/map-data and the legacy /wp-json/interactive-map-manager/v1/map-data.
* Responsive, clickable Map Point cards below the map.
* Generic shortcode: [interactive_map_manager].
* Backward-compatible shortcode: [interactive_map_manager].
* Region single pages automatically zoom to their Region when the map shortcode is present.
* Map Point single pages automatically zoom to their Map Point when the map shortcode is present.
* Resource-like pages can select a Map Point to focus on using the Map Focus editor panel.
* Optional automatic shortcode insertion for selected singular post types.
* Uses Leaflet and OpenStreetMap; no Google Maps API key is required.

== Installation ==

1. Back up your WordPress site and database.
2. Upload the ZIP from Plugins > Add New Plugin > Upload Plugin.
3. Activate Interactive Map Manager.
4. Existing CPT registrations are retained. If map-point or region do not already exist, the plugin registers them.
5. If ACF is active, the plugin reuses fields with the expected names and adds only missing fields. Existing values are stored in the same post-meta keys.
6. Place [interactive_map_manager] in the Beaver Builder, Elementor, Gutenberg, or Themer template/page where the map should appear. Existing [interactive_map_manager] shortcodes continue to work.
7. For a Resource-like post, select a Map Point in the Map Focus panel.
8. Configure optional automatic map insertion at Settings > Interactive Map Manager.

== Expected ACF field names ==

Map Point:
* map_location
* map_latitude
* map_longitude
* map_link
* map_popup
* map_show
* point_colour

Region:
* map_polygon
* region_colour

The plugin does not overwrite existing ACF field groups. It only creates local ACF fields for names that are not already registered.

== Shortcode examples ==

[interactive_map_manager]
[interactive_map_manager height="550"]
[interactive_map_manager height="650" open_popup="1"]
[interactive_map_manager focus_point="5322"]
[interactive_map_manager show_cards="0"]

Legacy shortcode examples remain supported:

[interactive_map_manager]
[interactive_map_manager height="550"]

== Location search service ==

The default location finder uses the public OpenStreetMap Nominatim search endpoint. Searches are only sent after a user clicks Find Coordinates (no autocomplete). Results are cached and requests are rate-limited. Configure an alternative Nominatim-compatible endpoint at Settings > Interactive Map Manager if needed.

The public Nominatim service has a usage policy. It requires an identifiable User-Agent/Referer, attribution, caching, and a maximum of one request per second; autocomplete is not permitted. Check the current policy before production use:
https://operations.osmfoundation.org/policies/nominatim/

== Compatibility notes ==

To preserve existing sites, the plugin retains its original internal metadata keys, field keys, option names, AJAX action names, CSS/JS identifiers, and the legacy REST route and shortcode. New installations can use the generic shortcode and REST route shown above.

== Important ==

* Place the [interactive_map_manager] shortcode in the relevant page or Themer/Beaver Builder template. The plugin cannot display a map on a page unless the shortcode is rendered or automatic insertion is enabled.
* The REST API exposes published points with Map Show enabled and valid numeric latitude/longitude values, plus published regions with valid GeoJSON polygons.
* For Resource auto-zoom, select a Map Point in the Resource-like post's Map Focus panel.
* Test on staging before enabling on the live website.

== Changelog ==

= 1.0.1 =
* Renamed the plugin to Interactive Map Manager.
* Added the generic [interactive_map_manager] shortcode and REST API namespace while retaining the legacy Interactive Map Manager shortcode and endpoint for compatibility.
* Updated admin labels and setup documentation.

= 1.0.0 =
* Initial packaged release.
