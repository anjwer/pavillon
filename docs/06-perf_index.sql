CREATE INDEX idx_product_name_lower ON produit(LOWER(libelle));
CREATE INDEX idx_pavillon_geom ON pavillon USING gist (geom);