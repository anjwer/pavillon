(function () {
    const filterForm = document.getElementById('filter-form');
    if (!filterForm) {
        return;
    }

    async function loadCategories() {
        const select = document.getElementById('filter-category');
        if (!select) {
            return;
        }

        try {
            const response = await fetch('http://localhost/pavillon/treatment/api-categories.php');
            if (!response.ok) {
                throw new Error('Erreur HTTP: ' + response.status);
            }

            const result = await response.json();
            if (result.status !== 'success') {
                throw new Error(result.message || 'Erreur inconnue');
            }

            result.data.forEach(function (cat) {
                const option = document.createElement('option');
                option.value = cat.libelle;
                option.textContent = cat.libelle;
                select.appendChild(option);
            });
        } catch (error) {
            console.error('Impossible de charger les catégories:', error);
        }
    }

    loadCategories();

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function clearCurrentPavillonMarkers() {
        if (!window.map) {
            return;
        }

        window.map.eachLayer((layer) => {
            if (
                layer instanceof L.CircleMarker &&
                layer.feature &&
                layer.feature.properties &&
                typeof layer.feature.properties.id !== 'undefined'
            ) {
                window.map.removeLayer(layer);
            }
        });
    }

    function buildPopup(feature) {
        const props = feature.properties || {};
        const produits = Array.isArray(props.produits) ? props.produits.filter(Boolean) : [];
        const categories = Array.isArray(props.categories) ? props.categories.filter(Boolean) : [];

        const produitsTexte = produits.length > 0 ? escapeHtml(produits.join(', ')) : 'N/A';
        const categoriesTexte = categories.length > 0 ? escapeHtml(categories.join(', ')) : 'N/A';

        return `
            <b>Pav N°:</b> ${escapeHtml(props.num_pavillon ?? 'N/A')}<br>
            <b>Ouverture:</b> ${escapeHtml(props.heure_ouverture ?? 'N/A')}<br>
            <b>Fermeture:</b> ${escapeHtml(props.heure_fermeture ?? 'N/A')}<br>
            <b>Catégories:</b> ${categoriesTexte}<br>
            <b>Produits:</b> ${produitsTexte}
        `;
    }

    function renderFilteredPavillons(geojson) {
        if (!window.map) {
            console.error('La carte Leaflet n\'est pas disponible.');
            return;
        }

        clearCurrentPavillonMarkers();

        const markerOptions = {
            radius: 2,
            fillColor: '#ff7800',
            color: '#000',
            weight: 1,
            opacity: 1,
            fillOpacity: 0.8
        };

        L.geoJSON(geojson, {
            pointToLayer: function (feature, latlng) {
                return L.circleMarker(latlng, markerOptions);
            },
            onEachFeature: function (feature, layer) {
                layer.bindPopup(buildPopup(feature));
            }
        }).addTo(window.map);
    }

    filterForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        const formData = new FormData(filterForm);
        const params = new URLSearchParams();

        const category = (formData.get('category') || '').toString().trim();
        const product = (formData.get('product') || '').toString().trim();
        const openMin = (formData.get('open_min') || '').toString().trim();
        const openMax = (formData.get('open_max') || '').toString().trim();
        const closeMin = (formData.get('close_min') || '').toString().trim();
        const closeMax = (formData.get('close_max') || '').toString().trim();
        const availableNow = formData.get('available_now');

        if (category !== '') params.append('category', category);
        if (product !== '') params.append('product', product);
        if (openMin !== '') params.append('open_min', openMin);
        if (openMax !== '') params.append('open_max', openMax);
        if (closeMin !== '') params.append('close_min', closeMin);
        if (closeMax !== '') params.append('close_max', closeMax);
        if (availableNow) params.append('available_now', '1');

        try {
            const response = await fetch('http://localhost/pavillon/treatment/api-filter-pavillons.php?' + params.toString(), {
                method: 'GET'
            });

            if (!response.ok) {
                throw new Error('Erreur HTTP: ' + response.status);
            }

            const result = await response.json();

            if (result.status !== 'success') {
                throw new Error(result.message || 'Erreur inconnue côté serveur');
            }

            renderFilteredPavillons(result.geojson);

            if (result.count === 0) {
                alert('Aucun pavillon ne correspond aux filtres sélectionnés.');
            }
        } catch (error) {
            console.error('Erreur lors du filtrage des pavillons:', error);
            alert('Impossible d\'appliquer les filtres pour le moment.');
        }
    });
})();
