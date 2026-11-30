(function () {
    'use strict';

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function escapeAttr(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function safeColor(value, fallback) {
        return (typeof value === 'string' && /^#[0-9a-f]{3}([0-9a-f]{3})?$/i.test(value.trim()))
            ? value.trim()
            : fallback;
    }

    function parseConfig(element) {
        try {
            return JSON.parse(element.getAttribute('data-map-config') || '{}');
        } catch (e) {
            return {};
        }
    }

    function samePath(url) {
        try {
            var parsed = new URL(url, window.location.origin);
            return parsed.pathname.replace(/\/+$/, '').toLowerCase();
        } catch (e) {
            return String(url || '').split('?')[0].replace(/\/+$/, '').toLowerCase();
        }
    }

    function buildPopup(point) {
        var html = '<div class="imm-map-popup">';
        if (point.image) {
            html += '<img src="' + escapeAttr(point.image) + '" alt="' + escapeAttr(point.name || '') + '">';
        }
        if (point.name) html += '<h3>' + escapeHtml(point.name) + '</h3>';
        if (point.popup) html += '<p>' + point.popup + '</p>';
        if (point.link) html += '<a href="' + escapeAttr(point.link) + '">View Details</a>';
        html += '</div>';
        return html;
    }

    function initMap(element) {
        if (element.dataset.immInitialized === '1') return;
        element.dataset.immInitialized = '1';

        if (typeof L === 'undefined') {
            element.innerHTML = '<p class="imm-map-error">Leaflet could not be loaded. Please refresh the page.</p>';
            return;
        }

        var config = parseConfig(element);
        var mapWrap = element.closest('.imm-map-wrap');
        var cardsContainer = mapWrap ? mapWrap.querySelector('.imm-map-point-cards') : null;
        var map = L.map(element, { zoomControl: true, scrollWheelZoom: false, minZoom: 3, maxZoom: 19 });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        map.setView([-22.5, 17], config.defaultZoom || 6);

        fetch(config.apiUrl || '/wp-json/interactive-map-manager/v1/map-data', { credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) throw new Error('Map data request failed (' + response.status + ').');
                return response.json();
            })
            .then(function (data) {
                var points = Array.isArray(data.points) ? data.points : [];
                var regions = Array.isArray(data.regions) ? data.regions : [];
                var pointLayers = [];
                var regionLayers = [];
                var allLayers = [];

                if (config.showRegions !== false) {
                    regions.forEach(function (region) {
                        if (!region.polygon || typeof region.polygon !== 'object') return;
                        var regionColor = safeColor(region.color, '#203f61');
                        var layer = L.geoJSON(region.polygon, {
                            style: function () {
                                return { color: regionColor, weight: 2, opacity: 1, fillColor: regionColor, fillOpacity: 0.25 };
                            },
                            onEachFeature: function (feature, polygonLayer) {
                                if (region.name) {
                                    polygonLayer.bindTooltip(escapeHtml(region.name), {
                                        sticky: true,
                                        direction: 'top',
                                        className: 'imm-map-tooltip'
                                    });
                                }
                                polygonLayer.on('click', function () {
                                    if (region.link) window.location.assign(region.link);
                                });
                                polygonLayer.on('mouseover', function () {
                                    polygonLayer.setStyle({ weight: 3, fillOpacity: 0.35 });
                                    polygonLayer.bringToFront();
                                });
                                polygonLayer.on('mouseout', function () {
                                    polygonLayer.setStyle({ weight: 2, fillOpacity: 0.25 });
                                });
                            }
                        }).addTo(map);

                        var bounds = layer.getBounds();
                        if (bounds.isValid()) {
                            var center = bounds.getCenter();
                            var label = L.marker(center, {
                                icon: L.divIcon({
                                    className: 'imm-region-label-icon',
                                    html: '<div class="imm-region-label">' + escapeHtml(region.name) + '</div>',
                                    iconSize: null,
                                    iconAnchor: [0, 0]
                                }),
                                interactive: false,
                                keyboard: false
                            }).addTo(map);
                            allLayers.push(label);
                            allLayers.push(layer);
                        }
                        regionLayers.push({ id: parseInt(region.id, 10), data: region, layer: layer });
                    });
                }

                if (config.showPoints !== false) {
                    points.forEach(function (point) {
                        var lat = parseFloat(point.lat);
                        var lng = parseFloat(point.lng);
                        if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) return;
                        var pointColor = safeColor(point.color, '#f5c542');
                        var icon = L.divIcon({
                            className: 'imm-point-icon',
                            html: '<span class="imm-point-marker" style="background-color:' + escapeAttr(pointColor) + '"></span>',
                            iconSize: [18, 18],
                            iconAnchor: [9, 9]
                        });
                        var marker = L.marker([lat, lng], { icon: icon, zIndexOffset: 1000 }).addTo(map);
                        marker.bindPopup(buildPopup(point), { maxWidth: 300 });
                        if (point.name) {
                            marker.bindTooltip(escapeHtml(point.name), {
                                direction: 'top',
                                offset: [0, -8],
                                className: 'imm-map-tooltip'
                            });
                        }
                        pointLayers.push({ id: parseInt(point.id, 10), data: point, marker: marker, lat: lat, lng: lng });
                        allLayers.push(marker);
                    });
                }

                // Optional clickable cards below the map. Entire card is the link.
                if (cardsContainer) {
                    cardsContainer.innerHTML = '';
                    if (config.showCards !== false && config.showPoints !== false && points.length) {
                        var cardsHeading = document.createElement('h3');
                        cardsHeading.className = 'imm-map-cards-heading';
                        cardsHeading.textContent = 'Map Points';
                        cardsContainer.appendChild(cardsHeading);

                        var cardsGrid = document.createElement('div');
                        cardsGrid.className = 'imm-map-cards-grid';
                        points.forEach(function (point) {
                            if (!point.link) return;
                            var card = document.createElement('a');
                            card.className = 'imm-map-point-card';
                            card.href = point.link;
                            card.setAttribute('aria-label', 'View ' + (point.name || 'map point'));

                            if (point.image) {
                                var image = document.createElement('img');
                                image.src = point.image;
                                image.alt = point.name || '';
                                image.loading = 'lazy';
                                card.appendChild(image);
                            }

                            var body = document.createElement('div');
                            body.className = 'imm-map-point-card-body';
                            var title = document.createElement('h4');
                            title.textContent = point.name || 'Map Point';
                            body.appendChild(title);

                            if (point.location) {
                                var location = document.createElement('p');
                                location.className = 'imm-map-point-card-location';
                                location.textContent = point.location;
                                body.appendChild(location);
                            }

                            if (point.popup) {
                                var description = document.createElement('p');
                                description.className = 'imm-map-point-card-description';
                                var descriptionSource = document.createElement('div');
                                descriptionSource.innerHTML = point.popup;
                                description.textContent = (descriptionSource.textContent || '').trim();
                                if (description.textContent.length > 130) {
                                    description.textContent = description.textContent.substring(0, 127) + '…';
                                }
                                if (description.textContent) body.appendChild(description);
                            }

                            var action = document.createElement('span');
                            action.className = 'imm-map-point-card-action';
                            action.textContent = 'View details';
                            body.appendChild(action);
                            card.appendChild(body);
                            cardsGrid.appendChild(card);
                        });
                        cardsContainer.appendChild(cardsGrid);
                    }
                }

                var currentPostId = parseInt(config.postId || '0', 10);
                var currentPostType = config.postType || '';
                var focusPointId = parseInt(config.focusPointId || '0', 10);
                var focused = false;

                // Region single page: fit the current Region polygon.
                if (currentPostType === 'region' && currentPostId) {
                    var currentRegion = regionLayers.find(function (item) { return item.id === currentPostId; });
                    if (currentRegion) {
                        var regionBounds = currentRegion.layer.getBounds();
                        if (regionBounds.isValid()) {
                            map.fitBounds(regionBounds, { padding: [12, 12], maxZoom: 11, animate: false });
                            focused = true;
                        }
                    }
                }

                // Map Point single page, or Resource assigned to a Map Point: zoom to saved coordinates.
                if (!focused && (currentPostType === 'map-point' || focusPointId)) {
                    var targetId = focusPointId || currentPostId;
                    var currentPoint = pointLayers.find(function (item) { return item.id === targetId; });
                    if (currentPoint) {
                        map.setView([currentPoint.lat, currentPoint.lng], 13, { animate: false });
                        if (config.openPopup) {
                            window.setTimeout(function () { currentPoint.marker.openPopup(); }, 250);
                        }
                        focused = true;
                    }
                }

                // Main map / other pages: show all visible features.
                if (!focused && allLayers.length) {
                    var group = L.featureGroup(allLayers);
                    var allBounds = group.getBounds();
                    if (allBounds.isValid()) {
                        map.fitBounds(allBounds, { padding: [30, 30], maxZoom: 7, animate: false });
                    }
                }

                var loading = element.querySelector('.imm-map-loading');
                if (loading) loading.remove();

                window.setTimeout(function () { map.invalidateSize(); }, 250);
                window.setTimeout(function () { map.invalidateSize(); }, 900);
            })
            .catch(function (error) {
                console.error('Interactive Map Manager:', error);
                var loading = element.querySelector('.imm-map-loading');
                if (loading) loading.textContent = 'The map could not be loaded. Please refresh the page.';
            });
    }

    function initAllMaps() {
        document.querySelectorAll('.imm-map-canvas').forEach(initMap);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllMaps);
    } else {
        initAllMaps();
    }

    // Helps page builders which reveal/render content after DOM ready.
    window.addEventListener('load', initAllMaps);
})();
