# ERP - Gestion d'entreprise (PHP / MySQL)

Un ERP simple et complet pour gérer ton entreprise : **Clients (CRM)**, **Stock/Inventaire**, **Ventes/Facturation**, **Achats/Fournisseurs** et **RH/Employés**, avec notifications automatiques et mode sombre/clair.

## 🧩 Fonctionnalités

- **Authentification** avec 2 rôles : `admin` (accès total) et `employé` (accès limité — pas d'accès au module RH, pas de suppression).
- **Clients (CRM)** : fiche client, recherche, historique.
- **Stock / Inventaire** : produits, catégories, mouvements d'entrée/sortie, alertes de stock bas automatiques.
- **Ventes / Facturation** : création de factures avec lignes de produits, calcul automatique HT/TVA/TTC, changement de statut (brouillon, envoyée, payée, en retard, annulée), impression, décrémentation automatique du stock à la création.
- **Achats / Fournisseurs** : fournisseurs, commandes d'achat, réception de commande qui incrémente automatiquement le stock.
- **RH / Employés** : fiches employés, salaires, masse salariale (réservé aux admins).
- **Analyses & Data** : tableau de bord statistique (admin) — chiffre d'affaires vs achats par mois, répartition des factures par statut, top produits vendus, top clients, valeur du stock par catégorie, marge brute estimée, panier moyen. Graphiques via Chart.js.
- **Comptes utilisateurs** : création de comptes de connexion (admin/employé) séparés des fiches RH — permet à un employé de se connecter à l'ERP avec un accès limité.
- **Notifications automatiques** : stock bas, factures en retard, commandes fournisseur en attente depuis + de 7 jours — affichées dans une cloche en haut à droite, avec badge de compteur.
- **Mode sombre / clair** : bouton 🌓 dans la barre du haut (et sur la page de connexion), préférence sauvegardée dans le navigateur.
- **Police Trebuchet MS** dans toute l'application.

## ⚙️ Installation

1. **Créer la base de données** : importe le fichier `database/erp.sql` dans MySQL (via phpMyAdmin ou en ligne de commande) :
   ```bash
   mysql -u root -p < database/erp.sql
   ```

2. **Configurer la connexion** : ouvre `config/database.php` et adapte si besoin :
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'erp_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('NOM_ENTREPRISE', 'Mon Entreprise'); // personnalise le nom affiché
   ```

3. **Placer les fichiers** sur ton serveur (WAMP/XAMPP/MAMP ou hébergement). Si tu places le dossier dans un sous-dossier nommé différemment de `erp`, ou à la racine du site, adapte cette ligne dans `includes/auth_check.php` :
   ```php
   define('BASE_URL', '/erp'); // ex: '' si à la racine, ou '/mon-dossier'
   ```

4. **Créer ton compte administrateur** : va sur `install.php` dans ton navigateur (ex: `http://localhost/erp/install.php`), remplis le formulaire, puis **supprime ce fichier du serveur** une fois le compte créé (sécurité).

5. **Connecte-toi** sur `login.php` avec le compte que tu viens de créer.

## 📊 Dépendance externe

Le module **Analyses & Data** utilise la librairie **Chart.js** chargée depuis un CDN (cdnjs.cloudflare.com). Le serveur qui héberge l'ERP n'a pas besoin d'accès internet, mais **le navigateur de l'utilisateur** doit pouvoir y accéder pour que les graphiques s'affichent.

## 🔒 Sécurité

- Mots de passe hashés avec `password_hash()` (bcrypt).
- Requêtes SQL préparées (PDO) partout — aucune injection SQL possible.
- Protection CSRF sur tous les formulaires de modification.
- Le module RH et les suppressions sont réservés au rôle `admin`.

## 📁 Structure du projet

```
erp/
├── config/database.php        → connexion MySQL
├── includes/                  → header, sidebar, footer, auth, notifications, fonctions
├── assets/css/style.css       → thème clair/sombre + police Trebuchet MS
├── assets/js/script.js        → thème, notifications AJAX, modales
├── api/notifications.php      → endpoint AJAX des notifications
├── modules/
│   ├── clients/                (CRM)
│   ├── stock/                  (produits, catégories, mouvements)
│   ├── ventes/                 (factures)
│   ├── achats/                 (fournisseurs, commandes)
│   ├── analyses/                (statistiques & graphiques — admin)
│   ├── utilisateurs/             (comptes de connexion — admin)
│   └── rh/                     (employés — admin uniquement)
├── database/erp.sql           → schéma + données de démo
├── install.php                → création du 1er compte admin (à supprimer après usage)
├── login.php / logout.php
└── index.php                  → tableau de bord
```

## 🚀 Pistes d'amélioration possibles

- Export PDF des factures (au lieu de l'impression navigateur).
- Envoi d'emails automatiques (relances de factures en retard).
- Graphiques d'évolution du chiffre d'affaires sur le tableau de bord.
- Gestion des congés / présences dans le module RH.
- Gestion multi-devises / multi-TVA.

N'hésite pas à me demander d'ajouter une de ces fonctionnalités, ou tout autre besoin spécifique à ton entreprise !
