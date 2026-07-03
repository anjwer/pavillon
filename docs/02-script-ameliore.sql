-- Création de la base de données (À exécuter séparément si nécessaire)
-- CREATE DATABASE pavillon;
-- \c pavillon;

-- Activation de l'extension PostGIS
CREATE EXTENSION IF NOT EXISTS postgis;

-- 1. Catégorie de produit
CREATE TABLE categorie_produit (-- Création de la base de données (À exécuter séparément si nécessaire)
-- CREATE DATABASE pavillon;
-- \c pavillon;

-- Activation de l'extension PostGIS
CREATE EXTENSION IF NOT EXISTS postgis;

-- 1. Catégorie de produit
CREATE TABLE categorie_produit (
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL
);

-- 2. Produit (Correction AUTO_INCREMENT et REFERENCES)
CREATE TABLE produit (
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    id_categorie_produit INT REFERENCES categorie_produit(id) ON DELETE SET NULL
);

-- 3. Pavillon (Géométrie optimisée en POLYGON)
CREATE TABLE pavillon (
    id SERIAL PRIMARY KEY,
    num_pavillon INT UNIQUE NOT NULL, -- ex: pavillon 1 
    heure_ouverture TIME,
    heure_fermeture TIME,
    lng FLOAT,
    lat FLOAT,
    -- Utilisation d'un Polygone en coordonnées GPS (4326) pour délimiter le pavillon
    geom geometry(Point, 4326) 
);

CREATE TABLE public.chemin (
    id bigint,
    geom public.geometry
);

-- Index spatial pour booster les requêtes géographiques sur les pavillons
CREATE INDEX idx_pavillon_geom ON pavillon USING gist(geom);

-- 4. Table d'association Stand/Catégorie (Correction des clés étrangères)
CREATE TABLE pavillon_produit (
    id SERIAL PRIMARY KEY,
    id_pavillon INT REFERENCES pavillon(id) ON DELETE CASCADE,
    id_produit INT REFERENCES produit(id) ON DELETE CASCADE
);

-- 5. Chemins / Réseau routier (Optimisé pour le calcul d'itinéraires)
-- CREATE TABLE chemin (
--     id SERIAL PRIMARY KEY,
--     nom VARCHAR(100), -- Optionnel: nom de l'allée
    
--     -- Colonnes essentielles pour du routage (ex: pgRouting)
--     source INT,       -- ID du nœud de début
--     target INT,       -- ID du nœud de fin
--     cout DOUBLE PRECISION, -- Longueur ou temps de parcours
    
--     -- Utilisation de LineString (une suite de points formant une ligne)
--     geom geometry(LineString, 4326)
-- );

-- Index spatial pour le réseau de chemins
CREATE INDEX idx_chemin_geom ON chemin USING gist(geom);
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL
);

-- 2. Produit (Correction AUTO_INCREMENT et REFERENCES)
CREATE TABLE produit (
    id SERIAL PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    id_categorie_produit INT REFERENCES categorie_produit(id) ON DELETE SET NULL
);

-- 3. Pavillon (Géométrie optimisée en POLYGON)
CREATE TABLE pavillon (
    id SERIAL PRIMARY KEY,
    num_pavillon INT UNIQUE NOT NULL, -- ex: pavillon 1 
    heure_ouverture TIME,
    heure_fermeture TIME,
    -- Utilisation d'un Polygone en coordonnées GPS (4326) pour délimiter le pavillon
    geom geometry(Polygon, 4326) 
);

-- Index spatial pour booster les requêtes géographiques sur les pavillons
CREATE INDEX idx_pavillon_geom ON pavillon USING gist(geom);

-- 4. Table d'association Stand/Catégorie (Correction des clés étrangères)
CREATE TABLE pavillon_produit (
    id SERIAL PRIMARY KEY,
    id_pavillon INT REFERENCES pavillon(id) ON DELETE CASCADE,
    id_produit INT REFERENCES produit(id) ON DELETE CASCADE
);

-- 5. Chemins / Réseau routier (Optimisé pour le calcul d'itinéraires)
CREATE TABLE chemin (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(100), -- Optionnel: nom de l'allée
    
    -- Colonnes essentielles pour du routage (ex: pgRouting)
    source INT,       -- ID du nœud de début
    target INT,       -- ID du nœud de fin
    cout DOUBLE PRECISION, -- Longueur ou temps de parcours
    
    -- Utilisation de LineString (une suite de points formant une ligne)
    geom geometry(LineString, 4326)
);

-- Index spatial pour le réseau de chemins
CREATE INDEX idx_chemin_geom ON chemin USING gist(geom);