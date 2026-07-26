<?php
/**
 * Bibliothèque d'icônes SVG monochromes (traits fins).
 * Utilise "currentColor" : blanches sur fond sombre (barre latérale), sombres sur fond clair.
 * Usage : echo icone('cloche', 20);
 */
function icone($nom, $taille = 18) {
    $icones = [
        'entreprise' => '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 21v-4h6v4"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1"/>',
        'theme' => '<path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a7 7 0 0 0 10.5 10.5z"/>',
        'cloche' => '<path d="M6 8a6 6 0 0 1 12 0v5l1.5 2.5h-15L6 13V8z"/><path d="M10 19a2 2 0 0 0 4 0"/>',
        'sortie' => '<path d="M9 21H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3"/><path d="M15 16l4-4-4-4"/><path d="M19 12H9"/>',
        'menu' => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'tableau-bord' => '<rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="5" rx="1"/><rect x="13" y="10" width="8" height="11" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/>',
        'clients' => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.3"/><path d="M15.5 14.2c2.3.4 4 2.4 4 4.8"/>',
        'stock' => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5L12 12l8-4.5"/><line x1="12" y1="12" x2="12" y2="21"/>',
        'ventes' => '<path d="M6 3h9l3 3v15H6z"/><line x1="9" y1="10" x2="15" y2="10"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="16" x2="13" y2="16"/>',
        'achats' => '<circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/>',
        'analyses' => '<line x1="4" y1="21" x2="4" y2="13"/><line x1="10" y1="21" x2="10" y2="7"/><line x1="16" y1="21" x2="16" y2="11"/><line x1="21" y1="21" x2="21" y2="4"/><line x1="3" y1="21" x2="22" y2="21"/>',
        'employes' => '<rect x="5" y="8" width="14" height="12" rx="1.5"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/><line x1="5" y1="13" x2="19" y2="13"/>',
        'cle' => '<circle cx="8" cy="8" r="4.2"/><path d="M11 11l9 9"/><path d="M17 17l2-2M14 14l2-2"/>',
        'imprimer' => '<path d="M6 9V3h12v6"/><rect x="4" y="9" width="16" height="8" rx="1"/><path d="M6 14h12v7H6z"/>',
        'enregistrer' => '<path d="M5 3h11l3 3v15H5z"/><path d="M8 3v6h8V3"/><path d="M8 21v-6h8v6"/>',
        'valide' => '<path d="M5 13l4 4L19 7"/>',
        'alerte' => '<path d="M12 3l10 18H2z"/><line x1="12" y1="9" x2="12" y2="14"/><line x1="12" y1="17" x2="12" y2="17.01"/>',
        'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'fleche-retour' => '<line x1="19" y1="12" x2="5" y2="12"/><path d="M11 6l-6 6 6 6"/>',
        'argent' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 15.5c.6.9 1.6 1.5 2.8 1.5 1.8 0 3.2-1.1 3.2-2.6 0-1.4-1.2-2-2.8-2.4-1.8-.4-3-1-3-2.4C9.7 8.1 11 7 12.8 7c1.2 0 2.2.5 2.8 1.4"/><line x1="12" y1="5.5" x2="12" y2="7"/><line x1="12" y1="17" x2="12" y2="18.5"/>',
        'panier' => '<circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/>',
        'colis' => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5L12 12l8-4.5"/><line x1="12" y1="12" x2="12" y2="21"/>',
    ];

    $contenu = $icones[$nom] ?? '<circle cx="12" cy="12" r="9"/>';
    return '<svg class="icone-svg" width="' . (int)$taille . '" height="' . (int)$taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $contenu . '</svg>';
}
