const popup = document.getElementById('formPopup');
const openBtn = document.getElementById('openPopupBtn');
const closeBtn = document.getElementById('closePopupBtn');
const form = document.getElementById('myForm');

const productInput = document.getElementById('product-input');
const btnAddProduct = document.getElementById('btn-add-product');
const productList = document.getElementById('product-list');

// Tableau pour stocker la liste de courses en mémoire
let listeCourses = [];

// Fonction pour ouvrir le popup
function openPopup() {
    popup.classList.add('active');
}

// Fonction pour fermer le popup
function closePopup() {
    popup.classList.remove('active');
}

// Événements au clic pour l'ouverture/fermeture
openBtn.addEventListener('click', openPopup);
closeBtn.addEventListener('click', closePopup);

// Fermer aussi le popup si l'utilisateur clique en dehors du formulaire
window.addEventListener('click', (e) => {
    if (e.target === popup) {
        closePopup();
    }
});

// --- GESTION DYNAMIQUE DE LA LISTE DE COURSES ---

// Fonction pour ajouter un produit
btnAddProduct.addEventListener('click', () => {
    const productName = productInput.value.trim();
    
    if (productName === "") return;

    // Ajouter au tableau logique
    listeCourses.push(productName);

    // Création de l'élément de liste (LI)
    const li = document.createElement('li');
    li.className = 'product-item';
    li.innerHTML = `
        <span>${productName}</span>
        <button type="button" class="btn-remove-product">&times;</button>
    `;

    // Gestion de la suppression de la ligne
    li.querySelector('.btn-remove-product').addEventListener('click', () => {
        listeCourses = listeCourses.filter(item => item !== productName);
        li.remove();
    });

    productList.appendChild(li);
    productInput.value = ""; // Réinitialise le champ
    productInput.focus();
});

// Permettre d'ajouter en appuyant sur "Entrée"
productInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
        e.preventDefault();
        btnAddProduct.click();
    }
});

productInput.addEventListener("input", function(e) {
    fetchProductsApi();
});

const datalist = document.getElementById("list");

function fetchProductsApi(label) {
    datalist.innerHTML = "";
    const value = productInput.value;
    if(value.length >= 3) {
        fetch(`http://localhost/pavillon/treatment/api-produits.php?label=${value}`, {
            method: "GET"
        }).then(res => {
            return res.json();
        }).then(json => {
            json.forEach(el => {
                const option = document.createElement("option");
                option.innerText = el.libelle;
                option.value = el.libelle;
                datalist.append(option);
            });
        });
    }
}

function waitMapClick() {
    return new Promise((resolve) => {
        document.getElementById('map').style.cursor = 'crosshair';
        alert("Veuillez cliquer sur la carte pour définir votre point de départ !");

        map.once('click', (e) => {
            document.getElementById('map').style.cursor = '';
            
            resolve(e.latlng);
        });
    });
}

// Lors de la validation finale de l'itinéraire
// form.addEventListener('submit', (e) => {
//     e.preventDefault();
    
//     if (listeCourses.length === 0) {
//         alert("Votre liste de courses est vide !");
//         return;
//     }

//     console.log("Envoi de la liste de courses à l'API via POST...", listeCourses);
    
//     // Fermer le popup pour laisser l'utilisateur voir la carte
//     closePopup();

//     fetch('http://localhost/pavillon/treatment/trouver_route_optimale.php', {
//         method: 'POST',
//         headers: {
//             'Content-Type': 'application/json'
//         },
//         body: JSON.stringify({
//             listeCourses: listeCourses
//             // Tu peux aussi ajouter le 'pointDepart' ici si nécessaire
//         })
//     })
//     .then(reponse => {
//         if (!reponse.ok) throw new Error("Erreur réseau du serveur PHP");
//         return reponse.json();
//     })
//     .then(resultat => {
//         // Ici, tu mets toute la logique d'affichage sur la carte qu'on a construite avant
//         // (nettoyerCarte, L.polyline, map.eachLayer pour mettre en évidence les hubs, etc.)
//         console.log("Itinéraire reçu avec succès :", resultat);
        
//         // Exemple d'appel de ta logique d'affichage (si tu l'as isolée dans une fonction) :
//         // afficherItineraireSurCarte(resultat);
//     })
//     .catch(erreur => {
//         console.error("Erreur de liaison avec l'algorithme :", erreur);
//         alert("Impossible de calculer l'itinéraire.");
//     });
// });