<?php

/**
 * Modèle (entité) : table « centres ».
 * Côté « N » de la jointure Centre N --- 1 Gouvernorat (clé étrangère gouvernorat_id).
 * Aucun SQL ni HTML ici.
 */
class Centre
{
    private $id;
    private $name;
    private $address;
    private $phone;
    private $email;
    private $capacity;      // nombre de donneurs accueillis par jour
    private $openingTime;   // HH:MM
    private $closingTime;   // HH:MM
    private $latitude;
    private $longitude;
    private $status;        // pending | validated | suspended
    private $gouvernoratId;

    public function __construct($name = '', $address = '', $phone = '', $status = 'pending', $gouvernoratId = null, $id = null)
    {
        $this->id = $id;
        $this->name = $name;
        $this->address = $address;
        $this->phone = $phone;
        $this->status = $status;
        $this->gouvernoratId = $gouvernoratId;
        $this->email = '';
        $this->capacity = 20;
        $this->openingTime = '08:00';
        $this->closingTime = '16:00';
        $this->latitude = '';
        $this->longitude = '';
    }

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getAddress() { return $this->address; }
    public function getPhone() { return $this->phone; }
    public function getEmail() { return $this->email; }
    public function getCapacity() { return $this->capacity; }
    public function getOpeningTime() { return $this->openingTime; }
    public function getClosingTime() { return $this->closingTime; }
    public function getLatitude() { return $this->latitude; }
    public function getLongitude() { return $this->longitude; }
    public function getStatus() { return $this->status; }
    public function getGouvernoratId() { return $this->gouvernoratId; }

    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setAddress($address) { $this->address = $address; }
    public function setPhone($phone) { $this->phone = $phone; }
    public function setEmail($email) { $this->email = $email; }
    public function setCapacity($capacity) { $this->capacity = $capacity; }
    public function setOpeningTime($openingTime) { $this->openingTime = $openingTime; }
    public function setClosingTime($closingTime) { $this->closingTime = $closingTime; }
    public function setLatitude($latitude) { $this->latitude = $latitude; }
    public function setLongitude($longitude) { $this->longitude = $longitude; }
    public function setStatus($status) { $this->status = $status; }
    public function setGouvernoratId($gouvernoratId) { $this->gouvernoratId = $gouvernoratId; }

    /**
     * Met un numéro tunisien au format « XX XXX XXX » (le préfixe +216 / 00216 est retiré).
     * Un numéro invalide est renvoyé tel quel : c'est la validation qui le refusera.
     */
    public static function normaliserTelephone($phone)
    {
        $chiffres = preg_replace('/[\s.\-()]/', '', (string) $phone);
        $chiffres = preg_replace('/^(\+216|00216)/', '', $chiffres);
        if (preg_match('/^[234579][0-9]{7}$/', $chiffres)) {
            return substr($chiffres, 0, 2) . ' ' . substr($chiffres, 2, 3) . ' ' . substr($chiffres, 5, 3);
        }
        return trim((string) $phone);
    }

    private static function texte(array $d, $cle)
    {
        return isset($d[$cle]) && is_scalar($d[$cle]) ? trim((string) $d[$cle]) : '';
    }

    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(self::texte($d, 'id') !== '' ? (int) self::texte($d, 'id') : null);
        $objet->setName(preg_replace('/\s+/u', ' ', self::texte($d, 'name')));
        $objet->setAddress(self::texte($d, 'address'));
        $objet->setPhone(self::normaliserTelephone(self::texte($d, 'phone')));
        $objet->setEmail(strtolower(self::texte($d, 'email')));
        // La capacité reste telle que saisie : « abc » ne doit pas devenir 0 en silence.
        $objet->setCapacity(self::texte($d, 'capacity'));
        // MySQL renvoie 08:00:00, le champ HTML « time » attend 08:00
        $objet->setOpeningTime(substr(self::texte($d, 'opening_time'), 0, 5));
        $objet->setClosingTime(substr(self::texte($d, 'closing_time'), 0, 5));
        $objet->setLatitude(str_replace(',', '.', self::texte($d, 'latitude')));
        $objet->setLongitude(str_replace(',', '.', self::texte($d, 'longitude')));
        $objet->setStatus(self::texte($d, 'status') ?: 'pending');
        $objet->setGouvernoratId(self::texte($d, 'gouvernorat_id') !== '' ? (int) self::texte($d, 'gouvernorat_id') : null);
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'capacity' => $this->capacity,
            'opening_time' => $this->openingTime,
            'closing_time' => $this->closingTime,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'status' => $this->status,
            'gouvernorat_id' => $this->gouvernoratId,
        ];
    }
}
