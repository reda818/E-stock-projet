#  Mini-Projet Web POO & MySQL : **"E-Stock Pro"**

**Module :** Développement Web 2
**Objectifs pédagogiques :**
* Appliquer les principes fondamentaux de la POO : **Encapsulation, Héritage, Polymorphisme et Méthodes Magiques**.
* Sécuriser les accès aux données avec **PDO & Requêtes Préparées** (prévention des injections SQL).
* Valider, filtrer et échapper les données (prévention des failles **XSS**, validation côté serveur, pattern **Post/Redirect/Get**).
* Implémenter la persistance des données (**MySQL**) et l'exportation de données vers un fichier **CSV**.
* **(Atout)** Organiser l'application selon le patron d'architecture **MVC (Modèle – Vue – Contrôleur)** (voir section 7).

---

## 1. Structure de la Base de Données (`gestion_stock_db`)

Créez dans phpMyAdmin une base de données nommée `gestion_stock_db` (interclassement `utf8mb4_unicode_ci`), puis exécutez le script SQL suivant pour créer les 3 tables et le jeu de données initial :

```sql
USE gestion_stock_db;

-- 1. Table des Catégories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
);

-- 2. Table des Produits
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    quantite INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 5,
    categorie_id INT,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- 3. Table des Utilisateurs
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'GESTIONNAIRE') DEFAULT 'GESTIONNAIRE'
);

-- Jeu de données de test initial
INSERT INTO categories (libelle) VALUES ('Informatique'), ('Périphériques'), ('Bureautique');

-- Comptes de test (Mot de passe : password)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
('Alami', 'Sara', 'admin@estock.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN'),
('Bennani', 'Youssef', 'stock@estock.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'GESTIONNAIRE');
```

---

##  2. Modélisation POO & Classes à implémenter

Vous devez structurer votre code autour des classes suivantes :

### A. Classe `ConnexionBDD` (Singleton ou Gestionnaire PDO)
* Gère la connexion unique à la base de données via `PDO`.
* Configure les options essentielles de sécurité et de confort :
  * `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` (gestion des erreurs via `try / catch`).
  * `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`.
  * `PDO::ATTR_EMULATE_PREPARES => false` (vraies requêtes préparées natives MySQL).

### B. Classe Abstraite `Personne` & Héritage
* **`Personne` (Classe mère abstraite) :** Contient les propriétés protégées `nom`, `prenom`, `email` ainsi que leurs accesseurs.
* **`Utilisateur` (Classe fille) :** Hérite de `Personne`, ajoute `motDePasse` (haché avec `password_hash`) et `role` (`ADMIN` ou `GESTIONNAIRE`).

### C. Classe `Produit` & Encapsulation
* Attributs privés : `id`, `libelle`, `prix`, `quantite`, `seuilAlerte`, `categorie`.
* Méthodes : Constructeur, Getters/Setters (avec validation des valeurs positives pour le prix et la quantité), `estEnAlerte(): bool` (retourne `true` si `quantite <= seuilAlerte`), et réécriture de `__toString()`.

### D. Classe `StockManager` (Data Access Object - DAO)
Centralise toutes les opérations sur la base de données :
* `getAllProduits(?int $categorieId = null, ?string $recherche = null): array` : Récupère la liste des objets `Produit` (avec filtrage optionnel par catégorie et recherche par libellé).
* `getProduitById(int $id): ?Produit` : Récupère un produit spécifique pour l'édition.
* `getStatistiques(): array` : Retourne les 3 indicateurs clés du tableau de bord (`valeur_totale`, `nb_references`, `nb_alertes`) via des requêtes d'agrégation SQL (`SUM`, `COUNT`).
* `ajouterProduit(Produit $p): bool` : Insertion sécurisée via requête préparée.
* `modifierProduit(Produit $p): bool` : Mise à jour complète d'un produit (`UPDATE`) réservée à l'`ADMIN`.
* `modifierQuantite(int $idProduit, int $delta): bool` : Incrémenter/décrémenter le stock.
* `supprimerProduit(int $idProduit): bool` : Suppression sécurisée (`DELETE`) réservée aux comptes `ADMIN`.
* `exporterStockCSV(string $filename): void` : Génère le fichier CSV de l'inventaire.

---

##  3. Fonctionnalités Web & Interface

L'application web doit proposer une interface claire, soignée et sécurisée :

