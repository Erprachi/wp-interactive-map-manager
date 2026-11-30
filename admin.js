(function ($) {
    'use strict';

    function getField(name, fallbackId) {
        var $field = $('.acf-field[data-name="' + name + '"]').first();
        if ($field.length) return $field.find('input, textarea, select').first();
        return fallbackId ? $('#' + fallbackId) : $();
    }

    function setValue($field, value) {
        if (!$field || !$field.length) return;
        $field.val(value).trigger('input').trigger('change');
    }

    function initMapPointAdmin() {
        var $location = getField('map_location', 'imm_map_location');
        var $lat = getField('map_latitude', 'imm_map_latitude');
        var $lng = getField('map_longitude', 'imm_map_longitude');
        if (!$location.length || !$lat.length || !$lng.length) return;
        var $host = $('.acf-field[data-name="map_location"]').first();
        if (!$host.length) $host = $('#imm_map_location').closest('.imm-admin-fields');
        if (!$host.length || $host.data('imm-location-ready')) return;
        $host.data('imm-location-ready', true);

        var $controls = $('<div class="imm-admin-search-row"><button type="button" class="button button-primary" id="imm-find-coordinates">' + IMMMapAdmin.strings.find + '</button><span class="imm-admin-search-note">Enter a place/address and search. No automatic autocomplete is used.</span></div><div id="imm-location-results" class="imm-location-results"></div><div id="imm-location-status" class="imm-location-status"></div><div id="imm-point-picker-map" class="imm-admin-map"></div><p class="description">You can drag the marker or click the map to fine-tune coordinates. © OpenStreetMap contributors.</p>');
        $host.append($controls);

        var $searchButton = $('#imm-find-coordinates');
        var $results = $('#imm-location-results');
        var $status = $('#imm-location-status');
        var map = null;
        var marker = null;

        function updateCoordinates(lat, lng) {
            setValue($lat, Number(lat).toFixed(6));
            setValue($lng, Number(lng).toFixed(6));
        }

        function showMap(lat, lng) {
            var mapEl = document.getElementById('imm-point-picker-map');
            if (!mapEl || typeof L === 'undefined') return;
            if (!map) {
                map = L.map(mapEl).setView([lat, lng], 10);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);
                map.on('click', function (event) {
                    updateCoordinates(event.latlng.lat, event.latlng.lng);
                    putMarker(event.latlng.lat, event.latlng.lng);
                    $status.removeClass('error loading').addClass('success').text('Coordinates updated from map.');
                });
            }
            map.setView([lat, lng], Math.max(map.getZoom(), 10));
            putMarker(lat, lng);
            window.setTimeout(function () { map.invalidateSize(); }, 100);
        }

        function putMarker(lat, lng) {
            if (!map) return;
            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function () {
                    var pos = marker.getLatLng();
                    updateCoordinates(pos.lat, pos.lng);
                    $status.removeClass('error loading').addClass('success').text('Coordinates updated from marker.');
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
        }

        function status(text, type) {
            $status.removeClass('success error loading').addClass(type || '').text(text || '');
        }

        $searchButton.on('click', function () {
            var query = $.trim($location.val() || '');
            if (query.length < 3) {
                status('Enter at least 3 characters.', 'error');
                return;
            }
            $searchButton.prop('disabled', true).text(IMMMapAdmin.strings.searching);
            status(IMMMapAdmin.strings.searching, 'loading');
            $results.empty().hide();

            $.post(IMMMapAdmin.ajaxUrl, {
                action: 'imm_map_geocode',
                nonce: IMMMapAdmin.nonce,
                post_id: IMMMapAdmin.postId,
                query: query
            })
            .done(function (response) {
                if (!response || !response.success || !response.data || !response.data.length) {
                    status(response && response.data && response.data.message ? response.data.message : IMMMapAdmin.strings.noResults, 'error');
                    return;
                }
                response.data.forEach(function (result) {
                    var $row = $('<div class="imm-location-result"></div>');
                    var $name = $('<span class="imm-location-result-name"></span>').text(result.display_name);
                    var $choose = $('<button type="button" class="button button-secondary"></button>').text(IMMMapAdmin.strings.choose);
                    $choose.on('click', function () {
                        setValue($location, result.display_name);
                        updateCoordinates(result.lat, result.lng);
                        $results.hide().empty();
                        status(IMMMapAdmin.strings.selected, 'success');
                        showMap(result.lat, result.lng);
                    });
                    $row.append($name, $choose);
                    $results.append($row);
                });
                $results.show();
                status('Choose the correct result below. © OpenStreetMap contributors.', 'success');
            })
            .fail(function (xhr) {
                var message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message
                    ? xhr.responseJSON.data.message
                    : IMMMapAdmin.strings.searchError;
                status(message, 'error');
            })
            .always(function () {
                $searchButton.prop('disabled', false).text(IMMMapAdmin.strings.find);
            });
        });

        var initialLat = parseFloat($lat.val());
        var initialLng = parseFloat($lng.val());
        if (Number.isFinite(initialLat) && Number.isFinite(initialLng) && initialLat >= -90 && initialLat <= 90 && initialLng >= -180 && initialLng <= 180) {
            showMap(initialLat, initialLng);
        }
    }

    function initRegionPolygonEditor() {
        var $polygon = getField('map_polygon', 'imm_map_polygon');
        if (!$polygon.length || typeof L === 'undefined') return;
        var $field = $('.acf-field[data-name="map_polygon"]').first();
        var $host = $field.length ? $field : $polygon.closest('.imm-admin-fields');
        if (!$host.length || $host.data('imm-region-ready')) return;
        $host.data('imm-region-ready', true);

        var $mapWrap = $('<div id="imm-region-editor-map" class="imm-admin-map imm-region-editor-map"></div>');
        if ($field.length) $field.find('.acf-input').prepend($mapWrap);
        else $host.find('textarea').before($mapWrap);

        var map = L.map($mapWrap[0]).setView([-22.5, 17], 5);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        var drawnItems = new L.FeatureGroup();
        map.addLayer(drawnItems);

        if (L.Control && L.Control.Draw) {
            map.addControl(new L.Control.Draw({
                position: 'topleft',
                draw: {
                    polygon: { allowIntersection: false, showArea: true },
                    polyline: false,
                    rectangle: false,
                    circle: false,
                    circlemarker: false,
                    marker: false
                },
                edit: { featureGroup: drawnItems, remove: true }
            }));
        }

        function saveGeoJSON() {
            var geojson = drawnItems.toGeoJSON();
            setValue($polygon, JSON.stringify(geojson));
        }

        function addGeoJSON(data) {
            drawnItems.clearLayers();
            try {
                var imported = L.geoJSON(data);
                imported.eachLayer(function (layer) { drawnItems.addLayer(layer); });
                if (drawnItems.getLayers().length) {
                    var bounds = drawnItems.getBounds();
                    if (bounds.isValid()) map.fitBounds(bounds, { padding: [20, 20] });
                }
            } catch (e) {
                console.warn('Interactive Map Manager: Could not load saved polygon.', e);
            }
        }

        var current = $polygon.val();
        if (current) {
            try { addGeoJSON(JSON.parse(current)); } catch (e) { console.warn('Interactive Map Manager: Invalid GeoJSON in Map Polygon field.', e); }
        }

        map.on(L.Draw.Event.CREATED, function (event) {
            drawnItems.addLayer(event.layer);
            saveGeoJSON();
        });
        map.on(L.Draw.Event.EDITED, saveGeoJSON);
        map.on(L.Draw.Event.DELETED, saveGeoJSON);
        window.setTimeout(function () { map.invalidateSize(); }, 250);
    }

    function initAdminTools() {
        if ($.fn.wpColorPicker) {
            $('.imm-color-field').not('.wp-color-picker').wpColorPicker();
        }
        initMapPointAdmin();
        initRegionPolygonEditor();
    }

    $(document).ready(function () {
        initAdminTools();
        if (window.acf && window.acf.addAction) {
            window.acf.addAction('ready', initAdminTools);
            window.acf.addAction('append', initAdminTools);
        }
    });
})(jQuery);
