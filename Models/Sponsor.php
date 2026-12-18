<?php

class Sponsor
{
    private $id;
    private $name;
    private $email;
    private $phone;
    private $sector;
    private $description;
    private $address;
    private $website;

    // Les nouveaux paramètres sont ajoutés à la fin pour garder la compatibilité.
    public function __construct($name = '', $email = '', $phone = '', $id = null,
                                $sector = '', $description = '', $address = '', $website = '')
    {
        $this->id = $id;
        $this->name = $name;
        $this->setEmail($email);
        $this->phone = $phone;
        $this->sector = $sector;
        $this->description = $description;
        $this->address = $address;
        $this->website = $website;
    }

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getEmail() { return $this->email; }
    public function getPhone() { return $this->phone; }
    public function getSector() { return $this->sector; }
    public function getDescription() { return $this->description; }
    public function getAddress() { return $this->address; }
    public function getWebsite() { return $this->website; }

    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setEmail($email) { $this->email = strtolower(trim((string) $email)); }
    public function setPhone($phone) { $this->phone = $phone; }
    public function setSector($sector) { $this->sector = $sector; }
    public function setDescription($description) { $this->description = $description; }
    public function setAddress($address) { $this->address = $address; }
    public function setWebsite($website) { $this->website = $website; }

    public static function siteWebValide($website): bool
    {
        return is_string($website)
            && filter_var($website, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($website, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    public static function fromArray(array $d)
    {
        $champ = static function ($cle) use ($d) {
            return is_scalar($d[$cle] ?? null) ? trim((string) $d[$cle]) : '';
        };
        return new self(
            $champ('name'), $champ('email'), $champ('phone'),
            $champ('id') !== '' ? (int) $champ('id') : null,
            $champ('sector'), $champ('description'), $champ('address'), $champ('website')
        );
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'sector' => $this->sector,
            'description' => $this->description,
            'address' => $this->address,
            'website' => $this->website,
        ];
    }
}
