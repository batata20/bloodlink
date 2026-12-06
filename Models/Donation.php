<?php

/** Don de sang proposé par un donneur : entité (aucun SQL, aucun HTML). */
class Donation
{
    private $id;
    private $userId;
    private $bloodGroup;
    private $quantity;
    private $description;
    private $visibility;
    private $kind;
    private $amount;
    private $requestId;

    public function __construct($userId = null, $bloodGroup = '', $quantity = '', $description = '', $visibility = 'public', $id = null, $kind = 'blood', $amount = '', $requestId = null)
    {
        $this->id = $id;
        $this->userId = $userId;
        $this->bloodGroup = $bloodGroup;
        $this->quantity = $quantity;
        $this->description = $description;
        $this->visibility = $visibility;
        $this->kind = $kind;
        $this->amount = $amount;
        $this->requestId = $requestId;
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->userId; }
    public function getBloodGroup() { return $this->bloodGroup; }
    public function getQuantity() { return $this->quantity; }
    public function getDescription() { return $this->description; }
    public function getVisibility() { return $this->visibility; }
    public function getKind() { return $this->kind; }
    public function getAmount() { return $this->amount; }
    public function getRequestId() { return $this->requestId; }

    public function setId($id) { $this->id = $id; }
    public function setUserId($userId) { $this->userId = $userId; }
    public function setBloodGroup($bloodGroup) { $this->bloodGroup = $bloodGroup; }
    public function setQuantity($quantity) { $this->quantity = $quantity; }
    public function setDescription($description) { $this->description = $description; }
    public function setVisibility($visibility) { $this->visibility = $visibility; }
    public function setKind($kind) { $this->kind = $kind; }
    public function setAmount($amount) { $this->amount = $amount; }
    public function setRequestId($requestId) { $this->requestId = $requestId; }

    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null);
        $objet->setUserId(isset($d['user_id']) && $d['user_id'] !== '' ? (int) $d['user_id'] : null);
        $objet->setBloodGroup(trim((string) ($d['blood_group'] ?? '')));
        $objet->setQuantity(trim((string) ($d['quantity'] ?? '')));
        $objet->setDescription(trim((string) ($d['description'] ?? '')));
        $objet->setVisibility(trim((string) ($d['visibility'] ?? 'public')));
        $objet->setKind(trim((string) ($d['kind'] ?? 'blood')));
        $objet->setAmount(str_replace(',', '.', trim((string) ($d['amount'] ?? ''))));
        $objet->setRequestId(isset($d['request_id']) && $d['request_id'] !== '' ? (int) $d['request_id'] : null);
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'blood_group' => $this->bloodGroup,
            'quantity' => $this->quantity,
            'description' => $this->description,
            'visibility' => $this->visibility,
            'kind' => $this->kind,
            'amount' => $this->amount,
            'request_id' => $this->requestId,
        ];
    }
}
