<?php

    require 'connect.php';

    function findAllChemins() {
        // On interroge la table segments_reseau générée par la topologie
        $sql = "SELECT id, id as id_path, ST_AsGeoJSON(geom) AS geom_json FROM chemin";
        $pdo = connect();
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

        return [
            "status" => "success", 
            "geojson" => [
                "type" => "FeatureCollection",
                "features" => $features
            ]
        ];

    } 

?>