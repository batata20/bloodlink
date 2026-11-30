<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Contract.php';

class ContractC
{
    public function addContract($contrat)
    {
        $sql = "INSERT INTO contracts (reference, sponsor_id, start_date, end_date, amount, status)
                VALUES (:reference, :sponsor_id, :start_date, :end_date, :amount, :status)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'reference' => $contrat->getReference(),
                'sponsor_id' => $contrat->getSponsorId(),
                'start_date' => $contrat->getStartDate(),
                'end_date' => $contrat->getEndDate(),
                'amount' => $contrat->getAmount(),
                'status' => $contrat->getStatus(),
            ]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function listeContracts()
    {
        $sql = "SELECT ct.*, s.name AS sponsor
                FROM contracts ct
                INNER JOIN sponsors s ON s.id = ct.sponsor_id
                ORDER BY ct.id DESC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getContract($id)
    {
        $sql = "SELECT * FROM contracts WHERE id = :id";
        $params = ['id' => $id];
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function updateContract($contrat, $id)
    {
        $sql = "UPDATE contracts SET reference = :reference, sponsor_id = :sponsor_id, start_date = :start_date, end_date = :end_date, amount = :amount, status = :status WHERE id = :id";
        $db = config::getConnexion();
        try {
            $params = [
                'reference' => $contrat->getReference(),
                'sponsor_id' => $contrat->getSponsorId(),
                'start_date' => $contrat->getStartDate(),
                'end_date' => $contrat->getEndDate(),
                'amount' => $contrat->getAmount(),
                'status' => $contrat->getStatus(),
                'id' => $id,
            ];
            $query = $db->prepare($sql);
            $query->execute($params);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function deleteContract($id)
    {
        $sql = "DELETE FROM contracts WHERE id = :id";
        $params = ['id' => $id];
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function valider($contrat)
    {
        $c = $contrat;
        $erreurs = [];

        if ($c->getReference() === '') {
            $erreurs[] = "Référence est obligatoire.";
        } elseif (mb_strlen($c->getReference()) > 40) {
            $erreurs[] = "Référence : 40 caractères maximum.";
        }

        if (!$c->getSponsorId() || $c->getSponsorId() <= 0) {
            $erreurs[] = "Sponsor est obligatoire.";
        }

        $d = DateTime::createFromFormat('Y-m-d', (string) $c->getStartDate());
        if (!$d || $d->format('Y-m-d') !== $c->getStartDate()) {
            $erreurs[] = "Date de début : date invalide.";
        }

        $d = DateTime::createFromFormat('Y-m-d', (string) $c->getEndDate());
        if (!$d || $d->format('Y-m-d') !== $c->getEndDate()) {
            $erreurs[] = "Date de fin : date invalide.";
        }

        if (!is_numeric($c->getAmount()) || (float) $c->getAmount() < 0) {
            $erreurs[] = "Montant : montant positif attendu.";
        }

        if (!array_key_exists($c->getStatus(), labels()['contract'])) {
            $erreurs[] = "Statut : valeur invalide.";
        }
        if ($c->getStartDate() !== '' && $c->getEndDate() !== '' && $c->getStartDate() > $c->getEndDate()) {
            $erreurs[] = 'La date de fin doit être postérieure ou égale à la date de début.';
        }
        return $erreurs;
    }
}
