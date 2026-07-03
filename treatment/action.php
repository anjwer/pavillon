<?php

error_reporting(E_ALL); // Active le rapport de toutes les erreurs
ini_set('display_errors', 1); // Force l'affichage des erreurs à l'écran


header('Content-Type: application/json');

require 'connect.php';
$pdo = connect();

$action = $_GET['action'] ?? '';

// --- 1. INSERTION D'UN NOUVEAU POINT DANS LE RÉSEAU ---
if ($action === 'insert' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_path = intval($_POST['id_path'] ?? 0);
    $lat = floatval($_POST['lat'] ?? 0);
    $lng = floatval($_POST['lng'] ?? 0);

    if ($id_path > 0 && $lat != 0 && $lng != 0) {
        // Insertion du point cliqué
        $stmt = $pdo->prepare("INSERT INTO path (id_path, lat, lng) VALUES (?, ?, ?)");
        $stmt->execute([$id_path, $lat, $lng]);

        // RE-GÉNÉRATION AUTOMATIQUE DE LA TOPOLOGIE PGROUTING
        // On reconstruit proprement la table segments_reseau à chaque ajout pour mettre à jour le graphe
        $pdo->exec("DROP TABLE IF EXISTS segments_reseau CASCADE;
            CREATE TABLE segments_reseau AS
            SELECT 
                id_path,
                ST_SetSRID(ST_MakeLine(ST_MakePoint(lng, lat) ORDER BY id), 4326)::geometry(LineString, 4326) AS geom
            FROM path
            GROUP BY id_path;
            
            ALTER TABLE segments_reseau ADD COLUMN id SERIAL PRIMARY KEY;
            ALTER TABLE segments_reseau ADD COLUMN source INTEGER;
            ALTER TABLE segments_reseau ADD COLUMN target INTEGER;
            ALTER TABLE segments_reseau ADD COLUMN cost FLOAT;
            
            UPDATE segments_reseau SET cost = ST_Length(geom::geography);
            SELECT pgr_createTopology('segments_reseau', 0.0001, 'geom', 'id');"
        );

        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Données invalides"]);
    }
    exit;
}

// --- 2. RÉCUPÉRATION DE TOUS LES TRACÉS POUR LE FOND DE CARTE ---
if ($action === 'get_all_segments' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // On interroge la table segments_reseau générée par la topologie
        $sql = "SELECT id, id as id_path, ST_AsGeoJSON(geom) AS geom_json FROM reseau_propre";
        $stmt = $pdo->query($sql);
        $segments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $features = [];
        foreach ($segments as $seg) {
            if (!$seg['geom_json']) continue;

            $features[] = [
                "type" => "Feature",
                "properties" => [
                    "id" => $seg['id'],
                    "id_path" => $seg['id_path']
                ],
                "geometry" => json_decode($seg['geom_json'])
            ];
        }

        echo json_encode([
            "status" => "success", 
            "geojson" => [
                "type" => "FeatureCollection",
                "features" => $features
            ]
        ]);

    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

// --- 3. CALCUL DU CHEMIN LE PLUS COURT VIA MULTI-POINTS DYNAMIQUES ---
if ($action === 'get_geom_paths' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $points_param = $_GET['points'] ?? '';
        if (empty($points_param)) {
            echo json_encode(["status" => "error", "message" => "Aucun point fourni pour le routage"]);
            exit;
        }

        // Décodage du tableau de points envoyé par Leaflet
        $points = json_decode($points_param, true);

        // Étape A : Trouver les identifiants de nœuds pgRouting les plus proches de chaque clic
        $node_ids = [];
        foreach ($points as $pt) {
            $stmtNode = $pdo->prepare("
                SELECT id 
                FROM segments_reseau_vertices_pgr 
                ORDER BY the_geom <-> ST_SetSRID(ST_MakePoint(?, ?), 4326) 
                LIMIT 1
            ");
            // PostgreSQL utilise l'ordre standard (Longitude, Latitude) dans ST_MakePoint
            $stmtNode->execute([$pt['lng'], $pt['lat']]);
            $node = $stmtNode->fetch(PDO::FETCH_ASSOC);
            if ($node) {
                $node_ids[] = intval($node['id']);
            }
        }

        $features = [];

        // On vérifie qu'on a bien au moins 2 nœuds valides pour lancer Dijkstra
        if (count($node_ids) >= 2) {
            // Extraction du premier nœud (départ) et mise en forme du tableau des nœuds cibles suivants
            $start_node = array_shift($node_ids);
            $via_nodes_sql = "ARRAY[" . implode(',', $node_ids) . "]";

            // Étape B : Requête pgr_dijkstra standard de pgRouting
            $sql = "SELECT ST_AsGeoJSON(ST_Union(s.geom)) AS geom
                    FROM pgr_dijkstra(
                        'SELECT id, source, target, cost FROM segments_reseau',
                        $start_node,
                        $via_nodes_sql,
                        directed := false
                    ) AS di
                    JOIN segments_reseau s ON di.edge = s.id";

            $stmtRes = $pdo->query($sql);
            $row = $stmtRes->fetch(PDO::FETCH_ASSOC);

            if ($row && $row['geom']) {
                $features[] = [
                    "type" => "Feature",
                    "properties" => ["id_path" => 999], // ID fictif pour colorer l'itinéraire final côté JS
                    "geometry" => json_decode($row['geom'])
                ];
            }
        }

        echo json_encode([
            "status" => "success", 
            "geojson" => [
                "type" => "FeatureCollection",
                "features" => $features
            ]
        ]);

    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}