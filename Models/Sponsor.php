<?php

class Sponsor
{
    private $id;
    private $name;
    private $email;
    private $phone;

    public function __construct($name = '', $email = '', $phone = '', $id = null)
    {
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
        $this->phone = $phone;
    }

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getEmail() { return $this->email; }
    public function getPhone() { return $this->phone; }

    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setEmail($email) { $this->email = $email; }
    public function setPhone($phone) { $this->phone = $phone; }

    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null);
        $objet->setName((is_scalar($d['name'] ?? null) ? trim((string) $d['name']) : ''));
        $objet->setEmail((is_scalar($d['email'] ?? null) ? trim((string) $d['email']) : ''));
        $objet->setPhone((is_scalar($d['phone'] ?? null) ? trim((string) $d['phone']) : ''));
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
        ];
    }
}
