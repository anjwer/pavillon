<?php
declare(strict_types=1);
require '../inc/connect.php';
header("Content-Type: application/json");

$data = json_decode(file_get_contents('php://input'), true); 
$listeCourses = $data['listeCourses'];
// $listeCourses = ['produits imra', 'tondeuse'];
$listeCourses = listToLower($listeCourses);
// var_dump($data);

final class NoeudExploration
{
    public function __construct(
        public string $pointActuel,              
        public array $cheminParcouru,             
        public float $distanceAccumulee,          
        public array $articlesTrouves,
        public ?int $idDernierChemin = null,
        public array $hubsVisites = []           
    ) {
    }
}

final class FilePrioriteNoeuds extends SplPriorityQueue
{
    public function compare($priority1, $priority2): int
    {
        return $priority2 <=> $priority1;
    }

    public function inserer(NoeudExploration $noeud): void
    {
        $this->insert($noeud, $noeud->distanceAccumulee);
    }

    public function extraireMinimum(): NoeudExploration
    {
        return $this->extract();
    }
}

final class AccesDonneesEvenement
{
    public function __construct(private PDO $pdo)
    {
    }

    public function requetePostGisCheminsConnectes(string $pointActuel): array
    {
        $sql = <<<SQL
            SELECT id, ST_Length(geom) AS longueur,
                   CASE WHEN ST_StartPoint(geom) = ST_GeomFromText(:point_actuel, 4326)
                        THEN ST_AsText(ST_EndPoint(geom))
                        ELSE ST_AsText(ST_StartPoint(geom)) END AS point_extremite_suivant
            FROM chemin
            WHERE ST_Touches(geom, ST_GeomFromText(:point_actuel, 4326))
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['point_actuel' => $pointActuel]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function requetePostGisPavillonsACote(string $pointActuel, $idChemin): array
    {
        // On passe le :point_actuel pour calculer la distance entre le nœud courant de l'algorithme et le hub
        $sql = <<<SQL
            SELECT p.id, p.num_pavillon,
                ST_Distance(p.geom::geography, ST_GeomFromText(:point_actuel, 4326)::geography) AS distance_noeud
            FROM pavillon p
            JOIN (
                SELECT geom::geography AS geom_geog 
                FROM chemin 
                WHERE id = :id_chemin
            ) c ON ST_DWithin(p.geom::geography, c.geom_geog, 5)
            ORDER BY distance_noeud ASC; -- 🌟 TRIÉ DU PLUS PROCHE AU PLUS LOINTAIN !
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_chemin'    => $idChemin,
            'point_actuel' => $pointActuel 
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function requeteTrouverCheminLePlusProche(string $pointClic): ?array
    {
        
        $sql = <<<SQL
            SELECT 
                id,
                ST_AsText(ST_StartPoint(geom)) AS node_a,
                ST_AsText(ST_EndPoint(geom)) AS node_b,
                -- Calcule la distance géométrique pour trouver le plus près
                geom <-> ST_GeomFromText(:point_clic, 4326) AS distance
            FROM chemin
            ORDER BY distance ASC
            LIMIT 1;
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['point_clic' => $pointClic]);
        
        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultat ?: null;
    }

    private function checkProduct($productName) {
        $sql = "SELECT id FROM produit WHERE LOWER(libelle) = LOWER(:label)";
        $stm = $this->pdo->prepare($sql);
        $stm->execute(['label' => $productName]);
        return $stm->fetch(PDO::FETCH_ASSOC);
    }

    public function checkProductsAvailability($listProducts) {
        $unavailable = [];
        foreach($listProducts as $p) {
            $availability = $this->checkProduct($p);
            if($availability == null) {
                $unavailable[] = $p;
            }
        }
        return $unavailable;
    }
}


function creerCleUnique(string $point, array $articlesTrouves, $idChemin): string
{
    $articlesTries = $articlesTrouves;
    sort($articlesTries);

    return $point . '-' . implode(',', $articlesTries) . '-' . $idChemin;
}

function listToLower($list) {
    $ret = [];
    foreach($list as $l) {
        $ret[] = strtolower($l);
    }
    return $ret;
}

function ajouterTousAuSet(array $ensemble, array $elements): array
{
    foreach ($elements as $element) {
        $ensemble[$element] = true;
    }

    return $ensemble;
}


// function trouverRouteOptimale(PDO $pdo, string $pointDepart, array $listeCourses): array {
//     if ($listeCourses === []) {
//         return ['route' => null, 'distance' => 0.0, 'hubs' => []];
//         }
        
//     $accesDonnees = new AccesDonneesEvenement($pdo);
//     $unavailable = $accesDonnees->checkProductsAvailability($listeCourses);
//     if(!empty($unavailable)) {
//         return [
//             "unavailable" => $unavailable
//         ];
//     }
    
//     $placeholders = implode(',', array_fill(0, count($listeCourses), '?'));
//     $sqlStock = "SELECT pp.id_pavillon, LOWER(pr.libelle) AS article FROM pavillon_produit pp JOIN produit pr ON pr.id = pp.id_produit WHERE LOWER(pr.libelle) IN ($placeholders)";
//     $stmtStock = $pdo->prepare($sqlStock);
//     $stmtStock->execute($listeCourses);
    
//     $cacheStock = [];
//     foreach ($stmtStock->fetchAll(PDO::FETCH_ASSOC) as $row) {
//         $cacheStock[(int) $row['id_pavillon']][] = $row['article'];
//     }
        
//     $cheminProche = $accesDonnees->requeteTrouverCheminLePlusProche($pointDepart);
//     if ($cheminProche === null) {
//         return ['route' => null, 'distance' => 0.0, 'hubs' => []];
//     }
    
//     $nodeA = $cheminProche['node_a'];
//     $nodeB = $cheminProche['node_b'];
//     $idPremierChemin = (int) $cheminProche['id'];
    
//     $meilleureDistanceTotale = INF;
//     $meilleureRouteFinale = null;
//     $meilleursHubsFinaux = []; 
//     $etatsVisitesGlobaux = [];
    
//     $filePriorite = new FilePrioriteNoeuds();
    
    
//     $filePriorite->inserer(new NoeudExploration($nodeA, [$pointDepart, $nodeA], 0.0, [], $idPremierChemin, []));
//     $filePriorite->inserer(new NoeudExploration($nodeB, [$pointDepart, $nodeB], 0.0, [], $idPremierChemin, []));
    
//     $tailleListeCourses = count($listeCourses);
    
//     while (!$filePriorite->isEmpty()) {
//         /** @var NoeudExploration $noeudCourant */
//         $noeudCourant = $filePriorite->extraireMinimum();
        
//         if ($noeudCourant->distanceAccumulee >= $meilleureDistanceTotale) {
//             continue;
//         }
        
//         $articlesMisAJour = $noeudCourant->articlesTrouves;
//         $hubsDuNoeud = $noeudCourant->hubsVisites; 
        
//         $pavillonsProches = $accesDonnees->requetePostGisPavillonsACote($pointDepart, $noeudCourant->idDernierChemin);
        
//         foreach ($pavillonsProches as $pavillon) {
//             $idPavillon = (int) $pavillon['id'];
//             $articlesPavillon = $cacheStock[$idPavillon] ?? [];
            
            
//             $articlesUtiles = array_intersect($articlesPavillon, array_diff($listeCourses, array_keys($articlesMisAJour)));
//             // var_dump($articlesUtiles);

            
//             if (!empty($articlesUtiles)) {
//                 $articlesMisAJour = ajouterTousAuSet($articlesMisAJour, $articlesPavillon);
                
                
//                 if (!isset($hubsDuNoeud[$idPavillon])) {
//                     $hubsDuNoeud[$idPavillon] = [];
//                 }
                
                
//                 foreach ($articlesUtiles as $article) {
//                     if (!in_array($article, $hubsDuNoeud[$idPavillon], true)) {
//                         $hubsDuNoeud[$idPavillon][] = $article;
//                     }
//                 }
//             }
//         }

//         if (count($articlesMisAJour) === $tailleListeCourses) {
//             $meilleureDistanceTotale = $noeudCourant->distanceAccumulee;
//             $meilleureRouteFinale = $noeudCourant->cheminParcouru;
//             $meilleursHubsFinaux = $hubsDuNoeud; 
//             continue;
//         }

//         $segmentsVoisins = $accesDonnees->requetePostGisCheminsConnectes($noeudCourant->pointActuel);

//         foreach ($segmentsVoisins as $segment) {
//             $prochainPoint = $segment['point_extremite_suivant'];
//             $nouvelleDistance = $noeudCourant->distanceAccumulee + (float) $segment['longueur'];
//             $idChemin = (int) $segment['id'];
//             $cleEtat = creerCleUnique($prochainPoint, array_keys($articlesMisAJour));

//             if (array_key_exists($cleEtat, $etatsVisitesGlobaux)) {
//                 if ($nouvelleDistance >= $etatsVisitesGlobaux[$cleEtat]) {
//                     continue;
//                 }
//             }

//             $etatsVisitesGlobaux[$cleEtat] = $nouvelleDistance;

//             $nouveauNoeud = new NoeudExploration(
//                 pointActuel: $prochainPoint,
//                 cheminParcouru: [...$noeudCourant->cheminParcouru, $prochainPoint],
//                 distanceAccumulee: $nouvelleDistance,
//                 articlesTrouves: $articlesMisAJour,
//                 idDernierChemin: $idChemin,
//                 hubsVisites: $hubsDuNoeud 
//             );

//             $filePriorite->inserer($nouveauNoeud);
//         }
//     }

//     $hubsEnOrdre = [];
//     foreach ($meilleursHubsFinaux as $idHub => $articles) {
//         $hubsEnOrdre[] = [
//             'id' => $idHub,
//             'articles' => $articles
//         ];
//     }

//     return [
//         'route' => $meilleureRouteFinale,
//         'distance' => $meilleureDistanceTotale,
//         'hubs' => $hubsEnOrdre, 
//     ];
// }


function calculerDistanceHaversine(string $wkt1, string $wkt2): float {
    preg_match_all('/[-+]?[0-9]*\.?[0-9]+/', $wkt1, $p1);
    preg_match_all('/[-+]?[0-9]*\.?[0-9]+/', $wkt2, $p2);
    
    if (empty($p1[0]) || empty($p2[0])) return INF;

    $lon1 = deg2rad((float)$p1[0][0]);
    $lat1 = deg2rad((float)$p1[0][1]);
    $lon2 = deg2rad((float)$p2[0][0]);
    $lat2 = deg2rad((float)$p2[0][1]);
    
    $dlon = $lon2 - $lon1;
    $dlat = $lat2 - $lat1;
    
    $a = sin($dlat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dlon / 2) ** 2;
    $c = 2 * asin(sqrt($a));
    
    return $c * 6371000; // Distance en mètres
}

function trouverRouteOptimale(PDO $pdo, string $pointDepart, array $listeCourses): array {
    if ($listeCourses === []) {
        return ['route' => null, 'distance' => 0.0, 'hubs' => []];
    }
        
    $accesDonnees = new AccesDonneesEvenement($pdo);
    $unavailable = $accesDonnees->checkProductsAvailability($listeCourses);
    if (!empty($unavailable)) {
        return ["unavailable" => $unavailable];
    }
    
    $placeholders = implode(',', array_fill(0, count($listeCourses), '?'));
    $sqlStock = "SELECT pp.id_pavillon, LOWER(pr.libelle) AS article FROM pavillon_produit pp JOIN produit pr ON pr.id = pp.id_produit WHERE LOWER(pr.libelle) IN ($placeholders)";
    $stmtStock = $pdo->prepare($sqlStock);
    $stmtStock->execute($listeCourses);
    
    $cacheStock = [];
    foreach ($stmtStock->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cacheStock[(int) $row['id_pavillon']][] = $row['article'];
    }
    
    $cheminProche = $accesDonnees->requeteTrouverCheminLePlusProche($pointDepart);
    if ($cheminProche === null) {
        return ['route' => null, 'distance' => 0.0, 'hubs' => []];
    }
    
    $nodeA = $cheminProche['node_a']; 
    $nodeB = $cheminProche['node_b'];
    $idPremierChemin = (int) $cheminProche['id'];

    $grapheRAM = [];
    $sqlGraphe = <<<SQL
        SELECT id, 
               ST_AsText(ST_StartPoint(geom)) AS noeud_depart, 
               ST_AsText(ST_EndPoint(geom)) AS noeud_arrivee, 
               ST_Length(geom::geography) AS longueur 
        FROM chemin
    SQL;
    
    $stmtGraphe = $pdo->query($sqlGraphe);
    while ($row = $stmtGraphe->fetch(PDO::FETCH_ASSOC)) {
        $u = $row['noeud_depart'];
        $v = $row['noeud_arrivee'];
        $idChemin = (int)$row['id'];
        $longueur = (float)$row['longueur'];

        // On crée la liste d'adjacence avec les chaînes WKT comme identifiants
        $grapheRAM[$u][] = ['id' => $idChemin, 'point_extremite_suivant' => $v, 'longueur' => $longueur];
        $grapheRAM[$v][] = ['id' => $idChemin, 'point_extremite_suivant' => $u, 'longueur' => $longueur];
    }
    $stmtGraphe->closeCursor();

    $pavillonsParCheminRAM = [];
    $sqlPavillons = <<<SQL
        SELECT p.id, p.num_pavillon, c.id AS id_chemin, ST_AsText(p.geom) AS pavillon_wkt
        FROM pavillon p
        JOIN chemin c ON ST_DWithin(p.geom::geography, c.geom::geography, 5)
    SQL;
    $stmtPavillons = $pdo->query($sqlPavillons);
    while ($row = $stmtPavillons->fetch(PDO::FETCH_ASSOC)) {
        $idChemin = (int)$row['id_chemin'];
        $pavillonsParCheminRAM[$idChemin][] = [
            'id'           => (int)$row['id'],
            'num_pavillon' => $row['num_pavillon'],
            'pavillon_wkt' => $row['pavillon_wkt']
        ];
    }
    $stmtPavillons->closeCursor();
    
    $meilleureDistanceTotale = INF;
    $meilleureRouteFinale = null;
    $meilleursHubsFinaux = []; 
    $etatsVisitesGlobaux = [];
    
    $filePriorite = new FilePrioriteNoeuds();
    
    $filePriorite->inserer(new NoeudExploration($nodeA, [$pointDepart, $nodeA], 0.0, [], $idPremierChemin, []));
    $filePriorite->inserer(new NoeudExploration($nodeB, [$pointDepart, $nodeB], 0.0, [], $idPremierChemin, []));
    
    $tailleListeCourses = count($listeCourses);
    while (!$filePriorite->isEmpty()) {
        /** @var NoeudExploration $noeudCourant */
        $noeudCourant = $filePriorite->extraireMinimum();
        
        if ($noeudCourant->distanceAccumulee >= $meilleureDistanceTotale) {
            continue;
        }
        
        $articlesMisAJour = $noeudCourant->articlesTrouves;
        $hubsDuNoeud = $noeudCourant->hubsVisites; 
        
        $pavillonsProches = $pavillonsParCheminRAM[$noeudCourant->idDernierChemin] ?? [];
        
        $pointActuelSelection = $noeudCourant->pointActuel;
        usort($pavillonsProches, function($a, $b) use ($pointActuelSelection) {
            $distA = calculerDistanceHaversine($pointActuelSelection, $a['pavillon_wkt']);
            $distB = calculerDistanceHaversine($pointActuelSelection, $b['pavillon_wkt']);
            return $distA <=> $distB;
        });
        
        foreach ($pavillonsProches as $pavillon) {
            $idPavillon = $pavillon['id'];
            $articlesPavillon = $cacheStock[$idPavillon] ?? [];
            
            $articlesUtiles = array_intersect($articlesPavillon, array_diff($listeCourses, array_keys($articlesMisAJour)));
            
            if (!empty($articlesUtiles)) {
                $articlesMisAJour = ajouterTousAuSet($articlesMisAJour, $articlesPavillon);
                
                if (!isset($hubsDuNoeud[$idPavillon])) {
                    $hubsDuNoeud[$idPavillon] = [];
                }
                
                foreach ($articlesUtiles as $article) {
                    if (!in_array($article, $hubsDuNoeud[$idPavillon], true)) {
                        $hubsDuNoeud[$idPavillon][] = $article;
                    }
                }
            }
        }

        if (count($articlesMisAJour) === $tailleListeCourses) {
            $meilleureDistanceTotale = $noeudCourant->distanceAccumulee;
            $meilleureRouteFinale = $noeudCourant->cheminParcouru;
            $meilleursHubsFinaux = $hubsDuNoeud; 
            continue;
        }

        $segmentsVoisins = $grapheRAM[$noeudCourant->pointActuel] ?? [];
        
        foreach ($segmentsVoisins as $segment) {
            $prochainPoint = $segment['point_extremite_suivant'];
            $nouvelleDistance = $noeudCourant->distanceAccumulee + $segment['longueur'];
            $idChemin = $segment['id'];
            $cleEtat = creerCleUnique($prochainPoint, array_keys($articlesMisAJour), $idChemin);
            
            if (array_key_exists($cleEtat, $etatsVisitesGlobaux)) {
                if ($nouvelleDistance >= $etatsVisitesGlobaux[$cleEtat]) {
                    // var_dump($idChemin);
                    continue;
                }
            }

            $etatsVisitesGlobaux[$cleEtat] = $nouvelleDistance;

            $nouveauNoeud = new NoeudExploration(
                pointActuel: $prochainPoint,
                cheminParcouru: [...$noeudCourant->cheminParcouru, $prochainPoint],
                distanceAccumulee: $nouvelleDistance,
                articlesTrouves: $articlesMisAJour,
                idDernierChemin: $idChemin,
                hubsVisites: $hubsDuNoeud 
            );


            $filePriorite->inserer($nouveauNoeud);
        }
    }

    $hubsEnOrdre = [];
    foreach ($meilleursHubsFinaux as $idHub => $articles) {
        $hubsEnOrdre[] = [
            'id' => $idHub,
            'articles' => $articles
        ];
    }

    return [
        'route' => $meilleureRouteFinale,
        'distance' => $meilleureDistanceTotale,
        'hubs' => $hubsEnOrdre, 
    ];
}

$pdo = connect();

$pointDepartWKT = $data['startPoint']; 
// $pointDepartWKT = "POINT(47.52722293138505 -18.90960805480089)";
// $pointDepartWKT = "POINT(47.52734363079072 -18.909111982013652)";

$debut = microtime(true);

$resultat = trouverRouteOptimale($pdo, $pointDepartWKT, $listeCourses);

$fin = microtime(true);
$tempsExecution = ($fin - $debut) * 1000; 

echo json_encode($resultat);