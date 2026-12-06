<?php

/**
 * AuthC : mot de passe oublié (demande du lien + nouveau mot de passe). Tâche : reset password.
 */
trait AuthReinitTrait
{
    /**
     * Étape 1 : demande de lien. La réponse est toujours la même, que l'e-mail existe ou non.
     * Renvoie ['erreurs' => [...], 'lien' => string|null] ; 'lien' n'est rempli que si
     * 'show_reset_link' est activé (démo, hors production).
     */
    public function demanderReinitialisation(array $post)
    {
        if (!self::validCsrf($post['csrf_token'] ?? null)) {
            return ['erreurs' => ['Jeton de sécurité invalide. Veuillez réessayer.'], 'lien' => null];
        }
        $email = trim($post['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['erreurs' => ['Adresse e-mail invalide.'], 'lien' => null];
        }

        $uc = new UserC();
        $ip = self::ip();
        $cle = 'reset:' . $email;
        // 3 demandes maximum par fenêtre : on répond pareil, mais sans rien créer.
        if ($uc->nbEchecsRecents($cle, $ip, self::FENETRE_MIN) >= 3) {
            return ['erreurs' => [], 'lien' => null];
        }
        $uc->enregistrerEchec($cle, $ip);

        $lien = null;
        $user = $uc->findByEmail($email);
        if ($user && (int) ($user['is_active'] ?? 1) === 1) {
            $jeton = $uc->creerJetonReinit((int) $user['id']);
            if ($jeton !== null) {
                $lien = $this->urlApplication() . front('reinitialiser_mot_de_passe.php') . '?token=' . $jeton;
                $this->notifier($email, $lien);
            }
        }
        return ['erreurs' => [], 'lien' => config::param('show_reset_link', false) ? $lien : null];
    }

    /** Étape 2 : nouveau mot de passe à partir du jeton reçu. Renvoie les erreurs. */
    public function reinitialiserMotDePasse($jeton, array $post)
    {
        if (!self::validCsrf($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }
        $uc = new UserC();
        $ligne = $uc->trouverJetonValide((string) $jeton);
        if (!$ligne) {
            return ['Ce lien est invalide ou a expiré. Faites une nouvelle demande.'];
        }
        $erreurs = UserC::erreursMotDePasse($post['password'] ?? '', $post['password_confirm'] ?? '');
        if ($erreurs) {
            return $erreurs;
        }
        if (!$uc->updatePassword((int) $ligne['user_id'], password_hash($post['password'], PASSWORD_DEFAULT))) {
            return ['Enregistrement impossible.'];
        }
        $uc->supprimerJetons((int) $ligne['user_id']);
        return [];
    }

    private function urlApplication()
    {
        $configuree = trim((string) config::param('app_url', ''));
        if ($configuree !== '') {
            return rtrim($configuree, '/');
        }
        $hote = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (!preg_match('/^[A-Za-z0-9.\-]+(:[0-9]{1,5})?$/', $hote)) {
            $hote = 'localhost';
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        return ($https ? 'https' : 'http') . '://' . $hote;
    }

    /** Envoie (si activé) et journalise le lien dans storage/mails.log (dossier protégé, hors Git). */
    private function notifier($email, $lien)
    {
        $corps = "Bonjour,\n\nPour choisir un nouveau mot de passe BloodLink, ouvrez ce lien (valable 1 heure) :\n"
            . $lien . "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n";
        if (config::param('send_mail', false) && function_exists('mail')) {
            @mail($email, 'BloodLink - Réinitialisation du mot de passe', $corps, "Content-Type: text/plain; charset=UTF-8\r\n");
        }
        $dossier = __DIR__ . '/../../storage';
        if (is_dir($dossier) || @mkdir($dossier, 0775, true)) {
            @file_put_contents($dossier . '/mails.log', '[' . date('Y-m-d H:i:s') . '] ' . $email . ' ' . $lien . "\n", FILE_APPEND | LOCK_EX);
        }
    }
}
