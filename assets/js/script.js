// ============================================================
// ERP - Script global
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    /* ---------- Thème clair / sombre ---------- */
    function appliquerTheme(theme) {
        document.documentElement.classList.remove('theme-light', 'theme-dark');
        document.documentElement.classList.add('theme-' + theme);
        localStorage.setItem('erp_theme', theme);
    }

    function basculerTheme() {
        var themeActuel = localStorage.getItem('erp_theme') || 'light';
        appliquerTheme(themeActuel === 'light' ? 'dark' : 'light');
    }

    var btnTheme = document.getElementById('btn-theme');
    if (btnTheme) btnTheme.addEventListener('click', basculerTheme);
    var btnThemeLogin = document.getElementById('btn-theme-login');
    if (btnThemeLogin) btnThemeLogin.addEventListener('click', basculerTheme);

    /* ---------- Repli du menu latéral ---------- */
    var btnToggleSidebar = document.getElementById('btn-toggle-sidebar');
    var barreLaterale = document.getElementById('barre-laterale');
    if (btnToggleSidebar && barreLaterale) {
        btnToggleSidebar.addEventListener('click', function () {
            if (window.innerWidth <= 900) {
                barreLaterale.classList.toggle('ouverte');
            } else {
                barreLaterale.classList.toggle('repliee');
            }
        });
    }

    /* ---------- Fermeture auto du message flash ---------- */
    var flash = document.getElementById('flash-message');
    if (flash) {
        setTimeout(function () { flash.style.display = 'none'; }, 5000);
    }

    /* ---------- Notifications ---------- */
    var btnNotifications = document.getElementById('btn-notifications');
    var panneauNotifications = document.getElementById('panneau-notifications');
    var listeNotifications = document.getElementById('liste-notifications');
    var badgeNotifCount = document.getElementById('badge-notif-count');
    var btnToutMarquerLu = document.getElementById('btn-tout-marquer-lu');

    // Détermine le chemin de base de l'API selon la profondeur de la page actuelle
    function cheminApiNotifications() {
        var base = document.querySelector('link[rel=stylesheet]').getAttribute('href').replace('/assets/css/style.css', '');
        return base + '/api/notifications.php';
    }

    function chargerNotifications() {
        if (!listeNotifications) return;
        fetch(cheminApiNotifications() + '?action=liste')
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) return;

                if (badgeNotifCount) {
                    if (data.non_lues > 0) {
                        badgeNotifCount.style.display = 'flex';
                        badgeNotifCount.textContent = data.non_lues > 9 ? '9+' : data.non_lues;
                    } else {
                        badgeNotifCount.style.display = 'none';
                    }
                }

                if (data.notifications.length === 0) {
                    listeNotifications.innerHTML = '<p class="notif-vide">Aucune notification pour le moment.</p>';
                    return;
                }

                listeNotifications.innerHTML = data.notifications.map(function (n) {
                    return '<div class="item-notification ' + (n.lu ? '' : 'non-lue') + '" data-id="' + n.id + '" data-lien="' + (n.lien || '') + '">' +
                        '<span class="puce-type puce-' + n.type + '"></span>' +
                        '<div>' +
                        '<div class="notif-titre">' + n.titre + '</div>' +
                        '<div class="notif-message">' + n.message + '</div>' +
                        '<div class="notif-date">' + n.date + '</div>' +
                        '</div>' +
                        '</div>';
                }).join('');

                document.querySelectorAll('.item-notification').forEach(function (item) {
                    item.addEventListener('click', function () {
                        var id = item.getAttribute('data-id');
                        var lien = item.getAttribute('data-lien');
                        fetch(cheminApiNotifications(), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'action=marquer_lu&id=' + id
                        }).then(function () {
                            if (lien) window.location.href = lien;
                            else chargerNotifications();
                        });
                    });
                });
            })
            .catch(function () {
                listeNotifications.innerHTML = '<p class="notif-vide">Impossible de charger les notifications.</p>';
            });
    }

    if (btnNotifications) {
        btnNotifications.addEventListener('click', function (e) {
            e.stopPropagation();
            panneauNotifications.classList.toggle('ouvert');
            if (panneauNotifications.classList.contains('ouvert')) chargerNotifications();
        });
        document.addEventListener('click', function (e) {
            if (!panneauNotifications.contains(e.target) && e.target !== btnNotifications) {
                panneauNotifications.classList.remove('ouvert');
            }
        });
        // Rafraîchit le badge toutes les 60 secondes
        chargerNotifications();
        setInterval(chargerNotifications, 60000);
    }

    if (btnToutMarquerLu) {
        btnToutMarquerLu.addEventListener('click', function () {
            fetch(cheminApiNotifications(), {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=marquer_tout_lu'
            }).then(chargerNotifications);
        });
    }

    /* ---------- Modales génériques (data-modale-cible) ---------- */
    document.querySelectorAll('[data-ouvrir-modale]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cible = document.getElementById(btn.getAttribute('data-ouvrir-modale'));
            if (cible) cible.classList.add('ouverte');
        });
    });
    document.querySelectorAll('[data-fermer-modale]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.closest('.overlay-modale').classList.remove('ouverte');
        });
    });
    document.querySelectorAll('.overlay-modale').forEach(function (overlay) {
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) overlay.classList.remove('ouverte');
        });
    });

    /* ---------- Confirmation avant suppression ---------- */
    document.querySelectorAll('[data-confirmer-suppression]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var message = form.getAttribute('data-confirmer-suppression') || 'Confirmer la suppression ?';
            if (!confirm(message)) e.preventDefault();
        });
    });
});
