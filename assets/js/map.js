var map;
var currentPathId = 1;
var polylinesGroup;

// Variables pour l'aperçu d'insertion
var lastClickedLatLng = null;
var previewLine = null;

// --- NOUVELLES VARIABLES POUR LE ROUTAGE PGROUTING ---
let clickedPointsForRouting = []; // Stocke les points cliqués pour l'itinéraire
let routingLayer = null;          // Couche pour afficher le chemin le plus court

function initialize() {
    var bounds = L.latLngBounds(
        [-18.90600, 47.52637], // Coin Sud-Ouest (à quelques pas)
        [-18.909990, 47.52737]  // Coin Nord-Est (à quelques pas)
    );

    var map = L.map('map', {
        maxBounds: bounds,         // Bloque le déplacement en dehors de la zone
        maxBoundsViscosity: 1.0,    // Rend les bords totalement infranchissables
        minZoom: 18                 // Empêche de trop dézoomer pour ne pas voir le vide
    }).setView([-18.90847, 47.52687], 19);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 100,
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    polylinesGroup = L.layerGroup().addTo(map);

    // Clic sur la carte
    map.on('click', function (event) {
        // SI LA TOUCHE SHIFT EST ENFONCÉE : On calcule le chemin le plus court
        // SINON : On insère un point normalement dans le réseau
        if (event.originalEvent.shiftKey) {
            gererClicRoutage(event);
        } else {
            execute_ajax(event);
        }
    });

    // Enregistrer le mouvement de la souris (pour l'aperçu d'insertion)
    map.on('mousemove', function (event) {
        updatePreviewLine(event);
    });

    loadPostGISPath();
}

function loadPostGISPath() {
    fetch('http://localhost/pavillon/treatment/api-all-chemins.php')
        .then(response => response.json())
        .then(result => {
            if (result.status === 'success') {
                polylinesGroup.clearLayers();

                L.geoJSON(result.geojson, {
                    style: function (feature) {
                        return {
                            color: getColorForPath(feature.properties.id_path),
                            weight: 2,
                            opacity: 0.9
                        };
                    },
                    // Cette fonction s'exécute pour chaque segment de route
                }).addTo(polylinesGroup);
            } else {
                console.error("Erreur PostGIS :", result.message);
            }
        })
        .catch(error => console.error("Erreur lors du chargement PostGIS :", error));
}

function getColorForPath(id) {
    var colors = ['#9933ff'];
    return colors[id % colors.length];
}

window.addEventListener("load", initialize);