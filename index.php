<!DOCTYPE html>
<html lang="fr" class="dark-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pavillon</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.css" />
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/img/icon.png">
</head>
<body>

    <div class="app-container">
        <div id="formPopup" class="popup-overlay">
            <div class="popup-content">
                <span id="closePopupBtn" class="close-btn">&times;</span>
                
                <h2>Saisie de la liste de courses</h2>
                <form id="myForm" class="form-premium">
                    <div class="input-group">
                        <input type="text" id="product-input" placeholder="Ex: Riz, Huile, PPN..." list="list">
                        <datalist id='list'></datalist>
                        <button type="button" id="btn-add-product">Ajouter</button>
                    </div>

                    <ul id="product-list" class="dynamic-product-list">
                        </ul>
                    
                    <button type="submit" class="btn-submit-course">Calculer l'itinéraire</button>
                </form>
            </div>
        </div>
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Options & Filtres</h2>
                <button id="theme-toggle" class="theme-toggle-btn" aria-label="Changer de thème">
                    <div class="icon-container">
                        <img src="assets/img/sun.png" class="theme-icon sun-icon" alt="Mode Clair">
                        <img src="assets/img/moon.png" class="theme-icon moon-icon" alt="Mode Sombre">
                    </div>
                </button>
            </div>

            <div class="action-section">
                <button id="openPopupBtn" class="btn-primary">
                    Saisir une course
                </button>

            </div>

            <hr class="separator">

            <form id="filter-form" class="filter-form">
                <div class="form-group">
                    <label for="filter-category">Catégorie produit</label>
                    <select id="filter-category" name="category">
                        <option value="">Toutes les catégories</option>
                        <option value="alimentation">Alimentation</option>
                        <option value="electronique">Électronique</option>
                        <option value="pharmacie">Pharmacie</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="filter-product">Produit spécifique</label>
                    <input type="text" id="filter-product" name="product" placeholder="Ex: Pain, Smartphone...">
                </div>

                <div class="form-group">
                    <label>Heure d'ouverture</label>
                    <div class="range-inputs">
                        <input type="time" id="open-min" name="open_min" title="Heure d'ouverture min">
                        <span>à</span>
                        <input type="time" id="open-max" name="open_max" title="Heure d'ouverture max">
                    </div>
                </div>

                <div class="form-group">
                    <label>Heure de fermeture</label>
                    <div class="range-inputs">
                        <input type="time" id="close-min" name="close_min" title="Heure de fermeture min">
                        <span>à</span>
                        <input type="time" id="close-max" name="close_max" title="Heure de fermeture max">
                    </div>
                </div>

                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="filter-available" name="available_now">
                        <span>Ouvert actuellement</span>
                    </label>
                </div>

                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="filter-delivery" name="has_delivery">
                        <span>Option de livraison</span>
                    </label>
                </div>

                <button type="submit" class="btn-submit">Appliquer les filtres</button>
            </form>
        </aside>

        <main class="map-container">
            <div id="map"></div>
        </main>
    </div>
    <div id="loading-overlay" class="loading-overlay">
        <div class="loading-box">
            <div class="spinner"></div>
            <p class="loading-text">Calcul de l'itinéraire...</p>
            <p class="loading-text">Ceci peut prendre plusieurs minutes selon votre course...</p>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.js"></script>
    <script src="assets/js/script.js"></script>
    <script src="assets/js/map.js"></script>
    
    <script>
        // À remplacer dans votre bloc de script
        const themeToggle = document.getElementById('theme-toggle');

        themeToggle.addEventListener('click', () => {
            // Alterne la classe sur l'élément racine <html>
            document.documentElement.classList.toggle('dark-mode');
            
            // Optionnel : Sauvegarder la préférence de l'utilisateur
            const isDark = document.documentElement.classList.contains('dark-mode');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });

    </script>
</body>
</html>