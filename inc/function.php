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

    function findAllPavillon() {
        $sql = "SELECT id,num_pavillon, heure_ouverture, heure_fermeture, lng, lat, ST_AsGeoJSON(geom) as geom_json FROM pavillon";
        $pdo = connect();
        $stmt = $pdo->query($sql);
        $pavillon = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $features = [];
        foreach ($pavillon as $pav) {
            if (!$pav['geom_json']) continue;

            $features[] = [
                "type" => "Feature",
                "properties" => [
                    "id" => $pav['id'],
                    "num_pavillon" => $pav['num_pavillon'],
                    "heure_ouverture" => $pav['heure_ouverture'],
                    "heure_fermeture" => $pav['heure_fermeture'],
                    "lng" => $pav['lng'],
                    "lat" => $pav['lat'],
                ],
                "geometry" => json_decode($pav['geom_json'])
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

    function findAllProduits($label=null) {
        $sql = "SELECT * FROM produit WHERE :label = '' OR :label IS NULL OR libelle ILIKE :label_like";
        $pdo = connect();
        $stm = $pdo->prepare($sql);
        $labelLike = $label !== null ? '%' . $label . '%' : null;
        $stm->execute([
            'label'      => $label,
            'label_like' => $labelLike
        ]);
        return $stm->fetchAll();
    }

?>