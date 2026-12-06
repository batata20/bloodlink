<?php

class Evenement
{
    private $id;
    private $title;
    private $type;
    private $start_date;
    private $end_date;
    private $representative;
    private $local_id;

    public function __construct($title = '', $type = '', $start_date = '', $end_date = '', $representative = '', $local_id = '', $id = null)
    {
        $this->id = $id;
        $this->title = $title;
        $this->type = $type;
        $this->start_date = $start_date;
        $this->end_date = $end_date;
        $this->representative = $representative;
        $this->local_id = $local_id;
    }

    public function getId() { return $this->id; }
    public function getTitle() { return $this->title; }
    public function getType() { return $this->type; }
    public function getStartDate() { return $this->start_date; }
    public function getEndDate() { return $this->end_date; }
    public function getRepresentative() { return $this->representative; }
    public function getLocalId() { return $this->local_id; }

    public function setId($id) { $this->id = $id; }
    public function setTitle($title) { $this->title = $title; }
    public function setType($type) { $this->type = $type; }
    public function setStartDate($start_date) { $this->start_date = $start_date; }
    public function setEndDate($end_date) { $this->end_date = $end_date; }
    public function setRepresentative($representative) { $this->representative = $representative; }
    public function setLocalId($local_id) { $this->local_id = $local_id; }

    public static function fromArray(array $d)
    {
        $texte = function ($cle) use ($d) {
            return is_scalar($d[$cle] ?? null) ? trim((string) $d[$cle]) : '';
        };
        $objet = new self();
        $objet->setId(isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null);
        $objet->setTitle($texte('title'));
        $objet->setType($texte('type'));
        $objet->setStartDate($texte('start_date'));
        $objet->setEndDate($texte('end_date'));
        $objet->setRepresentative($texte('representative'));
        $objet->setLocalId($texte('local_id'));
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'representative' => $this->representative,
            'local_id' => $this->local_id,
        ];
    }
}
