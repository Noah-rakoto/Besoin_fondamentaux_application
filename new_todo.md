### Verif email
- [ ] ajout colonnes supplementaire
    email_verified_at
    email_verification_token
    email_verification_expires_at
    pending_email
    pending_email_token
    pending_email_token_expires_at
- [ ] installer PHPMailer
- [ ] configuration des configurations et l'env map pour le Mailer
- [ ] creation de la classe utilitaire Mailer
    - [ ] fonction qui construit le corp du mail
    - [ ] fonction pour envoyer la verification email
    - [ ] fonction pour verifier le changement d'email
- [ ] modifier services.php pour ajouter le Mailer
- Dans User.php
    - [ ] modifier register pour avoir l'id fraichement inséré
    - [ ] ajouter fonction qui sauvegarde le token de verification
    - [ ] contre-partie de la derniere fonction pour find le verification token
    - [ ] fonction pour marquer un email comme verifie
    - [ ] ajout d'une fonction qui retourne un utilisateur non verified
    - [ ] fonction pour sauver une nouvelle adresse en attente
    - [ ] fonction pour chercher par token de changement d'adresse
    - [ ] fonction pour remplacer l'ancienne adresse mail
    - [ ] modifier authenticate() pour retourner email_verified_at
    - [ ] modifier findById() pour retourner les nouveaux champs
