<?php
/**
 * Connexion à la base de données MySQL via PDO
 * Modifie ces constantes selon ton environnement (hébergement, WAMP/XAMPP/local, etc.)
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'erp_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Nom de l'entreprise affiché dans l'ERP (personnalisable)
define('NOM_ENTREPRISE', 'Mon Entreprise');

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . htmlspecialchars($e->getMessage()));
}
