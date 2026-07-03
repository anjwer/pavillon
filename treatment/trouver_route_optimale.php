<?php
declare(strict_types=1);
require '../inc/connect.php';
header("Content-Type: application/json");

final class NoeudExploration
{
    /** @param string[] $cheminParcouru */
    public function __construct(
        public string $pointActuel,              
        public array $cheminParcouru,             
        public float $distanceAccumulee,          
        public array $articlesTrouves,
        public ?int $idDernierChemin = null           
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
        $sql = <<<SQL
            SELECT p.id, p.num_pavillon
            FROM pavillon p
            JOIN chemin c ON ST_DWithin(p.geom::geography, c.geom::geography, 0.1)
            WHERE c.id = :id_chemin;
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_chemin' => $idChemin]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function requeteTrouverCheminLePlusProche(string $pointClic): ?array
    {
        // Recherche le segment le plus proche du clic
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
}


function creerCleUnique(string $point, array $articlesTrouves): string
{
    $articlesTries = $articlesTrouves;
    sort($articlesTries);

    return $point . '-' . implode(',', $articlesTries);
}


function ajouterTousAuSet(array $ensemble, array $elements): array
{
    foreach ($elements as $element) {
        $ensemble[$element] = true;
    }

    return $ensemble;
}


function trouverRouteOptimale(PDO $pdo, string $pointDepart, array $listeCourses): array {
    if ($listeCourses === []) {
        return ['route' => null, 'distance' => 0.0];
    }
        
    $accesDonnees = new AccesDonneesEvenement($pdo);
    
    $placeholders = implode(',', array_fill(0, count($listeCourses), '?'));
    $sqlStock = <<<SQL
    SELECT pp.id_pavillon, pr.libelle AS article
    FROM pavillon_produit pp
    JOIN produit pr ON pr.id = pp.id_produit
    WHERE pr.libelle IN ($placeholders)
    SQL;
    
    $stmtStock = $pdo->prepare($sqlStock);
    $stmtStock->execute($listeCourses);
    
    $cacheStock = [];
    foreach ($stmtStock->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cacheStock[(int) $row['id_pavillon']][] = $row['article'];
    }
        
    $cheminProche = $accesDonnees->requeteTrouverCheminLePlusProche($pointDepart);
    if ($cheminProche === null) {
        return ['route' => null, 'distance' => 0.0];
    }

    $nodeA = $cheminProche['node_a'];
    $nodeB = $cheminProche['node_b'];
    $idPremierChemin = (int) $cheminProche['id'];
        
    $meilleureDistanceTotale = INF;
    $meilleureRouteFinale = null;
    $etatsVisitesGlobaux = [];
        
    $filePriorite = new FilePrioriteNoeuds();
        
    $noeudInitialA = new NoeudExploration(
        pointActuel: $nodeA,
        cheminParcouru: [$pointDepart, $nodeA],
        distanceAccumulee: 0.0,
        articlesTrouves: [],
        idDernierChemin: $idPremierChemin
    );

    $noeudInitialB = new NoeudExploration(
        pointActuel: $nodeB,
        cheminParcouru: [$pointDepart, $nodeB],
        distanceAccumulee: 0.0,
        articlesTrouves: [],
        idDernierChemin: $idPremierChemin
    );

    $filePriorite->inserer($noeudInitialA);
    $filePriorite->inserer($noeudInitialB);
            
    $tailleListeCourses = count($listeCourses);
            
    while (!$filePriorite->isEmpty()) {
        /** @var NoeudExploration $noeudCourant */
        $noeudCourant = $filePriorite->extraireMinimum();
                
        if ($noeudCourant->distanceAccumulee >= $meilleureDistanceTotale) {
            continue;
        }

        $articlesMisAJour = $noeudCourant->articlesTrouves;
        $pavillonsProches = $accesDonnees->requetePostGisPavillonsACote($noeudCourant->pointActuel, $noeudCourant->idDernierChemin);
        
        foreach ($pavillonsProches as $pavillon) {
            $articlesPavillon = $cacheStock[(int) $pavillon['id']] ?? [];
            $articlesMisAJour = ajouterTousAuSet($articlesMisAJour, $articlesPavillon);
        }

        if (count($articlesMisAJour) === $tailleListeCourses) {
            $meilleureDistanceTotale = $noeudCourant->distanceAccumulee;
            $meilleureRouteFinale = $noeudCourant->cheminParcouru;
            continue;
        }

        $segmentsVoisins = $accesDonnees->requetePostGisCheminsConnectes($noeudCourant->pointActuel);

        foreach ($segmentsVoisins as $segment) {
            $prochainPoint = $segment['point_extremite_suivant'];
            $nouvelleDistance = $noeudCourant->distanceAccumulee + (float) $segment['longueur'];
            $idChemin = (int) $segment['id'];
            $cleEtat = creerCleUnique($prochainPoint, array_keys($articlesMisAJour));

            if (array_key_exists($cleEtat, $etatsVisitesGlobaux)) {
                if ($nouvelleDistance >= $etatsVisitesGlobaux[$cleEtat]) {
                    continue;
                }
            }

            $etatsVisitesGlobaux[$cleEtat] = $nouvelleDistance;

            $nouveauNoeud = new NoeudExploration(
                pointActuel: $prochainPoint,
                cheminParcouru: [...$noeudCourant->cheminParcouru, $prochainPoint],
                distanceAccumulee: $nouvelleDistance,
                articlesTrouves: $articlesMisAJour,
                idDernierChemin: $idChemin
            );

            $filePriorite->inserer($nouveauNoeud);
        }
    }

    return [
        'route' => $meilleureRouteFinale,
        'distance' => $meilleureDistanceTotale,
    ];
}

$pdo = connect();
// Remplace par le "point_depart" de l'étape 1
$pointDepartWKT = 'POINT(47.52684205770493 -18.90867934444312)'; 

// On demande le produit fictif qu'on vient de créer
$listeArticlesRecherches = ['Produit-Test-Alpha']; 

// echo "Démarrage du test de l'algorithme...\n";
$debut = microtime(true);

$resultat = trouverRouteOptimale($pdo, $pointDepartWKT, $listeArticlesRecherches);

$fin = microtime(true);
$tempsExecution = ($fin - $debut) * 1000; // En millisecondes

echo json_encode($resultat);

// ---------------------------------------------------------------------
// Exemple d'utilisation
// ---------------------------------------------------------------------
/*
$pdo = new PDO('pgsql:host=localhost;dbname=evenement', 'user', 'password', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$resultat = trouverRouteOptimale($pdo, 'POINT(2.3522 48.8566)', ['T-shirt', 'Casquette', 'Sac']);

if ($resultat['route'] !== null) {
    echo "Distance optimale : {$resultat['distance']} m\n";
    echo "Route : " . implode(' -> ', $resultat['route']) . "\n";
} else {
    echo "Aucune route trouvée permettant de récupérer tous les articles.\n";
}
*/