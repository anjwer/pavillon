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

    map = L.map('map', {
        maxBounds: bounds,         // Bloque le déplacement en dehors de la zone
        maxBoundsViscosity: 1.0,    // Rend les bords totalement infranchissables
        minZoom: 18                 // Empêche de trop dézoomer pour ne pas voir le vide
    }).setView([-18.90847, 47.52687], 19);

    map.addEventListener("click", function(event) {
        const lng = event.latlng.lng;
        const lat = event.latlng.lat;
        console.log(`POINT(${lng} ${lat})`);
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 100,
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    polylinesGroup = L.layerGroup().addTo(map);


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

let polylineItineraire = null; // Variable pour stocker le tracé actuel et pouvoir le nettoyer
let marqueursItineraire = [];

/**
 * Convertit "POINT(X Y)" en tableau Leaflet [Latitude, Longitude]
 */
function extraireCoordonneesWKT(wktString) {
    const match = wktString.match(/POINT\(([^ ]+) ([^)]+)\)/);
    if (!match) return null;
    return [parseFloat(match[2]), parseFloat(match[1])]; // [Lat, Lng]
}

/**
 * Convertit les degrés en mètres si la distance renvoyée est brute (SRID 4326)
 */
function formaterDistance(distance) {
    if (distance < 0.1) {
        return (distance * 111000).toFixed(2) + " mètres";
    }
    return distance.toFixed(2) + " mètres";
}

/**
 * Nettoie les anciens tracés de la carte avant d'en afficher un nouveau
 */
function nettoyerCarte() {
    if (polylineItineraire && map) {
        map.removeLayer(polylineItineraire);
    }
    marqueursItineraire.forEach(m => {
        if (map) map.removeLayer(m);
    });
    marqueursItineraire = [];
}

// --- 3. Collecte et affichage depuis l'URL de traitement ---
document.getElementById('btn-saisir-course').addEventListener('click', () => {
    console.log(map);

    // On vérifie que l'objet global 'map' initialisé dans map.js est bien accessible
    if (!map) {
        console.error("La carte Leaflet n'est pas initialisée ou accessible via map");
        alert("Erreur de chargement de la carte.");
        return;
    }

    console.log("HERE");

    console.log("Collecte du résultat de l'itinéraire optimal...");

    fetch('http://localhost/pavillon/treatment/trouver_route_optimale.php', {
        method: 'GET'
    })
        .then(reponse => {
            if (!reponse.ok) throw new Error("Erreur réseau du serveur PHP");
            return reponse.json();
        })
        .then(resultat => {
            // Nettoyage préalable de la carte
            nettoyerCarte();

            if (!resultat.route || resultat.route.length === 0) {
                alert("Aucun itinéraire trouvé.");
                return;
            }

            // Affichage du panneau de résumé à gauche
            // document.getElementById('itineraire-info-panel').style.display = 'block';
            // document.getElementById('route-distance').innerText = formaterDistance(resultat.distance);
            // document.getElementById('route-intersections').innerText = resultat.route.length;

            // Extraction des points [Lat, Lng]
            const pointsLatLong = resultat.route.map(extraireCoordonneesWKT).filter(p => p !== null);

            // Option visuelle pour le tracé de la ligne
            const optionsLigne = {
                color: '#dc3545', // Couleur rouge vif contrastant bien sur mode sombre/clair
                weight: 6,
                opacity: 0.9,
                lineJoin: 'round'
            };

            // Dessin de la ligne sur la carte
            polylineItineraire = L.polyline(pointsLatLong, optionsLigne).addTo(map);

            // Ajustement de la vue caméra sur tout le tracé
            map.fitBounds(polylineItineraire.getBounds(), { padding: [50, 50] });

            // Ajout des marqueurs de repères (Départ et Arrivée)
            const marqueurDepart = L.marker(pointsLatLong[0])
                .addTo(map)
                .bindPopup("<b>Point de départ</b>")
                .openPopup();

            const marqueurArrivee = L.marker(pointsLatLong[pointsLatLong.length - 1])
                .addTo(map)
                .bindPopup("<b>Destination : Pavillon ciblé</b>");

            marqueursItineraire.push(marqueurDepart, marqueurArrivee);
        })
        .catch(erreur => {
            console.error("Erreur de liaison :", erreur);
            alert("Impossible de collecter le résultat de l'itinéraire.");
        });
});