1. **Espace de Connexion (`login.php`) :**
   * Authentification avec vérification du mot de passe haché (`password_verify()`).
   * Stockage des informations de session (`$_SESSION['user']`) et régénération de l'ID de session (`session_regenerate_id(true)`).
2. **Tableau de Bord & Statistiques (`index.php`) :**
   * **Indicateurs Statistiques (KPIs) en haut de page :** Affichage de 3 cartes de synthèse calculées dynamiquement depuis MySQL :
     *  **Valeur financière totale du stock** (`SUM(prix * quantite)` en DH).
     *  **Nombre total de références** (`COUNT(*)`).
     *  **Nombre de produits en alerte critique** (`COUNT(*)` où `quantite <= seuil_alerte`).
   * **Barre de recherche et filtre :** Recherche par nom de produit et filtre déroulant par catégorie.
   * **Catalogue sous forme de tableau HTML ergonomique :**
     * **Alerte Visuelle :** Si un produit a `quantite <= seuilAlerte`, la ligne du tableau s'affiche en rouge/orange.
     * Boutons `+` et `-` pour ajuster rapidement les quantités en stock.
3. **Gestion des Rôles & CRUD Complet :**
   * Un `GESTIONNAIRE` peut consulter le catalogue, filtrer, exporter en CSV et ajuster les quantités (`+` / `-`).
   * Seul un `ADMIN` peut accéder aux actions **Ajouter un produit** (`ajouter.php`), **Modifier un produit** (`modifier.php`) et **Supprimer** (`supprimer.php`).
4. **Exportation des données vers CSV (`export.php`) :**
   * Génération dynamique et téléchargement immédiat de l'inventaire.

---

##  4. Bonnes Pratiques de Sécurité Exigées

Pour valider le module, les règles de sécurité suivantes doivent être strictement respectées dans tout le projet :

* **Protection contre les injections SQL :** Utilisation systématique de requêtes préparées (`prepare()`, `bindValue()` / `execute()`) pour toute requête intégrant une donnée utilisateur.
* **Protection contre les failles XSS :** Échappement obligatoire de toutes les données dynamiques affichées dans le HTML via une fonction utilitaire `e(?string $val)` reposant sur `htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8')`.
* **Validation côté serveur (PHP) :** Ne jamais se fier uniquement aux attributs HTML (`required`, `min`, `type="number"`). Vérifier les données en PHP dans un tableau `$erreurs` avant toute écriture en base.
* **Contrôle d'accès (Sessions & Rôles) :** Vérifier en haut de chaque page protégée que l'utilisateur est connecté (`isset($_SESSION['user'])`), et bloquer côté serveur toute tentative d'accès direct d'un `GESTIONNAIRE` aux pages/actions réservées à l'`ADMIN`.
* **Pattern Post / Redirect / Get (PRG) :** Après chaque action d'écriture (`INSERT`, `UPDATE`, `DELETE`), rediriger avec `header('Location: ...'); exit;` pour éviter la double exécution en cas d'actualisation (`F5`).
* **Gestion propre des exceptions :** Encadrer les opérations PDO avec `try / catch (PDOException $e)` et intercepter proprement les erreurs de contraintes (ex. code `1062` pour les doublons).

---

##  5. Fonctionnalité Spécifique : Exportation CSV

Ajoutez un bouton **" Exporter l'inventaire en CSV"** accessible sur le tableau de bord.

