# Interactive Map Manager (WordPress Plugin)

A custom, lightweight WordPress plugin for building interactive **Leaflet.js & OpenStreetMap** regional maps with custom location pins, GeoJSON polygon regions, built-in Nominatim geocoding search, ACF integration (plus native meta-box fallback), REST API endpoints, and responsive location cards.

## Key Features

- **Custom Post Types (`map-point` & `region`):** Automatically registers structured post types for map markers and geographic polygons while remaining compatible with existing CPT UI setups.
- **Interactive Admin Coordinate Picker & Geocoder:** Search addresses directly inside the WordPress editor via OpenStreetMap Nominatim (with transient caching & rate-limit protection) or drag/click on a live Leaflet map to set exact latitude and longitude.
- **Visual Region Polygon Editor:** Integrated `Leaflet.draw` tools in the admin editor to draw, edit, and export GeoJSON boundary polygons with custom region colors.
- **Dual Field Architecture (ACF + Native Fallback):** Automatically detects Advanced Custom Fields (ACF) and registers missing fields programmatically, or falls back seamlessly to native WordPress meta boxes if ACF is inactive.
- **Public REST API Endpoint:** Exposes structured map points and polygon data at `/wp-json/interactive-map-manager/v1/map-data`.
- **Smart Single-Page Auto-Zoom:** Automatically focuses and zooms into the corresponding region or point when rendered on single region, map-point, or linked resource pages.
- **Responsive Location Cards & Popups:** Renders customizable marker colors, rich HTML popups, and a responsive CSS Grid card directory below the map canvas.

## Tech Stack

- **Backend:** PHP 7.4+, WordPress Plugin API, Custom Post Types, WordPress REST API, WordPress Transients API
- **Frontend:** Vanilla JavaScript (ES6+), Leaflet.js (`1.9.4`), Leaflet.draw (`1.0.4`), CSS3 Grid & Flexbox
- **Integrations:** Advanced Custom Fields (ACF), OpenStreetMap Tiles & Nominatim Geocoding API

## Installation & Usage

1. Upload the `wp-interactive-map-manager` folder to `/wp-content/plugins/` (or upload the `.zip` via **Plugins -> Add New -> Upload Plugin**).
2. Activate **Interactive Map Manager** in the WordPress admin dashboard.
3. Add **Regions** (draw polygons or paste GeoJSON) and **Map Points** (search location or drag marker on the map).
4. Embed the map anywhere using the shortcode:
   ```text
   [interactive_map_manager]
   ```
   Optional height attribute:
   ```text
   [interactive_map_manager height="550"]
   ```

## Folder Structure

```text
wp-interactive-map-manager/
├── interactive-map-manager.php   # Core plugin logic, CPTs, ACF/meta-box handlers, REST API & AJAX geocoder
├── assets/
│   ├── css/
│   │   ├── admin.css             # Admin meta-box & map editor styles
│   │   └── frontend.css          # Map canvas, custom tooltips, popups & responsive card grid
│   └── js/
│       ├── admin.js              # Admin coordinate picker, Nominatim search & Leaflet.draw polygon editor
│       └── frontend.js           # Frontend Leaflet rendering, auto-zoom & dynamic card generation
├── readme.txt                    # WordPress plugin directory readme
└── README.md                     # GitHub documentation
```

## Author

**Prachi Jha** — WordPress & Front-End Developer  
GitHub: [@Erprachi](https://github.com/Erprachi)
