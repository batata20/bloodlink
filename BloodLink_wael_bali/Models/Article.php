<?php

class Article
{
    private $id;
    private $title;
    private $content;
    private $categoryId;
    private $authorId;

    public function __construct($title = '', $content = '', $categoryId = null, $authorId = null, $id = null)
    {
        $this->id = $id;
        $this->title = $title;
        $this->content = $content;
        $this->categoryId = $categoryId;
        $this->authorId = $authorId;
    }

    public function getId() { return $this->id; }
    public function getTitle() { return $this->title; }
    public function getContent() { return $this->content; }
    public function getCategoryId() { return $this->categoryId; }
    public function getAuthorId() { return $this->authorId; }

    public function setId($id) { $this->id = $id; }
    public function setTitle($title) { $this->title = $title; }
    public function setContent($content) { $this->content = $content; }
    public function setCategoryId($categoryId) { $this->categoryId = $categoryId; }
    public function setAuthorId($authorId) { $this->authorId = $authorId; }

    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null);
        $objet->setTitle(trim((string) ($d['title'] ?? '')));
        $objet->setContent(trim((string) ($d['content'] ?? '')));
        $objet->setCategoryId(isset($d['category_id']) && $d['category_id'] !== '' ? (int) $d['category_id'] : null);
        $objet->setAuthorId(isset($d['author_id']) && $d['author_id'] !== '' ? (int) $d['author_id'] : null);
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'category_id' => $this->categoryId,
            'author_id' => $this->authorId,
        ];
    }
}
