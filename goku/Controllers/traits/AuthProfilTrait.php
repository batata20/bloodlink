<?php

/**
 * AuthC : modification du profil et du mot de passe par le titulaire du compte. Tâche : update user.
 */
trait AuthProfilTrait
{
    /** Modifie nom d'utilisateur et e-mail ; exige le mot de passe actuel. Renvoie les erreurs. */
    public function modifierProfil($userId, array $post)
    {
        if (!self::validCsrf($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }
        $uc = new UserC();
        $user = $uc->getUser($userId);
        if (!$user) {
            return ['Compte introuvable.'];
        }

        $username = trim($post['username'] ?? '');
        $email    = trim($post['email'] ?? '');
        $actuel   = $post['current_password'] ?? '';

        $phone  = UserC::normaliserTelephone($post['phone'] ?? '');
        $groupe = (string) ($post['blood_group'] ?? '');

        $erreurs = UserC::erreursIdentite($username, $email);
        $erreurs = array_merge($erreurs, UserC::erreursDonneur($phone, $groupe, $user['role'] === 'user'));
        if (!password_verify($actuel, $user['password'])) {
            $erreurs[] = 'Mot de passe actuel incorrect.';
        }
        if ($erreurs) {
            return $erreurs;
        }
        if ($uc->existeAutre($email, $username, $userId)) {
            return ['Cet e-mail ou ce nom est déjà utilisé.'];
        }
        if (!$uc->updateProfil($userId, $username, $email, $phone, $groupe)) {
            return ['Enregistrement impossible.'];
        }
        $_SESSION['username'] = $username;
        return [];
    }

    /** Change le mot de passe ; exige le mot de passe actuel. Renvoie les erreurs. */
    public function changerMotDePasse($userId, array $post)
    {
        if (!self::validCsrf($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }
        $uc = new UserC();
        $user = $uc->getUser($userId);
        if (!$user) {
            return ['Compte introuvable.'];
        }

        $actuel  = $post['current_password'] ?? '';
        $nouveau = $post['password'] ?? '';
        $confirm = $post['password_confirm'] ?? '';

        $erreurs = [];
        if (!password_verify($actuel, $user['password'])) {
            $erreurs[] = 'Mot de passe actuel incorrect.';
        }
        $erreurs = array_merge($erreurs, UserC::erreursMotDePasse($nouveau, $confirm));
        if (!$erreurs && hash_equals($actuel, $nouveau)) {
            $erreurs[] = "Le nouveau mot de passe doit être différent de l'ancien.";
        }
        if ($erreurs) {
            return $erreurs;
        }
        if (!$uc->updatePassword($userId, password_hash($nouveau, PASSWORD_DEFAULT))) {
            return ['Enregistrement impossible.'];
        }
        session_regenerate_id(true);
        return [];
    }
}
