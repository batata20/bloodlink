<?php

/**
 * Modèle (entité) : table « adresses ».
 * Côté « 1 » de la jointure Centre N --- 1 Adresse.
 * Aucun SQL ni HTML ici (Chapitre 6, § 10 : bonnes pratiques MVC).
 */
class Adresse
{
    private ?int $id;
    private string $name;
    private string $code;
    private string $region;
    private string $latitude;   // chef-lieu (facultatif) : sert à proposer les centres les plus proches
    private string $longitude;

    public function __construct($name = '', $code = '', $region = '', $latitude = '', $longitude = '', $id = null)
    {
        $this->id = $id;
        $this->name = $name;
        $this->code = $code;
        $this->region = $region;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getCode(): string { return $this->code; }
    public function getRegion(): string { return $this->region; }
    public function getLatitude(): string { return $this->latitude; }
    public function getLongitude(): string { return $this->longitude; }

    public function setId($id) { $this->id = $id === null || $id === '' ? null : (int) $id; }
    public function setName($name) { $this->name = (string) $name; }
    public function setCode($code) { $this->code = (string) $code; }
    public function setRegion($region) { $this->region = (string) $region; }
    public function setLatitude($latitude) { $this->latitude = trim((string) $latitude); }
    public function setLongitude($longitude) { $this->longitude = trim((string) $longitude); }

    /** Lit une valeur texte d'un tableau (formulaire ou ligne SQL) ; un tableau envoyé par un pirate donne ''. */
    private static function texte(array $d, $cle)
    {
        return isset($d[$cle]) && is_scalar($d[$cle]) ? trim((string) $d[$cle]) : '';
    }

    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(self::texte($d, 'id') !== '' ? (int) self::texte($d, 'id') : null);
        // « Sidi   Bouzid » devient « Sidi Bouzid »
        $objet->setName(preg_replace('/\s+/u', ' ', self::texte($d, 'name')));
        $objet->setCode(strtoupper(self::texte($d, 'code')));
        $objet->setRegion(self::texte($d, 'region'));
        $objet->setLatitude(str_replace(',', '.', self::texte($d, 'latitude')));
        $objet->setLongitude(str_replace(',', '.', self::texte($d, 'longitude')));
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'region' => $this->region,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
