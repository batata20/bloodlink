<?php

class Local
{
    private $id;
    private $name;
    private $address;
    private $capacity;
    private $status;
    private $photo;

    public function __construct($name = '', $address = '', $capacity = '', $status = 'available', $photo = null, $id = null)
    {
        $this->id = $id;
        $this->name = $name;
        $this->address = $address;
        $this->capacity = $capacity;
        $this->status = $status;
        $this->photo = $photo;
    }

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getAddress() { return $this->address; }
    public function getCapacity() { return $this->capacity; }
    public function getStatus() { return $this->status; }
    public function getPhoto() { return $this->photo; }

    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setAddress($address) { $this->address = $address; }
    public function setCapacity($capacity) { $this->capacity = $capacity; }
    public function setStatus($status) { $this->status = $status; }
    public function setPhoto($photo) { $this->photo = $photo; }

    /** La photo n'est jamais lue depuis le formulaire : elle vient du téléversement (LocalC). */
    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null);
        $objet->setName(is_scalar($d['name'] ?? null) ? trim((string) $d['name']) : '');
        $objet->setAddress(is_scalar($d['address'] ?? null) ? trim((string) $d['address']) : '');
        $objet->setCapacity(is_scalar($d['capacity'] ?? null) ? trim((string) $d['capacity']) : '');
        $objet->setStatus(is_scalar($d['status'] ?? null) ? trim((string) $d['status']) : 'available');
        $objet->setPhoto(isset($d['photo']) && $d['photo'] !== '' ? (string) $d['photo'] : null);
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'capacity' => $this->capacity,
            'status' => $this->status,
            'photo' => $this->photo,
        ];
    }
}
