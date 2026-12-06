<?php

class Reclamation
{
    private $id;
    private $userId;
    private $subject;
    private $description;
    private $status;

    public function __construct($userId = null, $subject = '', $description = '', $status = 'open', $id = null)
    {
        $this->id = $id;
        $this->userId = $userId;
        $this->subject = $subject;
        $this->description = $description;
        $this->status = $status;
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->userId; }
    public function getSubject() { return $this->subject; }
    public function getDescription() { return $this->description; }
    public function getStatus() { return $this->status; }

    public function setId($id) { $this->id = $id; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setSubject($subject) { $this->subject = $subject; }
    public function setDescription($description) { $this->description = $description; }
    public function setStatus($status) { $this->status = $status; }

    public static function fromArray(array $data)
    {
        return new self(
            isset($data['user_id']) && $data['user_id'] !== '' ? (int) $data['user_id'] : null,
            trim((string) ($data['subject'] ?? '')),
            trim((string) ($data['description'] ?? '')),
            trim((string) ($data['status'] ?? 'open')),
            isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null
        );
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'subject' => $this->subject,
            'description' => $this->description,
            'status' => $this->status,
        ];
    }
}
