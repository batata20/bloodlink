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
        $objet->setReference((is_scalar($d['reference'] ?? null) ? trim((string) $d['reference']) : ''));
        $objet->setSponsorId(filter_var($d['sponsor_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null);
        $objet->setStartDate((is_scalar($d['start_date'] ?? null) ? trim((string) $d['start_date']) : ''));
        $objet->setEndDate((is_scalar($d['end_date'] ?? null) ? trim((string) $d['end_date']) : ''));
        $objet->setAmount((is_scalar($d['amount'] ?? null) ? trim((string) $d['amount']) : ''));
        $objet->setStatus((is_scalar($d['status'] ?? null) ? trim((string) $d['status']) : ''));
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
