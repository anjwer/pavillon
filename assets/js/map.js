var map;
var currentPathId = 1;
var polylinesGroup;
const loader = document.getElementById('loading-overlay');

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
                    // 🌟 AJOUT : Cette fonction s'exécute pour chaque segment de route
                    onEachFeature: function (feature, layer) {
                        // On vérifie que la géométrie est bien une ligne
                        if (feature.geometry && (feature.geometry.type === 'LineString' || feature.geometry.type === 'MultiLineString')) {
                            
                            // Récupérer les coordonnées (Attention: GeoJSON est au format [Lng, Lat])
                            const coords = feature.geometry.coordinates;
                            
                            if (coords && coords.length > 0) {
                                // 1. Trouver le dernier point (Fin du chemin)
                                // Si c'est un MultiLineString, on prend la dernière coordonnée de la dernière ligne
                                let lastCoord = feature.geometry.type === 'MultiLineString' 
                                    ? coords[coords.length - 1][coords[coords.length - 1].length - 1]
                                    : coords[coords.length - 1];

                                // Leaflet attend [Lat, Lng], on inverse donc l'ordre du GeoJSON
                                const latLngFin = [lastCoord[1], lastCoord[0]];

                                // 2. Créer et ajouter le marqueur de fin au groupe
                                const marqueurFin = L.circleMarker(latLngFin, {
                                    radius: 4,
                                    fillColor: '#dc3545', // Rouge pour la fin par exemple
                                    color: '#fff',
                                    weight: 1,
                                    fillOpacity: 1
                                }).bindPopup(`<b>Fin du chemin N° :</b> ${feature.properties.id_path || feature.properties.id}`);

                                marqueurFin.addTo(polylinesGroup);

                                /* --- OPTIONNEL : Si tu veux aussi marquer le DÉBUT du chemin ---
                                let firstCoord = feature.geometry.type === 'MultiLineString' ? coords[0][0] : coords[0];
                                const latLngDebut = [firstCoord[1], firstCoord[0]];
                                
                                const marqueurDebut = L.circleMarker(latLngDebut, {
                                    radius: 4,
                                    fillColor: '#007bff', // Bleu pour le début
                                    color: '#fff',
                                    weight: 1,
                                    fillOpacity: 1
                                }).bindPopup(`<b>Début du chemin N° :</b> ${feature.properties.id_path}`);
                                
                                marqueurDebut.addTo(polylinesGroup);
                                ----------------------------------------------------------- */
                            }
                        }
                    }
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
    // 1. Supprimer la ligne rouge de l'itinéraire si elle existe
    if (polylineItineraire) {
        map.removeLayer(polylineItineraire);
        polylineItineraire = null;
    }

    // 2. Supprimer uniquement les marqueurs de repère (Départ / Arrivée)
    if (marqueursItineraire && marqueursItineraire.length > 0) {
        marqueursItineraire.forEach(marqueur => {
            // IMPORTANT : On ne supprime le marqueur que si ce n'est PAS un magasin global
            if (!(marqueur instanceof L.CircleMarker)) {
                map.removeLayer(marqueur);
            }
        });
        marqueursItineraire = []; // On vide le tableau
    }

    // 3. Réinitialiser le style d'origine de TOUS les magasins de la carte
    map.eachLayer((layer) => {
        if (layer instanceof L.CircleMarker && layer.feature && layer.feature.properties) {

            // On remet la couleur bleue (ou grise) d'origine de tes pavillons
            layer.setStyle({
                radius: 2,           // Taille du cercle
                fillColor: "#ff7800", // Couleur de remplissage
                color: "#000",        // Couleur de la bordure
                weight: 1,           // Épaisseur de la bordure
                opacity: 1,
                fillOpacity: 0.8     // Opacité du remplissage
            });

            // On retire le popup d'étape de l'itinéraire pour remettre le comportement de base
            layer.unbindPopup();
            // Optionnel : réassigner le popup de base si tu en avais un
            layer.bindPopup(`<b>Hub N°:</b> ${layer.feature.properties.num_pavillon}`);
        }
    });
}

let selectedCoord = null;

