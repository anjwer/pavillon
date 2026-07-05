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

    map.addEventListener("click", function (event) {
        const lng = event.latlng.lng;
        const lat = event.latlng.lat;
        console.log(`POINT(${lng} ${lat})`);
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 100,
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    polylinesGroup = L.layerGroup().addTo(map);


    // loadPostGISPath();
    fetchAllPavillons();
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

async function fetchAllPavillons() {
    const apiUrl = "http://localhost/pavillon/treatment/api-all-pavillons.php";

    try {
        const response = await fetch(apiUrl);

        // Vérifie si la réponse HTTP est correcte (status 200-299)
        if (!response.ok) {
            throw new Error(`Erreur HTTP ! Statut : ${response.status}`);
        }

        const data = await response.json();

        if (data.status === "success") {
            console.log("Données GeoJSON récupérées avec succès :", data.geojson);

            // C'est ici que tu peux passer 'data.geojson' à ton instance Leaflet ou OpenLayers
            // Exemple : L.geoJSON(data.geojson).addTo(map);
            const geojsonMarkerOptions = {
                radius: 2,           // Taille du cercle
                fillColor: "#ff7800", // Couleur de remplissage
                color: "#000",        // Couleur de la bordure
                weight: 1,           // Épaisseur de la bordure
                opacity: 1,
                fillOpacity: 0.8     // Opacité du remplissage
            };
            L.geoJSON(data.geojson, {
                pointToLayer: function (feature, latlng) {
                    return L.circleMarker(latlng, geojsonMarkerOptions);
                },
                onEachFeature: function (feature, layer) {
                    // Optionnel : Ajouter un popup pour afficher le numéro du hub/pavillon
                    if (feature.properties && feature.properties.num_pavillon) {
                        layer.bindPopup(`Pav N°: ${feature.properties.num_pavillon}`);
                    }
                }
            }).addTo(map);

            return data.geojson;
        } else {
            console.error("L'API a retourné une erreur :", data);
        }

    } catch (error) {
        console.error("Impossible de récupérer les pavillons :", error);
    }
}

function getColorForPath(id) {
    var colors = ['#9933ff'];
    return colors[id % colors.length];
}

window.addEventListener("load", initialize);

let polylineItineraire = null;
let marqueursItineraire = [];

function extraireCoordonneesWKT(wktString) {
    const match = wktString.match(/POINT\(([^ ]+) ([^)]+)\)/);
    if (!match) return null;
    return [parseFloat(match[2]), parseFloat(match[1])];
}

function formaterDistance(distance) {
    if (distance < 0.1) {
        return (distance * 111000).toFixed(2) + " mètres";
    }
    return distance.toFixed(2) + " mètres";
}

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
form.addEventListener('submit', (e) => {
    e.preventDefault();

    if (listeCourses.length === 0) {
        alert("Votre liste de courses est vide !");
        return;
    }

    if (!map) {
        console.error("La carte Leaflet n'est pas initialisée ou accessible via map");
        alert("Erreur de chargement de la carte.");
        return;
    }

    console.log("HERE");
    console.log("Collecte du résultat de l'itinéraire optimal...");

    fetch('http://localhost/pavillon/treatment/trouver_route_optimale.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            listeCourses: listeCourses
            // Tu peux aussi ajouter le 'pointDepart' ici si nécessaire
        })

    })
        .then(reponse => {
            if (!reponse.ok) throw new Error("Erreur réseau du serveur PHP");
            return reponse.json();
        })
        .then(resultat => {
            nettoyerCarte();

            if(resultat.unavailable) {
                const lists = document.querySelectorAll("li");
                lists.forEach(item => {
                    const value = item.querySelector("span").innerText;
                    if(resultat.unavailable.includes(value)) {
                       const span = item.querySelector("span");
                       span.innerHTML += "<br>";
                       const innerSpan = document.createElement("span");
                       innerSpan.innerText = "Produit Introuvable";
                       innerSpan.className = "text-error";
                       span.append(innerSpan); 
                    }
                });
                return;
            }

            if (!resultat.route || resultat.route.length === 0) {
                alert("Aucun itinéraire trouvé.");
                return;
            }

            const pointsLatLong = resultat.route.map(extraireCoordonneesWKT).filter(p => p !== null);

            const optionsLigne = {
                color: '#dc3545',
                weight: 6,
                opacity: 0.9,
                lineJoin: 'round'
            };

            polylineItineraire = L.polyline(pointsLatLong, optionsLigne).addTo(map);

            map.fitBounds(polylineItineraire.getBounds(), { padding: [50, 50] });

            const marqueurDepart = L.marker(pointsLatLong[0])
                .addTo(map)
                .bindPopup("<b>Point de départ</b>")
                .openPopup();

            const marqueurArrivee = L.marker(pointsLatLong[pointsLatLong.length - 1])
                .addTo(map)
                .bindPopup("<b>Fin de route</b>");

            marqueursItineraire.push(marqueurDepart, marqueurArrivee);
            closePopup();

            // --- MISE EN ÉVIDENCE DES HUBS VISITES ---
            if (resultat.hubs && Object.keys(resultat.hubs).length > 0) {
                // OPTIMISATION : On extrait la liste des IDs une seule fois ici
                const listeIdsHubs = Object.keys(resultat.hubs);
                console.log("Ordre des hubs visités : ", listeIdsHubs);

                map.eachLayer((layer) => {
                    if (layer instanceof L.CircleMarker && layer.feature && layer.feature.properties) {
                        const idHub = layer.feature.properties.id;

                        if (resultat.hubs[idHub] !== undefined) {
                            const articlesAchetes = resultat.hubs[idHub];

                            // Trouver l'ordre de passage précis
                            const ordrePassage = listeIdsHubs.indexOf(idHub.toString()) + 1;

                            layer.setStyle({
                                radius: 10,
                                fillColor: '#28a745',
                                color: '#fff',
                                weight: 2,
                                fillOpacity: 1
                            });

                            const listeArticlesHtml = articlesAchetes.map(art => `<li>${art}</li>`).join('');

                            layer.bindPopup(`
                                <b>Étape ${ordrePassage}</b><br>
                                <b>Hub N°:</b> ${layer.feature.properties.num_pavillon}<br>
                                <b>Articles à récupérer :</b>
                                <ul style="margin: 5px 0 0 15px; padding: 0;">${listeArticlesHtml}</ul>
                            `);

                            marqueursItineraire.push(layer);
                        }
                    }
                });
            }
            // ------------------------------------------
        })
        .catch(erreur => {
            console.error("Erreur de liaison :", erreur);
            alert("Impossible de collecter le résultat de l'itinéraire.");
        });
});
