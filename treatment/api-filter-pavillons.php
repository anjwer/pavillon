<?php

require '../inc/connect.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = connect();

    $category = trim($_GET['category'] ?? '');
    $product = trim($_GET['product'] ?? '');
    $openMin = trim($_GET['open_min'] ?? '');
    $openMax = trim($_GET['open_max'] ?? '');
    $closeMin = trim($_GET['close_min'] ?? '');
    $closeMax = trim($_GET['close_max'] ?? '');
    $availableNow = isset($_GET['available_now']) && $_GET['available_now'] !== '0' && $_GET['available_now'] !== '';

    $conditions = [];
    $params = [];

    if ($category !== '') {
        $conditions[] = 'cp.libelle ILIKE :category_like';
        $params['category_like'] = '%' . $category . '%';
    }

    if ($product !== '') {
        $conditions[] = 'pr.libelle ILIKE :product_like';
        $params['product_like'] = '%' . $product . '%';
    }

    if ($openMin !== '') {
        $conditions[] = 'p.heure_ouverture IS NOT NULL AND p.heure_ouverture >= :open_min';
        $params['open_min'] = $openMin;
    }

    if ($openMax !== '') {
        $conditions[] = 'p.heure_ouverture IS NOT NULL AND p.heure_ouverture <= :open_max';
        $params['open_max'] = $openMax;
    }

    if ($closeMin !== '') {
        $conditions[] = 'p.heure_fermeture IS NOT NULL AND p.heure_fermeture >= :close_min';
        $params['close_min'] = $closeMin;
    }

    if ($closeMax !== '') {
        $conditions[] = 'p.heure_fermeture IS NOT NULL AND p.heure_fermeture <= :close_max';
        $params['close_max'] = $closeMax;
    }

    if ($availableNow) {
        $conditions[] = "
            p.heure_ouverture IS NOT NULL
            AND p.heure_fermeture IS NOT NULL
            AND (
                (p.heure_ouverture <= p.heure_fermeture AND CURRENT_TIME BETWEEN p.heure_ouverture AND p.heure_fermeture)
                OR
                (p.heure_ouverture > p.heure_fermeture AND (CURRENT_TIME >= p.heure_ouverture OR CURRENT_TIME <= p.heure_fermeture))
            )
        ";
    }

    $whereSql = '';
    if (!empty($conditions)) {
        $whereSql = 'WHERE ' . implode(' AND ', $conditions);
    }

    $sql = "
        SELECT
            p.id,
            p.num_pavillon,
            p.heure_ouverture,
            p.heure_fermeture,
            p.lng,
            p.lat,
            ST_AsGeoJSON(p.geom) AS geom_json,
            COALESCE(array_remove(array_agg(DISTINCT pr.libelle), NULL), '{}') AS produits,
            COALESCE(array_remove(array_agg(DISTINCT cp.libelle), NULL), '{}') AS categories
        FROM pavillon p
        LEFT JOIN pavillon_produit pp ON pp.id_pavillon = p.id
        LEFT JOIN produit pr ON pr.id = pp.id_produit
        LEFT JOIN categorie_produit cp ON cp.id = pr.id_categorie_produit
        $whereSql
        GROUP BY p.id, p.num_pavillon, p.heure_ouverture, p.heure_fermeture, p.lng, p.lat, p.geom
        ORDER BY p.num_pavillon ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $features = [];
    foreach ($rows as $row) {
        if (!$row['geom_json']) {
            continue;
        }

        $features[] = [
            'type' => 'Feature',
            'properties' => [
                'id' => (int) $row['id'],
                'num_pavillon' => (int) $row['num_pavillon'],
                'heure_ouverture' => $row['heure_ouverture'],
                'heure_fermeture' => $row['heure_fermeture'],
                'lng' => $row['lng'] !== null ? (float) $row['lng'] : null,
                'lat' => $row['lat'] !== null ? (float) $row['lat'] : null,
                'produits' => is_array($row['produits']) ? $row['produits'] : [],
                'categories' => is_array($row['categories']) ? $row['categories'] : []
            ],
            'geometry' => json_decode($row['geom_json'])
        ];
    }

    echo json_encode([
        'status' => 'success',
        'count' => count($features),
        'geojson' => [
            'type' => 'FeatureCollection',
            'features' => $features
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Erreur lors du filtrage des pavillons.',
        'details' => $e->getMessage()
    ]);
}
