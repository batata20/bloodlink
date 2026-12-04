<?php

/** Demande de sang : entité (propriétés privées + getters/setters, aucun SQL, aucun HTML). */
class BloodRequest
{
    private $id;
    private $userId;
    private $subject;
    private $bloodGroup;
    private $quantity;
    private $status;
    private $situation;

    public function __construct($userId = null, $subject = '', $bloodGroup = '', $quantity = '', $status = 'pending', $situation = '', $id = null)
    {
        $this->id = $id;
        $this->userId = $userId;
        $this->subject = $subject;
        $this->bloodGroup = $bloodGroup;
        $this->quantity = $quantity;
        $this->status = $status;
        $this->situation = $situation;
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->userId; }
    public function getSubject() { return $this->subject; }
    public function getBloodGroup() { return $this->bloodGroup; }
    public function getQuantity() { return $this->quantity; }
    public function getStatus() { return $this->status; }
    public function getSituation() { return $this->situation; }

    public function setId($id) { $this->id = $id; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setSubject($subject) { $this->subject = $subject; }
    public function setBloodGroup($bloodGroup) { $this->bloodGroup = $bloodGroup; }
    public function setQuantity($quantity) { $this->quantity = $quantity; }
    public function setStatus($status) { $this->status = $status; }
    public function setSituation($situation) { $this->situation = $situation; }

    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null);
        $objet->setUserId(isset($d['user_id']) && $d['user_id'] !== '' ? (int) $d['user_id'] : null);
        $objet->setSubject(trim((string) ($d['subject'] ?? '')));
        $objet->setBloodGroup(trim((string) ($d['blood_group'] ?? '')));
        $objet->setQuantity(trim((string) ($d['quantity'] ?? '')));
        $objet->setStatus(trim((string) ($d['status'] ?? 'pending')));
        $objet->setSituation(trim((string) ($d['situation'] ?? '')));
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'subject' => $this->subject,
            'blood_group' => $this->bloodGroup,
            'quantity' => $this->quantity,
            'status' => $this->status,
            'situation' => $this->situation,
        ];
    }
}
