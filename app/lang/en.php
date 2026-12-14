<?php

/**
 * Textes de l'interface en anglais. Mêmes clés que fr.php.
 *
 * @return array<string, string>
 */
return [
    // En-tête
    'app.nom' => 'Expense tracker',
    'entete.menu' => 'Main menu',
    'entete.deconnexion' => 'Log out',
    'entete.connexion' => 'Log in',
    'entete.inscription' => 'Create an account',
    'message.succes' => 'Success:',
    'message.erreur' => 'Error:',
    'message.fermer' => 'Close message',

    // Menu
    'menu.aria' => 'Application menu',
    'menu.depenses' => 'My expenses',
    'menu.corbeille' => 'Trash',
    'menu.profil' => 'My profile',
    'menu.preferences' => 'Preferences',
    'menu.administration' => 'Administration',
    'menu.tableau_de_bord' => 'Dashboard',
    'menu.utilisateurs' => 'Users',
    'menu.categories' => 'Categories',
    'menu.ajouter_categorie' => 'Add a category',
    'menu.journal' => 'Audit log',
    'menu.fil_ariane' => 'Breadcrumb',

    // Dépense : champs et actions communs
    'depense.date' => 'Date',
    'depense.label' => 'Label',
    'depense.categorie' => 'Category',
    'depense.montant' => 'Amount',
    'depense.ajouter' => 'Add an expense',
    'depense.voir' => 'View',
    'depense.modifier' => 'Edit',

    // Liste des dépenses
    'liste.rechercher' => 'Search a label...',
    'liste.toutes_categories' => 'All categories',
    'liste.filtrer' => 'Filter',
    'liste.effacer' => 'Clear',
    'liste.effacer_filtres' => 'Clear filters',
    'liste.aucun_resultat' => 'No expense matches these filters.',
    'liste.vide' => 'You have no expenses yet.',
    'liste.nombre' => 'expense(s) — total:',
    'liste.actions' => 'Actions',
    'liste.total' => 'Total',
    'liste.pagination' => 'Pagination',
    'liste.precedent' => 'Previous',
    'liste.suivant' => 'Next',
    'liste.page' => 'Page',

    // Formulaire d'une dépense
    'formulaire.ajouter' => 'Add',
    'formulaire.modifier_titre' => 'Edit an expense',
    'formulaire.modifier_nom' => 'Edit “:label”',
    'formulaire.retour' => 'Back to the list',
    'formulaire.choisir' => '— Choose —',
    'formulaire.enregistrer' => 'Save',
    'formulaire.annuler' => 'Cancel',
    'formulaire.supprimer' => 'Delete this expense',
    'formulaire.confirmer_suppression' => 'Delete the expense “:label”?',

    // Préférences
    'preferences.langue' => 'Language',
    'preferences.notifications' => 'Email me when my password is changed',
    'preferences.aide' => 'Essential emails (verification, forgotten password) are always sent.',
    'preferences.enregistrees' => 'Preferences saved.',
    'preferences.langue_invalide' => 'Choose a language from the list.',
    'preferences.erreur' => 'Something went wrong, please try again later.',

    // Perte de connexion
    'connexion.hors_ligne' => 'Offline: check your connection.',
    'connexion.echec_reseau' => 'The connection was lost. Your input is kept: you can try again without creating a duplicate.',
    'connexion.echec_serveur' => 'The server could not save. Your input is kept. If the problem continues, reload the page.',
    'connexion.reessayer' => 'Try again',
];
