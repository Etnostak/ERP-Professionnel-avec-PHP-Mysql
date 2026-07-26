<?php
/**
 * Système de notifications automatiques.
 * Vérifie certains évènements métier (stock bas, factures en retard...)
 * et crée une notification si elle n'existe pas déjà (déduplication via `reference`).
 */

function creer_notification_si_absente(PDO $pdo, $titre, $message, $type, $lien, $reference, $user_id = null) {
    $stmt = $pdo->prepare("SELECT id FROM notifications WHERE reference = ? AND lu = 0");
    $stmt->execute([$reference]);
    if ($stmt->fetch()) {
        return; // déjà notifié et non lue, on n'en crée pas une deuxième
    }
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, titre, message, type, lien, reference) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$user_id, $titre, $message, $type, $lien, $reference]);
}

function verifier_et_generer_notifications(PDO $pdo) {
    // 1. Produits en stock bas
    $stmt = $pdo->query("SELECT id, nom, quantite_stock, seuil_alerte FROM produits WHERE quantite_stock <= seuil_alerte");
    foreach ($stmt->fetchAll() as $produit) {
        creer_notification_si_absente(
            $pdo,
            'Stock faible',
            "Le produit « {$produit['nom']} » n'a plus que {$produit['quantite_stock']} unité(s) en stock.",
            'warning',
            BASE_URL . '/modules/stock/produits.php',
            'stock_' . $produit['id']
        );
    }

    // 2. Factures en retard (date d'échéance dépassée et non payées)
    $stmt = $pdo->query("SELECT id, numero_facture, date_echeance FROM factures
                         WHERE statut IN ('envoyee') AND date_echeance IS NOT NULL AND date_echeance < CURDATE()");
    foreach ($stmt->fetchAll() as $facture) {
        $pdo->prepare("UPDATE factures SET statut = 'en_retard' WHERE id = ?")->execute([$facture['id']]);
        creer_notification_si_absente(
            $pdo,
            'Facture en retard',
            "La facture {$facture['numero_facture']} est en retard de paiement depuis le " . formater_date($facture['date_echeance']) . ".",
            'danger',
            BASE_URL . '/modules/ventes/facture.php?id=' . $facture['id'],
            'facture_retard_' . $facture['id']
        );
    }

    // 3. Commandes fournisseur en attente depuis plus de 7 jours
    $stmt = $pdo->query("SELECT id, numero, date_commande FROM commandes_achat
                         WHERE statut = 'en_attente' AND date_commande < DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    foreach ($stmt->fetchAll() as $commande) {
        creer_notification_si_absente(
            $pdo,
            'Commande fournisseur en attente',
            "La commande {$commande['numero']} est en attente depuis plus de 7 jours.",
            'info',
            BASE_URL . '/modules/achats/commande.php?id=' . $commande['id'],
            'commande_attente_' . $commande['id']
        );
    }
}

function recuperer_notifications(PDO $pdo, $limite = 15) {
    $stmt = $pdo->prepare("SELECT * FROM notifications ORDER BY lu ASC, date_creation DESC LIMIT ?");
    $stmt->bindValue(1, (int)$limite, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function compter_notifications_non_lues(PDO $pdo) {
    return (int)$pdo->query("SELECT COUNT(*) as total FROM notifications WHERE lu = 0")->fetch()['total'];
}
