<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Article.php';

/**
 * Module « Articles » (Article N --- 1 Catégorie, Article 1 --- N Commentaire).
 * Toutes les requêtes passent par PDO (requêtes préparées).
 */
class ArticleC
{
    /** Nombre d'articles par page sur le Front Office (actualites.php). */
    public const PAR_PAGE = 6;

    // ------------------------------------------------------------------
    // CRUD (Back Office)
    // ------------------------------------------------------------------

    public function addArticle($article)
    {
        $sql = "INSERT INTO articles (title, content, category_id, author_id)
                VALUES (:title, :content, :category_id, :author_id)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'title' => $article->getTitle(),
                'content' => $article->getContent(),
                'category_id' => $article->getCategoryId(),
                'author_id' => $article->getAuthorId(),
            ]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Liste du Back Office : jointure avec la catégorie et l'auteur, nombre de commentaires. */
    public function listeArticles()
    {
        $sql = "SELECT a.*, c.name AS category, u.username AS author,
                       (SELECT COUNT(*) FROM comments m WHERE m.article_id = a.id) AS nb_commentaires
                FROM articles a
                INNER JOIN categories c ON c.id = a.category_id
                LEFT JOIN users u ON u.id = a.author_id
                ORDER BY a.created_at DESC, a.id DESC";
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

    public function getArticle($id)
    {
        $sql = "SELECT * FROM articles WHERE id = :id";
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

    public function updateArticle($article, $id)
    {
        $sql = "UPDATE articles SET title = :title, content = :content, category_id = :category_id WHERE id = :id";
        $db = config::getConnexion();
        try {
            $params = [
                'title' => $article->getTitle(),
                'content' => $article->getContent(),
                'category_id' => $article->getCategoryId(),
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

    /** Supprime l'article ; ses commentaires partent avec lui (ON DELETE CASCADE). */
    public function deleteArticle($id)
    {
        $sql = "DELETE FROM articles WHERE id = :id";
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

    // ------------------------------------------------------------------
    // Règles métiers
    // ------------------------------------------------------------------

    /**
     * Règles simples : titre 5 à 200 caractères avec au moins une lettre et unique,
     * contenu 50 à 10 000 caractères, catégorie existante.
     * $id : identifiant de l'article modifié (exclu du contrôle d'unicité du titre).
     */
    public function valider($article, $id = null)
    {
        $erreurs = [];
        $titre = $article->getTitle();
        $contenu = $article->getContent();

        if ($titre === '') {
            $erreurs[] = "Titre est obligatoire.";
        } elseif (mb_strlen($titre) < 5) {
            $erreurs[] = "Titre : 5 caractères minimum.";
        } elseif (mb_strlen($titre) > 200) {
            $erreurs[] = "Titre : 200 caractères maximum.";
        } elseif (!preg_match('/\p{L}/u', $titre)) {
            $erreurs[] = "Titre : doit contenir au moins une lettre.";
        } elseif ($this->titreExiste($titre, $id)) {
            $erreurs[] = "Titre : un article porte déjà ce titre.";
        }

        if ($contenu === '') {
            $erreurs[] = "Contenu est obligatoire.";
        } elseif (mb_strlen($contenu) < 50) {
            $erreurs[] = "Contenu : 50 caractères minimum.";
        } elseif (mb_strlen($contenu) > 10000) {
            $erreurs[] = "Contenu : 10 000 caractères maximum.";
        }

        if (!$article->getCategoryId()) {
            $erreurs[] = "Catégorie est obligatoire.";
        } elseif (!$this->categorieExiste($article->getCategoryId())) {
            $erreurs[] = "Catégorie : valeur invalide.";
        }
        return $erreurs;
    }

    private function titreExiste($titre, $idExclu)
    {
        $sql = "SELECT COUNT(*) FROM articles WHERE title = :title AND id <> :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['title' => $titre, 'id' => (int) $idExclu]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    private function categorieExiste($categorieId)
    {
        $sql = "SELECT COUNT(*) FROM categories WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => (int) $categorieId]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Règle avancée : temps de lecture estimé (200 mots par minute, 1 minute minimum). */
    public static function tempsLecture($contenu)
    {
        $mots = preg_match_all('/\p{L}+/u', (string) $contenu);
        return max(1, (int) ceil($mots / 200));
    }

    /** Début du texte sans balises ni retours à la ligne (la vue ajoute « … »). */
    public static function extrait($contenu, $max = 160)
    {
        $texte = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $contenu)));
        return mb_strlen($texte) > $max ? rtrim(mb_substr($texte, 0, $max)) : $texte;
    }

    // ------------------------------------------------------------------
    // Front Office
    // ------------------------------------------------------------------

    /** Ajoute 'excerpt' et 'lecture' à chaque ligne, puis retire le contenu complet. */
    private function enrichir(array $lignes)
    {
        foreach ($lignes as &$ligne) {
            $ligne['excerpt'] = self::extrait($ligne['content'] ?? '');
            $ligne['lecture'] = self::tempsLecture($ligne['content'] ?? '');
            unset($ligne['content']);
        }
        unset($ligne);
        return $lignes;
    }

    /** Derniers articles (page d'accueil) : id, title, category, excerpt... */
    public function derniersArticles($nombre = 3)
    {
        $sql = "SELECT a.id, a.title, a.content, a.created_at, c.name AS category,
                       (SELECT COUNT(*) FROM comments m WHERE m.article_id = a.id AND m.status = 'visible') AS nb_commentaires
                FROM articles a
                INNER JOIN categories c ON c.id = a.category_id
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT :limite";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->bindValue(':limite', max(1, (int) $nombre), PDO::PARAM_INT);
            $query->execute();
            return $this->enrichir($query->fetchAll());
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /** Construit la clause WHERE (catégorie + recherche) et ses paramètres nommés. */
    private function construireFiltre($categorieId, $terme)
    {
        $conditions = [];
        $params = [];
        if ($categorieId) {
            $conditions[] = 'a.category_id = :cat';
            $params['cat'] = (int) $categorieId;
        }
        $terme = trim((string) $terme);
        if ($terme !== '') {
            // un nom de paramètre ne peut être utilisé qu'une fois (vraies requêtes préparées)
            $conditions[] = '(a.title LIKE :q1 OR a.content LIKE :q2)';
            $motif = '%' . addcslashes($terme, '%_\\') . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
        }
        return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    /** Page d'articles filtrés. $tri : 'recents' (défaut) ou 'commentes' (les plus commentés). */
    public function articlesPublics($categorieId, $terme, $tri, $page, $parPage)
    {
        [$where, $params] = $this->construireFiltre($categorieId, $terme);
        $ordre = $tri === 'commentes'
            ? 'nb_commentaires DESC, a.created_at DESC, a.id DESC'
            : 'a.created_at DESC, a.id DESC';
        $sql = "SELECT a.id, a.title, a.content, a.created_at, c.name AS category,
                       (SELECT COUNT(*) FROM comments m WHERE m.article_id = a.id AND m.status = 'visible') AS nb_commentaires
                FROM articles a
                INNER JOIN categories c ON c.id = a.category_id
                $where
                ORDER BY $ordre
                LIMIT :limite OFFSET :decalage";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            foreach ($params as $nom => $valeur) {
                $query->bindValue(':' . $nom, $valeur);
            }
            $query->bindValue(':limite', max(1, (int) $parPage), PDO::PARAM_INT);
            $query->bindValue(':decalage', max(0, ((int) $page - 1) * (int) $parPage), PDO::PARAM_INT);
            $query->execute();
            return $this->enrichir($query->fetchAll());
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function compterArticles($categorieId, $terme)
    {
        [$where, $params] = $this->construireFiltre($categorieId, $terme);
        $sql = "SELECT COUNT(*) FROM articles a $where";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            foreach ($params as $nom => $valeur) {
                $query->bindValue(':' . $nom, $valeur);
            }
            $query->execute();
            return (int) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    /** Un article avec sa catégorie, son auteur et son nombre de commentaires visibles. */
    public function getArticleDetail($id)
    {
        $sql = "SELECT a.*, c.name AS category, u.username AS author,
                       (SELECT COUNT(*) FROM comments m WHERE m.article_id = a.id AND m.status = 'visible') AS nb_commentaires
                FROM articles a
                INNER JOIN categories c ON c.id = a.category_id
                LEFT JOIN users u ON u.id = a.author_id
                WHERE a.id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => (int) $id]);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    // ------------------------------------------------------------------
    // Listes déroulantes
    // ------------------------------------------------------------------

    public function options()
    {
        $sql = "SELECT id, title AS label FROM articles ORDER BY label";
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

    public function optionsCategories()
    {
        $sql = "SELECT id, name AS label FROM categories ORDER BY label";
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
}
