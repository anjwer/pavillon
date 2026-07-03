## Structure

```
Structure NoeudExploration {
    point_actuel: Point        // Coordonnées ou ID de l'intersection actuelle
    chemin_parcouru: Liste     // Liste des segments de route visités
    distance_accumulee: Réel   // Distance totale parcourue jusqu'ici
    articles_trouves: Ensemble // Liste des articles déjà récupérés
}
```
## Pseudo_code
```
Fonction TrouverRouteOptimale(point_depart, liste_courses)
Début
    // 1. Initialisation des variables globales de contrôle
    Meilleure_Distance_Totale = Infini
    Meilleure_Route_Finale = Vide

    // 2. Initialisation du dictionnaire de mémoïsation pour les demi-tours et boucles
    // Clé: "ID_Point-Articles_Trouves" -> Valeur: Plus_Petite_Distance_Trouvee
    Etats_Visites_Globaux = NouveauDictionnaire()

    // 3. Création de la file de priorité (triée par la plus petite distance_accumulee)
    File_Priorite = NouvelleFilePriorite()

    // 4. Création du point de départ de l'exploration
    Noeud_Initial = Nouveau NoeudExploration(
        point_actuel = point_depart,
        chemin_parcouru = [point_depart],
        distance_accumulee = 0,
        articles_trouves = EnsembleVide()
    )
    File_Priorite.Inserer(Noeud_Initial)

    // 5. Boucle principale d'exploration
    Tant Que File_Priorite n'est pas vide Faire
        
        Noeud_Courant = File_Priorite.ExtraireMinimum()

        // RÈGLE D'ÉLAGAGE (Branch and Bound)
        // Si ce chemin est déjà plus long que la meilleure route complète trouvée, on abandonne cette branche.
        Si Noeud_Courant.distance_accumulee >= Meilleure_Distance_Totale Alors
            Continuer // Passe au nœud suivant dans la file, ignore celui-ci
        Fin Si

        // COLLECTE : Vérifier si des magasins sont à côté de la position actuelle
        Magasins_Proches = Requete_PostGIS_Magasins_A_Cote(Noeud_Courant.point_actuel)
        Pour Chaque magasin Dans Magasins_Proches Faire
            Articles_Magasin = ObtenirArticlesPresents(magasin, liste_courses)
            Noeud_Courant.articles_trouves.AjouterTous(Articles_Magasin)
        Fin Pour

        // CONDITION DE SUCCÈS : Tous les articles sont trouvés !
        Si Noeud_Courant.articles_trouves.Taille() == liste_courses.Taille() Alors
            // On a trouvé une route complète valide. Comme la file extrait par minimum,
            // c'est potentiellement la meilleure, mais on met à jour notre référence.
            Meilleure_Distance_Totale = Noeud_Courant.distance_accumulee
            Meilleure_Route_Finale = Noeud_Courant.chemin_parcouru
            Continuer
        Fin Si

        // EXPLORATION : Trouver les segments de route connectés
        Segments_Voisins = Requete_PostGIS_Segments_Connectes(Noeud_Courant.point_actuel)

        Pour Chaque segment Dans Segments_Voisins Faire
            Prochain_Point = segment.Point_Extremite_Suivant
            
            // Calcul du nouveau coût cumulé pour ce voisin
            Nouvelle_Distance = Noeud_Courant.distance_accumulee + segment.longueur

            // GESTION DES DEMI-TOURS ET BOUCLES (Mémoïsation de l'état)
            // On crée une clé unique combinant le point de destination et les articles possédés à cet instant
            Cle_Etat = CréerCleUnique(Prochain_Point, Noeud_Courant.articles_trouves)

            // On vérifie si on est déjà passé par ce POINT exact avec EXACTEMENT le même inventaire
            Si ExisteDans(Etats_Visites_Globaux, Cle_Etat) Alors
                // Si le chemin actuel pour y revenir est plus long ou identique, on coupe la branche
                Si Nouvelle_Distance >= Etats_Visites_Globaux[Cle_Etat] Alors
                    Continuer
                Fin Si
            Fin Si

            // Enregistrement ou mise à jour de la distance minimale pour cet état
            Etats_Visites_Globaux[Cle_Etat] = Nouvelle_Distance

            // Création du sous-nœud pour la suite de l'exploration
            Nouveau_Noeud = Nouveau NoeudExploration(
                point_actuel = Prochain_Point,
                chemin_parcouru = Noeud_Courant.chemin_parcouru + [Prochain_Point],
                distance_accumulee = Nouvelle_Distance,
                articles_trouves = Cloner(Noeud_Courant.articles_trouves) // Copie profonde du set
            )

            File_Priorite.Inserer(Nouveau_Noeud)
        Fin Pour

    Fin Tant Que

    // 6. Retourner le résultat final optimal
    Retourner Meilleure_Route_Finale, Meilleure_Distance_Totale
Fin
```

## Requetes

```sql
-- Récupère les segments de route qui touchent l'intersection actuelle
SELECT id, ST_Length(geom) as longueur, 
       CASE WHEN ST_StartPoint(geom) = :point_actuel THEN ST_EndPoint(geom)
            ELSE ST_StartPoint(geom) END as Point_Extremite_Suivant
FROM routes
WHERE ST_Touches(geom, :point_actuel);
```

```sql
-- Trouve les magasins à moins de 15 mètres de l'intersection ou du segment actuel
SELECT m.id, m.nom 
FROM magasins m
WHERE ST_DWithin(m.geom, :point_actuel, 15);
```