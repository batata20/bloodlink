<?php

class Reponse
{
    private $id;
    private $reclamationId;
    private $adminId;
    private $content;

    public function __construct($reclamationId = null, $adminId = null, $content = '', $id = null)
    {
        $this->id = $id;
        $this->reclamationId = $reclamationId;
        $this->adminId = $adminId;
        $this->content = $content;
    }

    public function getId() { return $this->id; }
    public function getReclamationId() { return $this->reclamationId; }
    public function getAdminId() { return $this->adminId; }
    public function getContent() { return $this->content; }

    public function setId($id) { $this->id = $id; }
    public function setReclamationId($reclamationId) { $this->reclamationId = $reclamationId; }
    public function setAdminId($adminId) { $this->adminId = $adminId; }
    public function setContent($content) { $this->content = $content; }

    public static function fromArray(array $data)
    {
        return new self(
            isset($data['reclamation_id']) && $data['reclamation_id'] !== '' ? (int) $data['reclamation_id'] : null,
            isset($data['admin_id']) && $data['admin_id'] !== '' ? (int) $data['admin_id'] : null,
            trim((string) ($data['content'] ?? '')),
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null
        );
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'reclamation_id' => $this->reclamationId,
            'admin_id' => $this->adminId,
            'content' => $this->content,
        ];
    }
}
