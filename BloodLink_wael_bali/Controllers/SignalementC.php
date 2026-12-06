<?php
require_once __DIR__ . '/../config.php';

/**
 * Fonctionnalité « Signalement d'un commentaire » (Comment 1 --- N Signalement).
 * Table : comment_reports (voir docs/sql/signalements.sql).
 *
 * Idée : les utilisateurs aident à modérer. Quand un commentaire reçoit SEUIL_MASQUAGE signalements
 * venant d'utilisateurs différents, il est masqué automatiquement (status = 'hidden') et l'administrateur
 * tranche depuis le Back Office : « conserver » ou « masquer ».
 */
class SignalementC
{
    /** Nombre de signalements en attente (utilisateurs différents) qui masquent un commentaire. */
    public const SEUIL_MASQUAGE = 3;
    /** Anti-abus : un utilisateur ne peut pas faire plus de MAX_PAR_HEURE signalements par heure. */
    public const MAX_PAR_HEURE = 5;
    /** Motifs autorisés (clé enregistrée en base => libellé affiché). */
    public const MOTIFS = [
        'spam'           => 'Spam ou publicité',
        'offensant'      => 'Propos offensants',
        'desinformation' => 'Information médicale fausse',
        'autre'          => 'Autre (à préciser)',
    ];

    // ------------------------------------------------------------------
    // Règles métiers
    // ------------------------------------------------------------------

    /**
     * Valide un signalement. Retourne la liste des erreurs (vide = OK).
     * Règles :
     *  1. le motif doit faire partie de la liste ;
     *  2. « Autre » exige une précision de 5 à 255 caractères (sinon la précision est facultative, 255 max) ;
     *  3. le commentaire doit exister et être visible (on ne signale pas un commentaire déjà masqué) ;
     *  4. on ne signale pas son propre commentaire ;
     *  5. un seul signalement par utilisateur et par commentaire ;
     *  6. anti-abus : 5 signalements maximum par heure.
     */
    public function valider($commentId, $userId, $motif, $details)
    {
        $erreurs = [];

        if (!array_key_exists($motif, self::MOTIFS)) {
            $erreurs[] = 'Motif : valeur invalide.';
        }

        $details = trim((string) $details);
        $longueur = mb_strlen($details);
        if ($motif === 'autre' && ($longueur < 5 || $longueur > 255)) {
            $erreurs[] = 'Précision : entre 5 et 255 caractères pour le motif « Autre ».';
        } elseif ($longueur > 255) {
            $erreurs[] = 'Précision : 255 caractères maximum.';
        }
        if ($erreurs) {
            return $erreurs;
        }

        $comment = $this->commentaire($commentId);
        if (!$comment) {
            return ["Ce commentaire n'existe plus."];
        }
        if ($comment['status'] !== 'visible') {
            return ["Ce commentaire n'est plus affiché : il ne peut pas être signalé."];
        }
        if ((int) $comment['user_id'] === (int) $userId) {
            return ['Vous ne pouvez pas signaler votre propre commentaire.'];
        }
        if ($this->dejaSignale($commentId, $userId)) {
            return ['Vous avez déjà signalé ce commentaire.'];
        }
        if ($this->compterRecents($userId) >= self::MAX_PAR_HEURE) {
            return ['Trop de signalements : ' . self::MAX_PAR_HEURE . ' maximum par heure. Réessayez plus tard.'];
        }
        return [];
    }

