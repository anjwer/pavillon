```sql
SELECT 
    ST_AsText(ST_StartPoint(geom)) AS point_depart,
    ST_AsText(ST_EndPoint(geom)) AS point_suivant,
    id AS id_chemin
FROM chemin 
LIMIT 3;
```

### Point de depart
POINT(47.526254653931 -18.907684654406)

### Fausse insertion
```sql
INSERT INTO categorie_produit (id, libelle) VALUES (1, 'CATEGORIE');

-- 1. Insérer un produit de test
INSERT INTO produit (id, libelle, id_categorie_produit) 
VALUES (999, 'Produit-Test-Alpha', 1);

-- 2. Insérer un faux pavillon situé exactement sur le point suivant du réseau
-- (Remplace POINT(47.525 -18.903) par la valeur de "point_suivant" obtenue à l'étape 1)
INSERT INTO pavillon (id, num_pavillon, geom)
VALUES (999, 1000, ST_GeomFromText('POINT(47.5262563504029 -18.90768097249099)', 4326));

-- Ré-associe le produit si besoin (si la contrainte de clé étrangère n'a pas tout supprimé)
INSERT INTO pavillon_produit (id, id_pavillon, id_produit) VALUES (999, 999, 999) 
ON CONFLICT DO NOTHING;

UPDATE pavillon SET geom=ST_GeomFromText('POINT(47.527566254138954 -18.908740243640946)', 4326);