<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Comment.php';

/**
 * Module « Commentaires » (Article 1 --- N Commentaire).
 * Version complète : conserve les méthodes existantes (addComment, listeComments, getComment,
 * updateComment, deleteComment, valider, commentairesVisibles, validerContenu) et ajoute
 * les règles métiers (anti-spam, modération automatique, droits de l'auteur).
 */
class CommentC
{
    /** Anti-spam : au plus MAX_PAR_FENETRE commentaires par utilisateur toutes les FENETRE_MIN minutes. */
    private const MAX_PAR_FENETRE = 3;
    private const FENETRE_MIN = 10;
    /** Un auteur peut modifier son commentaire pendant DELAI_EDITION_MIN minutes. */
    private const DELAI_EDITION_MIN = 15;
    /** Mots qui placent automatiquement un commentaire en modération. */
    private const MOTS_INTERDITS = ['arnaque', 'escroc', 'casino', 'viagra', 'gratuit !!!', 'cliquez ici'];

    // ------------------------------------------------------------------
    // CRUD
    // ------------------------------------------------------------------

    public function addComment($commentaire)
    {
        $sql = "INSERT INTO comments (article_id, user_id, content, status)
                VALUES (:article_id, :user_id, :content, :status)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'article_id' => $commentaire->getArticleId(),
                'user_id' => $commentaire->getUserId(),
                'content' => $commentaire->getContent(),
                'status' => $commentaire->getStatus(),
            ]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function listeComments()
    {
        $sql = "SELECT m.*, a.title AS article, u.username AS author,
                       (SELECT COUNT(*) FROM comment_reports r WHERE r.comment_id = m.id AND r.traite = 0) AS nb_signalements
                FROM comments m
                INNER JOIN articles a ON a.id = m.article_id
                INNER JOIN users u ON u.id = m.user_id
                ORDER BY m.created_at DESC, m.id DESC";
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

    /** Un commentaire avec le titre de l'article, l'auteur et son âge en minutes (calculé par MySQL). */
    public function getComment($id)
    {
        $sql = "SELECT m.*, a.title AS article, u.username AS author,
                       TIMESTAMPDIFF(MINUTE, m.created_at, NOW()) AS age_min
                FROM comments m
                INNER JOIN articles a ON a.id = m.article_id
                INNER JOIN users u ON u.id = m.user_id
                WHERE m.id = :id";
        $params = ['id' => $id];
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    /** Modification par l'administrateur : texte et modération. */
    public function updateComment($commentaire, $id)
    {
        $sql = "UPDATE comments SET content = :content, status = :status WHERE id = :id";
        $db = config::getConnexion();
        try {
            $params = [
                'content' => $commentaire->getContent(),
                'status' => $commentaire->getStatus(),
                'id' => $id,
            ];
            $query = $db->prepare($sql);
            $query->execute($params);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function deleteComment($id)
    {
        $sql = "DELETE FROM comments WHERE id = :id";
        $params = ['id' => $id];
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Modification par l'auteur (Front Office) : le statut est recalculé par la modération automatique. */
    public function modifierParAuteur($id, $userId, $contenu, $statut)
    {
        $sql = "UPDATE comments SET content = :content, status = :status WHERE id = :id AND user_id = :user_id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'content' => $contenu,
                'status' => $statut,
                'id' => (int) $id,
                'user_id' => (int) $userId,
            ]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Suppression par l'auteur (Front Office) : seulement ses propres commentaires. */
    public function supprimerParAuteur($id, $userId)
    {
        $sql = "DELETE FROM comments WHERE id = :id AND user_id = :user_id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => (int) $id, 'user_id' => (int) $userId]);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    // ------------------------------------------------------------------
    // Lecture pour le Front Office
    // ------------------------------------------------------------------

    public function commentairesVisibles($articleId)
    {
        $sql = "SELECT m.content, m.created_at, u.username
                FROM comments m
                INNER JOIN users u ON u.id = m.user_id
                WHERE m.article_id = :a AND m.status = 'visible'
                ORDER BY m.created_at DESC, m.id DESC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['a' => $articleId]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /**
     * Commentaires d'un article : tous les visibles + ceux, masqués, de l'utilisateur connecté
     * (il voit ainsi que son commentaire attend la modération). $userId = 0 si visiteur.
     */
    public function commentairesArticle($articleId, $userId)
    {
        $sql = "SELECT m.id, m.article_id, m.user_id, m.content, m.status, m.created_at, u.username,
                       TIMESTAMPDIFF(MINUTE, m.created_at, NOW()) AS age_min,
                       (SELECT COUNT(*) FROM comment_reports r WHERE r.comment_id = m.id AND r.user_id = :u2) AS deja_signale
                FROM comments m
                INNER JOIN users u ON u.id = m.user_id
                WHERE m.article_id = :a AND (m.status = 'visible' OR m.user_id = :u)
                ORDER BY m.created_at DESC, m.id DESC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['a' => (int) $articleId, 'u' => (int) $userId, 'u2' => (int) $userId]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    // ------------------------------------------------------------------
    // Règles métiers simples
    // ------------------------------------------------------------------

    /** Texte : 3 à 1000 caractères, avec au moins une lettre. */
    public function validerContenu($contenu)
    {
        $erreurs = [];
        $longueur = mb_strlen($contenu);
        if ($longueur < 3 || $longueur > 1000) {
            $erreurs[] = 'Le commentaire doit contenir entre 3 et 1000 caractères.';
        } elseif (!preg_match('/\p{L}/u', $contenu)) {
            $erreurs[] = 'Le commentaire doit contenir du texte.';
        }
        return $erreurs;
    }

    /** Back Office (modification) : modération valide + texte valide. */
    public function valider($commentaire)
    {
        $c = $commentaire;
        $erreurs = [];

        if (!array_key_exists($c->getStatus(), labels()['comment'])) {
            $erreurs[] = "Modération : valeur invalide.";
        }
        return array_merge($erreurs, $this->validerContenu($c->getContent()));
    }

    /** Back Office (ajout) : mêmes règles + l'article doit exister. */
    public function validerAjout($commentaire)
    {
        $erreurs = [];
        if (!$commentaire->getArticleId()) {
            $erreurs[] = "Article est obligatoire.";
        } elseif (!$this->articleExiste($commentaire->getArticleId())) {
            $erreurs[] = "Article : valeur invalide.";
        }
        return array_merge($erreurs, $this->valider($commentaire));
    }

    // ------------------------------------------------------------------
    // Règles métiers avancées (Front Office)
    // ------------------------------------------------------------------

    /**
     * Publication d'un commentaire : texte valide, article existant, anti-spam
     * (3 commentaires maximum toutes les 10 minutes) et refus des doublons (même texte,
     * même article, dans les dernières 24 h).
     */
    public function validerPublication($articleId, $userId, $contenu)
    {
        $erreurs = $this->validerContenu($contenu);
        if ($erreurs) {
            return $erreurs;
        }
        if (!$this->articleExiste($articleId)) {
            return ["Cet article n'existe plus."];
        }
        if ($this->compterRecents($userId) >= self::MAX_PAR_FENETRE) {
            return ['Vous publiez trop vite : ' . self::MAX_PAR_FENETRE . ' commentaires maximum toutes les '
                . self::FENETRE_MIN . ' minutes. Réessayez dans quelques instants.'];
        }
        if ($this->existeDoublon($articleId, $userId, $contenu)) {
            return ['Vous avez déjà publié ce commentaire sur cet article.'];
        }
        return [];
    }

    /**
     * Modération automatique : un commentaire contenant un lien ou un mot interdit est publié
     * avec le statut « hidden » (en attente de décision de l'administrateur).
     */
    public function moderationAuto($contenu)
    {
        $texte = mb_strtolower((string) $contenu);
        if (preg_match('~(https?://|www\.)~', $texte)) {
            return 'hidden';
        }
        foreach (self::MOTS_INTERDITS as $mot) {
            if (mb_strpos($texte, $mot) !== false) {
                return 'hidden';
            }
        }
        return 'visible';
    }

    /**
     * Droit de modification de l'auteur : son propre commentaire, encore visible
     * (un commentaire masqué ne se modifie plus), et pendant 15 minutes seulement.
     */
    public function peutModifier($ligne, $userId)
    {
        if (!$ligne || (int) $ligne['user_id'] !== (int) $userId) {
            return false;
        }
        if (($ligne['status'] ?? '') !== 'visible') {
            return false;
        }
        return (int) ($ligne['age_min'] ?? self::DELAI_EDITION_MIN) < self::DELAI_EDITION_MIN;
    }

    public function delaiEdition()
    {
        return self::DELAI_EDITION_MIN;
    }

    private function articleExiste($articleId)
    {
        $sql = "SELECT COUNT(*) FROM articles WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => (int) $articleId]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    private function compterRecents($userId)
    {
        $sql = "SELECT COUNT(*) FROM comments
                WHERE user_id = :u AND created_at >= (NOW() - INTERVAL " . (int) self::FENETRE_MIN . " MINUTE)";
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

    private function existeDoublon($articleId, $userId, $contenu)
    {
        $sql = "SELECT COUNT(*) FROM comments
                WHERE article_id = :a AND user_id = :u AND content = :c
                  AND created_at >= (NOW() - INTERVAL 1 DAY)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['a' => (int) $articleId, 'u' => (int) $userId, 'c' => $contenu]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}
