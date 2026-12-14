#!/usr/bin/env python3
# -*- coding: utf-8 -*-
# À lancer depuis la racine du projet :  python3 boost_finitions.py
# Ajoute une feuille de style de finitions : zone compte de la barre de navigation plus propre, boutons, formulaires, tableaux.
# Pour annuler : supprimer assets/css/finitions.css et la ligne qui le charge dans entete.php.

CSS = '/* Finitions : zone compte de la barre de navigation, boutons, formulaires, tableaux, alertes.\n   Se charge après style.css. Ne change aucun comportement du site. */\n\n/* Barre de navigation : une seule ligne propre, la zone compte reste compacte */\n.site-nav .container { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-start; gap: .35rem .5rem; }\n.site-nav .navbar-nav, .site-nav ul { align-items: center; gap: .15rem; }\n.site-nav .nav-link, .site-nav a.nav-link { border-radius: 999px; padding: .42rem .85rem; white-space: nowrap; transition: background .15s; }\n.site-nav .nav-link:hover { background: rgba(255, 255, 255, .12); }\n.site-nav .nav-link.active, .site-nav .nav-link[aria-current="page"] { background: rgba(255, 255, 255, .18); }\n.site-nav form { display: inline-flex; align-items: center; gap: .4rem; margin: 0; }\n.site-nav .navbar-text, .site-nav .text-white-50 { white-space: nowrap; font-size: .9rem; margin-left: auto; }\n.site-nav .btn, .site-nav button { border-radius: 999px; font-size: .85rem; padding: .3rem .85rem; white-space: nowrap; }\n.site-nav select.form-select, .site-nav select { border-radius: 999px; font-size: .85rem; padding: .28rem 1.8rem .28rem .8rem; }\n\n/* « Supprimer mon compte » : une action rare, donc discrète (rouge au survol seulement) */\n.site-nav a[href*="supprimer_compte"], .site-nav form[action*="supprimer_compte"] button, .site-nav button[formaction*="supprimer_compte"] {\n    background: transparent !important; border: 1px solid rgba(255, 255, 255, .22) !important; color: rgba(255, 255, 255, .62) !important; box-shadow: none !important; }\n.site-nav a[href*="supprimer_compte"]:hover, .site-nav form[action*="supprimer_compte"] button:hover, .site-nav button[formaction*="supprimer_compte"]:hover {\n    background: #b3261e !important; border-color: #b3261e !important; color: #fff !important; }\n\n/* Boutons et formulaires */\n.btn { border-radius: 999px; font-weight: 600; }\n.btn-sm { padding: .3rem .9rem; }\n.btn-primary, .btn-success { --bs-btn-bg: #1F6F4A; --bs-btn-border-color: #1F6F4A; --bs-btn-hover-bg: #175a3c; --bs-btn-hover-border-color: #175a3c; --bs-btn-active-bg: #134a31; --bs-btn-active-border-color: #134a31; --bs-btn-color: #fff; --bs-btn-hover-color: #fff; --bs-btn-active-color: #fff; }\n.form-control, .form-select { border-radius: .85rem; padding: .62rem .95rem; }\n.form-control:focus, .form-select:focus { border-color: #3b9a66; box-shadow: 0 0 0 .25rem rgba(59, 154, 102, .28); }\n.form-label { font-weight: 600; }\n:focus-visible { outline: 3px solid #E0B43A; outline-offset: 2px; }\n\n/* Tableaux de l\'administration et alertes */\n.table-responsive { border: 1px solid var(--bs-border-color); border-radius: 1.1rem; background: var(--bs-tertiary-bg, transparent); }\n.table { margin-bottom: 0; }\n.table thead th { font-size: .8rem; font-weight: 700; color: var(--bs-secondary-color); }\n.alert { border: 0; border-radius: .9rem; }\n.badge { border-radius: 999px; font-weight: 600; }\n\n@media (prefers-reduced-motion: reduce) { .site-nav .nav-link { transition: none; } }\n'

import os, sys

CHEMIN_CSS = 'assets/css/finitions.css'
if not os.path.isfile('entete.php'):
    print("RIEN N'A ÉTÉ MODIFIÉ : entete.php introuvable (lance ce script depuis la racine du projet).")
    sys.exit(1)
with open('entete.php', encoding='utf-8') as f:
    entete = f.read()

if 'finitions.css' not in entete:
    lignes = entete.split('\n')
    pos = [i for i, l in enumerate(lignes) if 'assets/css/style.css' in l]
    if len(pos) != 1:
        print("RIEN N'A ÉTÉ MODIFIÉ : je n'ai pas trouvé exactement une ligne qui charge assets/css/style.css dans entete.php (%d trouvée(s))." % len(pos))
        print("Envoie-moi la sortie de :  grep -n \"css\" entete.php")
        sys.exit(1)
    lignes.insert(pos[0] + 1, lignes[pos[0]].replace('style.css', 'finitions.css'))
    entete = '\n'.join(lignes)
    with open('entete.php', 'w', encoding='utf-8') as f:
        f.write(entete)
    print("entete.php : ligne ajoutée.")
else:
    print("entete.php : déjà à jour.")

os.makedirs(os.path.dirname(CHEMIN_CSS), exist_ok=True)
with open(CHEMIN_CSS, 'w', encoding='utf-8') as f:
    f.write(CSS)
print(CHEMIN_CSS + " : écrit.")
print("Recharge le site (Ctrl+F5) pour voir le résultat.")
