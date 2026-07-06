<?php

require '../inc/connect.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = connect();
    $stmt = $pdo->query('SELECT id, libelle FROM categorie_produit ORDER BY libelle ASC');
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'data' => $categories
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Impossible de récupérer les catégories.',
        'details' => $e->getMessage()
    ]);
}