### Spécifications techniques de l'export CSV :
* Lors du clic sur le bouton, le script `export.php` génère un fichier téléchargeable nommé `inventaire_YYYY-MM-DD.csv` *(attention : aucun code HTML ni espace ne doit être affiché avant l'envoi des en-têtes HTTP)*.
* Le fichier doit contenir les en-têtes suivants : `ID;Libelle;Prix;Quantite;Statut;Categorie`.
* Le champ `Statut` prendra la valeur `"EN STOCK"` ou `"ALERTE STOCK"`.
* Utilisation obligatoire des en-têtes HTTP d'exportation :
  ```php
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="inventaire_' . date('Y-m-d') . '.csv"');
  ```
* Utilisation de la fonction PHP `fputcsv()` avec le séparateur point-virgule (`;`).

---

## 6. Structure de Fichiers Recommandée

Une application professionnelle doit séparer la logique métier, la configuration, la base de données et les ressources de style (CSS).

```text
e-stock-pro/
├── config/
│   └── database.php        # Connexion PDO (Classe ConnexionBDD) + helper e()
├── classes/
│   ├── Personne.php        # Classe mère abstraite
│   ├── Utilisateur.php     # Classe fille (extends Personne)
│   ├── Produit.php         # Entité Produit
│   └── StockManager.php    # Gestion BDD (CRUD, KPIs) & Export CSV
├── assets/
│   └── css/
│       └── style.css       # Feuille de style CSS (Cartes KPI, Tableaux, Alertes)
├── templates/
│   ├── header.php          # En-tête HTML, barre de navigation + inclusion CSS
│   └── footer.php          # Pied de page HTML
├── index.php               # Tableau de bord principal (KPIs + Catalogue + Filtres)
├── login.php               # Page de connexion
├── ajouter.php             # Formulaire d'ajout d'un produit (Admin)
├── modifier.php            # Formulaire de modification d'un produit (Admin)
├── supprimer.php           # Traitement POST de suppression (Admin)
├── export.php              # Script déclencheur de l'export CSV
└── logout.php              # Déconnexion et destruction de session
```

> Cette structure constitue le **minimum attendu**. Les équipes qui souhaitent aller plus loin peuvent adopter l'architecture MVC décrite ci-dessous.

---

## 7. Atout : Architecture MVC (Modèle – Vue – Contrôleur)

L'utilisation du patron **MVC** n'est pas obligatoire, mais elle constitue un **atout valorisé lors de l'évaluation**. Elle démontre votre capacité à séparer clairement les responsabilités, comme dans les frameworks professionnels (Laravel, Symfony).

### Principes à respecter
* **Modèle (Model) :** Les classes `Produit`, `Utilisateur`, `Personne` et `StockManager` gèrent les données et l'accès à la base. Aucun code HTML ni accès direct à `$_GET` / `$_POST` dans les modèles.
* **Vue (View) :** Fichiers de présentation contenant uniquement du HTML et des affichages simples (`<?= e($produit->getLibelle()) ?>`, boucles `foreach`). Aucune requête SQL ni logique métier dans les vues.
* **Contrôleur (Controller) :** Reçoit la requête, vérifie la session et le rôle, valide les données (`$erreurs`), appelle le modèle, puis choisit la vue à afficher ou effectue la redirection (PRG).
* **Point d'entrée unique (Front Controller) :** Un fichier `public/index.php` reçoit toutes les requêtes et les oriente vers le bon contrôleur selon un paramètre de route (ex. `index.php?route=produit/ajouter`).

### Structure de fichiers MVC proposée
```text
e-stock-pro/
├── config/
│   └── database.php            # Classe ConnexionBDD + helper e()
├── app/
│   ├── Models/
│   │   ├── Personne.php
│   │   ├── Utilisateur.php
│   │   ├── Produit.php
│   │   └── StockManager.php
│   ├── Controllers/
│   │   ├── AuthController.php      # login(), logout()
│   │   ├── ProduitController.php   # index(), ajouter(), modifier(), supprimer(), ajusterQuantite()
│   │   └── ExportController.php    # csv()
│   ├── Views/
│   │   ├── layout/
│   │   │   ├── header.php
│   │   │   └── footer.php
│   │   ├── auth/
│   │   │   └── login.php
│   │   └── produits/
│   │       ├── index.php           # KPIs + filtres + catalogue
│   │       ├── ajouter.php
│   │       └── modifier.php
│   └── Core/
│       ├── Router.php              # Associe une route à Contrôleur@méthode
│       └── Controller.php          # Classe mère : render(), redirect(), requireRole()
└── public/
    ├── index.php                   # Front Controller (seul fichier accessible)
    └── assets/css/style.css
```

### Éléments appréciés en plus
* Une classe mère abstraite `Controller` qui regroupe les méthodes communes (`render()`, `redirect()`, `requireLogin()`, `requireRole('ADMIN')`).
* Le contrôle d'accès par rôle centralisé dans le contrôleur, et non répété dans chaque vue.
* L'autoloading des classes (`spl_autoload_register()` ou Composer avec PSR-4) à la place des `require` multiples.
* Seul le dossier `public/` exposé au serveur web, les dossiers `app/` et `config/` restant inaccessibles depuis le navigateur.

> **Important :** Toutes les exigences de sécurité de la section 4 (requêtes préparées, `e()`, validation serveur, PRG, contrôle des rôles, `try / catch`) restent obligatoires dans la version MVC.