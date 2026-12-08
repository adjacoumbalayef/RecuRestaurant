<?php

$host = 'localhost';
$baseDeDonnees = 'recu_restaurant';
$utilisateur = 'root';
$motDePasse = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$baseDeDonnees;charset=utf8mb4",
        $utilisateur,
        $motDePasse,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());

    exit(
        "Erreur de connexion à la base de données. "
        . "Vérifie que MySQL est démarré et que "
        . "la base recu_restaurant existe."
    );
}