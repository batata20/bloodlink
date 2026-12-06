<?php

class Comment
{
    private $id;
    private $articleId;
    private $userId;
    private $content;
    private $status;

    public function __construct($articleId = null, $userId = null, $content = '', $status = 'visible', $id = null)
    {
        $this->id = $id;
        $this->articleId = $articleId;
        $this->userId = $userId;
        $this->content = $content;
        $this->status = $status;
    }

    public function getId() { return $this->id; }
    public function getArticleId() { return $this->articleId; }
    public function getUserId() { return $this->userId; }
    public function getContent() { return $this->content; }
    public function getStatus() { return $this->status; }

    public function setId($id) { $this->id = $id; }
    public function setArticleId($articleId) { $this->articleId = $articleId; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setContent($content) { $this->content = $content; }
    public function setStatus($status) { $this->status = $status; }

    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null);
        $objet->setArticleId(isset($d['article_id']) && $d['article_id'] !== '' ? (int) $d['article_id'] : null);
        $objet->setUserId(isset($d['user_id']) && $d['user_id'] !== '' ? (int) $d['user_id'] : null);
        $objet->setContent(trim((string) ($d['content'] ?? '')));
        $objet->setStatus(trim((string) ($d['status'] ?? '')));
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'article_id' => $this->articleId,
            'user_id' => $this->userId,
            'content' => $this->content,
            'status' => $this->status,
        ];
    }
}
