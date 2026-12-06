<?php

/**
 * Modèle (entité) : table « centres ».
 * Côté « 1 » de la relation Centre 1 --- 1 Adresse (clé étrangère unique adresse_id).
 * Aucun SQL ni HTML ici.
 */
class Centre
{
    /** @var int|null Identifiant du centre. */
    private ?int $id;
    /** @var string Nom du centre. */
    private string $name;
    /** @var string Adresse physique complète. */
    private string $address;
    /** @var string Téléphone de contact. */
    private string $phone;
    /** @var string Adresse e-mail. */
    private string $email;
    /** Valeur conservée comme texte jusqu’à validation (un formulaire HTML envoie une chaîne). */
    private string $capacity;
    /** @var string Heure HH:MM. */
    private string $openingTime;
    /** @var string Heure HH:MM. */
    private string $closingTime;
    /** Coordonnée reçue du formulaire, validée comme nombre avant enregistrement. */
    private string $latitude;
    /** Coordonnée reçue du formulaire, validée comme nombre avant enregistrement. */
    private string $longitude;
    /** @var string pending|validated|suspended|banned. */
    private string $status;
    /** @var int|null Identifiant du adresse conservé pour compatibilité avec les autres modules. */
    private ?int $adresseId;
    /** @var string Code postal tunisien à 4 chiffres. */
    private string $postalCode = '';

    public function __construct($name = '', $address = '', $phone = '', $status = 'pending', $adresseId = null, $id = null)
    {
        $this->id = $id;
        $this->name = $name;
        $this->address = $address;
        $this->phone = $phone;
        $this->status = $status;
        $this->adresseId = $adresseId;
        $this->email = '';
        $this->capacity = 20;
        $this->openingTime = '08:00';
        $this->closingTime = '16:00';
        $this->latitude = '';
        $this->longitude = '';
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getAddress(): string { return $this->address; }
    public function getPhone(): string { return $this->phone; }
    public function getEmail(): string { return $this->email; }
    public function getCapacity(): string { return $this->capacity; }
    public function getOpeningTime(): string { return $this->openingTime; }
    public function getClosingTime(): string { return $this->closingTime; }
    public function getLatitude(): string { return $this->latitude; }
    public function getLongitude(): string { return $this->longitude; }
    public function getStatus(): string { return $this->status; }
    public function getAdresseId(): ?int { return $this->adresseId; }
    public function getPostalCode(): string { return $this->postalCode; }

    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setAddress($address) { $this->address = $address; }
    public function setPhone($phone) { $this->phone = $phone; }
    public function setEmail($email) { $this->email = $email; }
    public function setCapacity($capacity): void { $this->capacity = trim((string) $capacity); }
    public function setOpeningTime($openingTime) { $this->openingTime = $openingTime; }
    public function setClosingTime($closingTime) { $this->closingTime = $closingTime; }
    public function setLatitude($latitude): void { $this->latitude = trim((string) $latitude); }
    public function setLongitude($longitude): void { $this->longitude = trim((string) $longitude); }
    public function setStatus($status) { $this->status = $status; }
    public function setAdresseId($adresseId) { $this->adresseId = $adresseId === null ? null : (int) $adresseId; }
    public function setPostalCode($postalCode) { $this->postalCode = trim((string) $postalCode); }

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

    private static function heure(string $valeur): string
    {
        return preg_match('/^\d{2}:\d{2}:[0-5]\d$/D', $valeur) ? substr($valeur, 0, 5) : $valeur;
    }

    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(self::texte($d, 'id') !== '' ? (int) self::texte($d, 'id') : null);
        $objet->setName(preg_replace('/\s+/u', ' ', self::texte($d, 'name')));
        $objet->setAddress(self::texte($d, 'address'));
        $objet->setPostalCode(self::texte($d, 'postal_code'));
        $objet->setPhone(self::normaliserTelephone(self::texte($d, 'phone')));
        $objet->setEmail(strtolower(self::texte($d, 'email')));
        // La capacité reste telle que saisie : « abc » ne doit pas devenir 0 en silence.
        $objet->setCapacity(self::texte($d, 'capacity'));
        // MySQL renvoie 08:00:00, le champ HTML « time » attend 08:00
        $objet->setOpeningTime(self::heure(self::texte($d, 'opening_time')));
        $objet->setClosingTime(self::heure(self::texte($d, 'closing_time')));
        $objet->setLatitude(str_replace(',', '.', self::texte($d, 'latitude')));
        $objet->setLongitude(str_replace(',', '.', self::texte($d, 'longitude')));
        $objet->setStatus(self::texte($d, 'status') ?: 'pending');
        $idAdresse = filter_var(self::texte($d, 'adresse_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $objet->setAdresseId($idAdresse === false ? null : $idAdresse);
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'postal_code' => $this->postalCode,
            'phone' => $this->phone,
            'email' => $this->email,
            'capacity' => $this->capacity,
            'opening_time' => $this->openingTime,
            'closing_time' => $this->closingTime,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'status' => $this->status,
            'adresse_id' => $this->adresseId,
        ];
    }
}
