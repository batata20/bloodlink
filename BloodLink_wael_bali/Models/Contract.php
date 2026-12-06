<?php

class Contract
{
    private $id;
    private $reference;
    private $sponsorId;
    private $startDate;
    private $endDate;
    private $amount;
    private $status;

    public function __construct($reference = '', $sponsorId = null, $startDate = '', $endDate = '', $amount = '', $status = 'pending', $id = null)
    {
        $this->id = $id;
        $this->reference = $reference;
        $this->sponsorId = $sponsorId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->amount = $amount;
        $this->status = $status;
    }

    public function getId() { return $this->id; }
    public function getReference() { return $this->reference; }
    public function getSponsorId() { return $this->sponsorId; }
    public function getStartDate() { return $this->startDate; }
    public function getEndDate() { return $this->endDate; }
    public function getAmount() { return $this->amount; }
    public function getStatus() { return $this->status; }

    public function setId($id) { $this->id = $id; }
    public function setReference($reference) { $this->reference = $reference; }
    public function setSponsorId($sponsorId) { $this->sponsorId = $sponsorId; }
    public function setStartDate($startDate) { $this->startDate = $startDate; }
    public function setEndDate($endDate) { $this->endDate = $endDate; }
    public function setAmount($amount) { $this->amount = $amount; }
    public function setStatus($status) { $this->status = $status; }

    public static function fromArray(array $d)
    {
        $objet = new self();
        $objet->setId(isset($d['id']) && $d['id'] !== '' ? (int) $d['id'] : null);
        $objet->setReference(trim((string) ($d['reference'] ?? '')));
        $objet->setSponsorId(isset($d['sponsor_id']) && $d['sponsor_id'] !== '' ? (int) $d['sponsor_id'] : null);
        $objet->setStartDate(trim((string) ($d['start_date'] ?? '')));
        $objet->setEndDate(trim((string) ($d['end_date'] ?? '')));
        $objet->setAmount(trim((string) ($d['amount'] ?? '')));
        $objet->setStatus(trim((string) ($d['status'] ?? '')));
        return $objet;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'sponsor_id' => $this->sponsorId,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'amount' => $this->amount,
            'status' => $this->status,
        ];
    }
}
