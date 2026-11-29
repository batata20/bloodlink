<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Comment.php';

class CommentC
{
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
        $sql = "SELECT m.*, a.title AS article, u.username AS author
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

    public function getComment($id)
    {
        $sql = "SELECT * FROM comments WHERE id = :id";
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

    public function updateComment($commentaire, $id)
    {
        $sql = "UPDATE comments SET status = :status WHERE id = :id";
        $db = config::getConnexion();
        try {
            $params = [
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

    public function valider($commentaire)
    {
        $c = $commentaire;
        $erreurs = [];

        if (!array_key_exists($c->getStatus(), labels()['comment'])) {
            $erreurs[] = "Modération : valeur invalide.";
        }
        return $erreurs;
    }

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

    public function validerContenu($contenu)
    {
        $erreurs = [];
        $longueur = mb_strlen($contenu);
        if ($longueur < 3 || $longueur > 1000) {
            $erreurs[] = 'Le commentaire doit contenir entre 3 et 1000 caractères.';
        }
        return $erreurs;
    }
}