    /**
     * Enregistre le signalement puis applique la règle du seuil dans UNE transaction
     * (soit tout est enregistré, soit rien).
     * Retourne ['ok' => bool, 'masque' => bool] ; 'masque' = le commentaire vient d'être masqué.
     */
    public function signaler($commentId, $userId, $motif, $details)
    {
        $details = trim((string) $details);
        $db = config::getConnexion();
        try {
            $db->beginTransaction();

            $insert = $db->prepare("INSERT INTO comment_reports (comment_id, user_id, reason, details)
                                    VALUES (:c, :u, :r, :d)");
            $insert->execute([
                'c' => (int) $commentId,
                'u' => (int) $userId,
                'r' => $motif,
                'd' => $details === '' ? null : $details,
            ]);

            $masque = false;
            if ($this->nbEnAttente($commentId, $db) >= self::SEUIL_MASQUAGE) {
                // le « AND status = 'visible' » évite de réécrire un commentaire déjà masqué
                $maj = $db->prepare("UPDATE comments SET status = 'hidden' WHERE id = :c AND status = 'visible'");
                $maj->execute(['c' => (int) $commentId]);
                $masque = $maj->rowCount() > 0;
            }

            $db->commit();
            return ['ok' => true, 'masque' => $masque];
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            // 23000 = clé unique violée : double clic ou deux onglets, déjà signalé
            error_log($e->getMessage());
            return ['ok' => false, 'masque' => false];
        }
    }

    // ------------------------------------------------------------------
    // Lecture
    // ------------------------------------------------------------------

    /** Un utilisateur a-t-il déjà signalé ce commentaire ? */
    public function dejaSignale($commentId, $userId)
    {
        $sql = "SELECT COUNT(*) FROM comment_reports WHERE comment_id = :c AND user_id = :u";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['c' => (int) $commentId, 'u' => (int) $userId]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Nombre de signalements en attente (traite = 0) d'un commentaire. */
    private function nbEnAttente($commentId, $db = null)
    {
        $db = $db ?: config::getConnexion();
        $query = $db->prepare("SELECT COUNT(*) FROM comment_reports WHERE comment_id = :c AND traite = 0");
        $query->execute(['c' => (int) $commentId]);
        return (int) $query->fetchColumn();
    }

    /** Nombre total de signalements en attente (pastille du menu admin). */
    public function totalEnAttente()
    {
        $sql = "SELECT COUNT(DISTINCT comment_id) FROM comment_reports WHERE traite = 0";
        $db = config::getConnexion();
        try {
            return (int) $db->query($sql)->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    /**
     * Back Office : commentaires ayant au moins un signalement en attente,
     * du plus signalé au moins signalé (jointure comments + articles + users + comment_reports).
     */
    public function listeSignales()
    {
        $sql = "SELECT m.id, m.content, m.status, m.created_at,
                       a.id AS article_id, a.title AS article, u.username AS author,
                       COUNT(r.id) AS nb_signalements,
                       GROUP_CONCAT(DISTINCT r.reason ORDER BY r.reason SEPARATOR ',') AS motifs,
                       MAX(r.created_at) AS dernier_signalement
                FROM comment_reports r
                INNER JOIN comments m ON m.id = r.comment_id
                INNER JOIN articles a ON a.id = m.article_id
                INNER JOIN users u ON u.id = m.user_id
                WHERE r.traite = 0
                GROUP BY m.id, m.content, m.status, m.created_at, a.id, a.title, u.username
                ORDER BY nb_signalements DESC, dernier_signalement DESC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /** Back Office : détail des signalements en attente d'un commentaire (qui, pourquoi, quand). */
    public function signalementsDe($commentId)
    {
        $sql = "SELECT r.id, r.reason, r.details, r.created_at, u.username AS reporter
                FROM comment_reports r
                INNER JOIN users u ON u.id = r.user_id
                WHERE r.comment_id = :c AND r.traite = 0
                ORDER BY r.created_at ASC, r.id ASC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['c' => (int) $commentId]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /** Le commentaire (id, user_id, status, article_id, titre de l'article) ou null. */
    public function commentaire($commentId)
    {
        $sql = "SELECT m.id, m.user_id, m.status, m.content, m.article_id, a.title AS article
                FROM comments m
                INNER JOIN articles a ON a.id = m.article_id
                WHERE m.id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => (int) $commentId]);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    // ------------------------------------------------------------------
    // Décision de l'administrateur
    // ------------------------------------------------------------------

    /**
     * $decision = 'conserver' : le commentaire redevient visible, les signalements sont classés (traite = 1) ;
     * $decision = 'masquer'   : le commentaire reste / devient masqué, les signalements sont classés.
     * Les signalements classés restent en base (historique) et empêchent le même utilisateur de re-signaler.
     */
    public function decider($commentId, $decision)
    {
        if (!in_array($decision, ['conserver', 'masquer'], true)) {
            return false;
        }
        $statut = $decision === 'conserver' ? 'visible' : 'hidden';
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $maj = $db->prepare("UPDATE comments SET status = :s WHERE id = :c");
            $maj->execute(['s' => $statut, 'c' => (int) $commentId]);
            $classe = $db->prepare("UPDATE comment_reports SET traite = 1 WHERE comment_id = :c AND traite = 0");
            $classe->execute(['c' => (int) $commentId]);
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log($e->getMessage());
            return false;
        }
    }

    // ------------------------------------------------------------------
    // Privé
    // ------------------------------------------------------------------

    private function compterRecents($userId)
    {
        $sql = "SELECT COUNT(*) FROM comment_reports
                WHERE user_id = :u AND created_at >= (NOW() - INTERVAL 1 HOUR)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['u' => (int) $userId]);
            return (int) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }
}
