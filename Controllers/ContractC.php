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
        $sql = "SELECT ct.*, s.name AS sponsor, s.email AS sponsor_email,
                       CASE WHEN ct.status = 'active' AND ct.end_date < CURDATE()
                            THEN 'expired' ELSE ct.status END AS statut_effectif,
                       DATEDIFF(ct.end_date, CURDATE()) AS jours_restants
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

    /** Synchronisation persistante, appelée uniquement depuis un POST admin. */
    public function actualiserContratsExpires()
    {
        $query = config::getConnexion()->prepare(
            "UPDATE contracts SET status = 'expired'
             WHERE status = 'active' AND end_date < CURDATE()"
        );
        $query->execute();
        return $query->rowCount();
    }

    /** Sponsors sans contrat, ou sponsor du contrat en cours de modification. */
    public function sponsorsDisponibles($id = 0)
    {
        $query = config::getConnexion()->prepare(
            'SELECT s.id, s.name AS label FROM sponsors s
             LEFT JOIN contracts ct ON ct.sponsor_id = s.id
             WHERE ct.id IS NULL OR ct.id = :id ORDER BY s.name'
        );
        $query->execute(['id' => $id]);
        return $query->fetchAll();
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

        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', (string) $c->getAmount())) {
            $erreurs[] = "Montant : entre 0 et 99 999 999,99 DT, avec au plus deux décimales.";
        }

        if (!array_key_exists($c->getStatus(), labels()['contract'])) {
            $erreurs[] = "Statut : valeur invalide.";
        }
        if ($c->getStartDate() !== '' && $c->getEndDate() !== '' && $c->getStartDate() > $c->getEndDate()) {
            $erreurs[] = 'La date de fin doit être postérieure ou égale à la date de début.';
        }
        if (!$erreurs) {
            $db = config::getConnexion();
            $q = $db->prepare('SELECT id FROM sponsors WHERE id = :id');
            $q->execute(['id' => $c->getSponsorId()]);
            if (!$q->fetchColumn()) {
                $erreurs[] = 'Le sponsor sélectionné est introuvable.';
            }
            $q = $db->prepare('SELECT id FROM contracts WHERE sponsor_id = :sponsor AND id <> :id');
            $q->execute(['sponsor' => $c->getSponsorId(), 'id' => $c->getId() ?? 0]);
            if ($q->fetchColumn()) {
                $erreurs[] = 'Ce sponsor possède déjà un contrat.';
            }
            $q = $db->prepare('SELECT id FROM contracts WHERE reference = :ref AND id <> :id');
            $q->execute(['ref' => $c->getReference(), 'id' => $c->getId() ?? 0]);
            if ($q->fetchColumn()) {
                $erreurs[] = 'Cette référence est déjà utilisée.';
            }
        }
        // Un contrat actif doit être dans sa période de validité.
        $aujourdhui = date('Y-m-d');
        if ($c->getStatus() === 'active' &&
            ($c->getStartDate() > $aujourdhui || $c->getEndDate() < $aujourdhui)) {
            $erreurs[] = 'Un contrat actif doit couvrir la date du jour.';
        }
        if ($c->getStatus() === 'expired' && $c->getEndDate() >= $aujourdhui) {
            $erreurs[] = 'Un contrat ne peut être expiré avant la fin de sa période.';
        }
        return $erreurs;
    }
}
