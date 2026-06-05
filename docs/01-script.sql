create database pavillon;

\c pavillon;
create extension postgis;

create table categorie_produit(
    id serial primary key,
    libelle varchar(100) 
);

create table produit(
    id int primary key auto_increment,
    libelle varchar(100),
    id_categorie_produit int references(categorie_produit)
);


-- create table batiment(
--     id int primary key auto_increment,
--     num_pavillon int unique, -- pavillon 1 
-- );

create table pavillon(
    id int primary key auto_increment,
    heure_ouverture time,
    heure_fermeture time,
    num_pavillon int unique, -- pavillon 1 
    geom geom
);

create table stand_categorie(
    id int primary key auto_increment,
    id_pavillon int references(pavillon),
    id_produit int references(produit)
);

create table chemin(
    id int primary key auto_increment,
    geom geom
);