// --- 3. Collecte et affichage depuis l'URL de traitement ---
form.addEventListener('submit', async (e) => {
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
    closePopup();

    const latlng = await waitMapClick();

    openPopup();

    selectedCoord = `POINT(${latlng.lng} ${latlng.lat})`;
    console.log(selectedCoord);

    console.log("HERE");
    console.log("Collecte du résultat de l'itinéraire optimal...");
    loader.style.display = 'flex';

    fetch('http://localhost/pavillon/treatment/trouver_route_optimale.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            listeCourses: listeCourses,
            startPoint: selectedCoord
        })
    })
        .then(reponse => {
            if (!reponse.ok) throw new Error("Erreur réseau du serveur PHP");
            return reponse.json();
        })
        .then(resultat => {
            nettoyerCarte();
            loader.style.display = 'none';

            if (resultat.unavailable) {
                const lists = document.querySelectorAll("li");
                lists.forEach(item => {
                    const value = item.querySelector("span").innerText;
                    if (resultat.unavailable.includes(value)) {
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

            // 1. Extraction initiale de tous les points de la route complète
            let pointsLatLong = resultat.route.map(extraireCoordonneesWKT).filter(p => p !== null);

            // =======================================================================
            // TRONCATURE CHIRURGICALE AU NIVEAU DE LA PROJECTION DU DERNIER MAGASIN
            // =======================================================================
            if (resultat.hubs && Object.keys(resultat.hubs).length > 0 && pointsLatLong.length > 1) {
                const idDernierHub = resultat.hubs[resultat.hubs.length - 1].id;

                let coordDernierMagasin = null;

                // Trouver les coordonnées géographiques du dernier CircleMarker affiché sur la carte
                map.eachLayer((layer) => {
                    if (layer instanceof L.CircleMarker && layer.feature && layer.feature.properties) {
                        if (layer.feature.properties.id == idDernierHub) {
                            coordDernierMagasin = layer.getLatLng();
                        }
                    }
                });

                // Si le magasin a bien été localisé sur la carte, on calcule sa projection orthogonale
                if (coordDernierMagasin) {
                    let distanceMin = Infinity;
                    let meilleurIndexSegment = 0;
                    let pointProjectionExacte = null;

                    // Analyse de chaque segment [Point A -> Point B] de la route
                    for (let i = 0; i < pointsLatLong.length - 1; i++) {
                        const pointA = pointsLatLong[i];
                        const pointB = pointsLatLong[i + 1];

                        // Conversion en pixels écran pour appliquer l'outil géométrique LineUtil
                        const pA = map.latLngToLayerPoint(pointA);
                        const pB = map.latLngToLayerPoint(pointB);
                        const pMagasin = map.latLngToLayerPoint(coordDernierMagasin);

                        // Projection orthogonale du magasin sur la droite du segment de rue
                        const pProjete = L.LineUtil.closestPointOnSegment(pMagasin, pA, pB);
                        const latLngProjete = map.layerPointToLatLng(pProjete);

                        const dist = map.distance(coordDernierMagasin, latLngProjete);

                        // On retient le segment le plus proche du bâtiment
                        if (dist < distanceMin) {
                            distanceMin = dist;
                            meilleurIndexSegment = i;
                            pointProjectionExacte = latLngProjete;
                        }
                    }

                    // On coupe proprement le tableau des coordonnées d'origine juste après le segment retenu
                    pointsLatLong.splice(meilleurIndexSegment + 1);

                    // On injecte le point virtuel projeté comme nouveau point d'arrêt final
                    if (pointProjectionExacte) {
                        pointsLatLong.push(pointProjectionExacte);
                    }
                }
            }
            // =======================================================================

            const optionsLigne = {
                color: '#dc3545',
                weight: 6,
                opacity: 0.9,
                lineJoin: 'round'
            };

            // Dessin de la ligne tronquée (pointsLatLong mis à jour)
            polylineItineraire = L.polyline(pointsLatLong, optionsLigne).addTo(map);

            // map.fitBounds(polylineItineraire.getBounds(), { padding: [50, 50] });

            const marqueurDepart = L.marker(pointsLatLong[0])
                .addTo(map)
                .bindPopup("<b>Point de départ</b>")
                .openPopup();

            // Le marqueur d'arrivée se positionne désormais automatiquement sur la projection
            const marqueurArrivee = L.marker(pointsLatLong[pointsLatLong.length - 1])
                .addTo(map)
                .bindPopup("<b>Fin de route (Dernier Magasin)</b>");

            marqueursItineraire.push(marqueurDepart, marqueurArrivee);
            closePopup();

            // --- MISE EN ÉVIDENCE DES HUBS VISITES ---
            // --- MISE EN ÉVIDENCE DES HUBS VISITES (ORDRE PRÉSERVÉ via Tableau PHP) ---
            if (resultat.hubs && resultat.hubs.length > 0) {
                console.log("Ordre chronologique réel des hubs :", resultat.hubs);

                // On boucle sur le tableau ordonné reçu de l'API
                resultat.hubs.forEach((hubData, index) => {
                    const idHubRecherche = hubData.id;
                    const articlesAchetes = hubData.articles;
                    const ordrePassage = index + 1; // L'index du tableau définit l'ordre exact

                    // On cherche le CircleMarker correspondant à cet ID sur la carte
                    map.eachLayer((layer) => {
                        if (layer instanceof L.CircleMarker && layer.feature && layer.feature.properties) {
                            const idHubCarte = layer.feature.properties.id;

                            // Si c'est le bon magasin, on lui applique le style et le popup
                            if (idHubCarte == idHubRecherche) {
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
                });
            }
            // ------------------------------------------
            // ------------------------------------------
        })
        .catch(erreur => {
            loader.style.display = 'none';
            console.error("Erreur de liaison :", erreur);
            alert("Impossible de collecter le résultat de l'itinéraire.");
        });
});
