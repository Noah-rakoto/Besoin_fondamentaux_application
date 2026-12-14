<?php

/**
 * Textes de l'interface en français (langue par défaut).
 *
 * @return array<string, string>
 */
return [
    // En-tête
    'app.nom' => 'Suivi de dépenses',
    'entete.menu' => 'Menu principal',
    'entete.deconnexion' => 'Se déconnecter',
    'entete.connexion' => 'Connexion',
    'entete.inscription' => 'Créer un compte',
    'message.succes' => 'Succès :',
    'message.erreur' => 'Erreur :',
    'message.fermer' => 'Fermer le message',

    // Menu
    'menu.aria' => 'Menu de l\'application',
    'menu.depenses' => 'Mes dépenses',
    'menu.corbeille' => 'Corbeille',
    'menu.profil' => 'Mon profil',
    'menu.preferences' => 'Préférences',
    'menu.administration' => 'Administration',
    'menu.tableau_de_bord' => 'Tableau de bord',
    'menu.utilisateurs' => 'Utilisateurs',
    'menu.categories' => 'Catégories',
    'menu.ajouter_categorie' => 'Ajouter une catégorie',
    'menu.journal' => 'Journal d\'audit',
    'menu.fil_ariane' => 'Fil d\'Ariane',

    // Dépense : champs et actions communs
    'depense.date' => 'Date',
    'depense.label' => 'Libellé',
    'depense.categorie' => 'Catégorie',
    'depense.montant' => 'Montant',
    'depense.ajouter' => 'Ajouter une dépense',
    'depense.voir' => 'Voir',
    'depense.modifier' => 'Modifier',

    // Liste des dépenses
    'liste.rechercher' => 'Rechercher un libellé...',
    'liste.toutes_categories' => 'Toutes les catégories',
    'liste.filtrer' => 'Filtrer',
    'liste.effacer' => 'Effacer',
    'liste.effacer_filtres' => 'Effacer les filtres',
    'liste.aucun_resultat' => 'Aucune dépense ne correspond à ces filtres.',
    'liste.vide' => 'Vous n\'avez encore aucune dépense.',
    'liste.nombre' => 'dépense(s) — total :',
    'liste.actions' => 'Actions',
    'liste.total' => 'Total',
    'liste.pagination' => 'Pagination',
    'liste.precedent' => 'Précédent',
    'liste.suivant' => 'Suivant',
    'liste.page' => 'Page',

    // Formulaire d'une dépense
    'formulaire.ajouter' => 'Ajouter',
    'formulaire.modifier_titre' => 'Modifier une dépense',
    'formulaire.modifier_nom' => 'Modifier « :label »',
    'formulaire.retour' => 'Retour à la liste',
    'formulaire.choisir' => '— Choisir —',
    'formulaire.enregistrer' => 'Enregistrer',
    'formulaire.annuler' => 'Annuler',
    'formulaire.supprimer' => 'Supprimer cette dépense',
    'formulaire.confirmer_suppression' => 'Supprimer la dépense « :label » ?',

    // Préférences
    'preferences.langue' => 'Langue',
    'preferences.notifications' => 'Recevoir un e-mail quand mon mot de passe est changé',
    'preferences.aide' => 'Les e-mails indispensables (vérification, mot de passe oublié) sont toujours envoyés.',
    'preferences.enregistrees' => 'Préférences enregistrées.',
    'preferences.langue_invalide' => 'Choisissez une langue de la liste.',
    'preferences.erreur' => 'Une erreur est survenue, veuillez réessayer plus tard.',

    // Perte de connexion
    'connexion.hors_ligne' => 'Hors ligne : vérifiez votre connexion.',
    'connexion.echec_reseau' => 'La connexion a été perdue. Votre saisie est conservée : vous pouvez réessayer sans risque de doublon.',
    'connexion.echec_serveur' => 'Le serveur n\'a pas pu enregistrer. Votre saisie est conservée. Si le problème continue, rechargez la page.',
    'connexion.reessayer' => 'Réessayer',
];
