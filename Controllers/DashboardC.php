<?php
require_once __DIR__ . '/../config.php';

class DashboardC
{
    private function lignes($sql, $params = [])
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    private function valeur($sql, $params = [])
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return (int) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    public function statistiques($estAdmin, $scope)
    {
        $w  = $scope !== null ? ' WHERE centre_id = :c' : '';
        $wa = $scope !== null ? ' AND centre_id = :c' : '';
        $p  = $scope !== null ? ['c' => $scope] : [];

        $stats = [
            ['Donneurs inscrits', $this->valeur("SELECT COUNT(*) FROM users WHERE role = 'user'"), 'accent'],
            ['Besoins publiés', $this->valeur('SELECT COUNT(*) FROM needs' . $w, $p), 'red'],
            ['Campagnes', $this->valeur('SELECT COUNT(*) FROM campaigns' . $w, $p), ''],
            ['Réservations en attente', $this->valeur("SELECT COUNT(*) FROM reservations WHERE status = 'pending'" . $wa, $p), 'red'],
        ];
        if ($estAdmin) {
            $stats[] = ['Centres validés', $this->valeur("SELECT COUNT(*) FROM centres WHERE status = 'validated'"), 'accent'];
            $stats[] = ['Articles', $this->valeur('SELECT COUNT(*) FROM articles'), ''];
        }
        return $stats;
    }

    public function reservationsParStatut($scope)
    {
        $w = $scope !== null ? ' WHERE centre_id = :c' : '';
        return $this->lignes('SELECT status, COUNT(*) AS total FROM reservations' . $w . ' GROUP BY status',
            $scope !== null ? ['c' => $scope] : []);
    }

    public function besoinsParGroupe($scope)
    {
        $w = $scope !== null ? ' WHERE centre_id = :c' : '';
        return $this->lignes('SELECT blood_group, SUM(quantity) AS total FROM needs' . $w . ' GROUP BY blood_group ORDER BY total DESC',
            $scope !== null ? ['c' => $scope] : []);
    }

    public function dernieresReservations($scope, $limite = 5)
    {
        $sql = 'SELECT r.id, r.donation_date, r.status, u.username AS donor, c.name AS centre
                FROM reservations r
                INNER JOIN users u ON u.id = r.user_id
                INNER JOIN centres c ON c.id = r.centre_id'
            . ($scope !== null ? ' WHERE r.centre_id = :c' : '')
            . ' ORDER BY r.created_at DESC, r.id DESC LIMIT ' . (int) $limite;
        return $this->lignes($sql, $scope !== null ? ['c' => $scope] : []);
    }

    public function centresEnAttente()
    {
        return $this->lignes("SELECT id, name FROM centres WHERE status = 'pending' ORDER BY name");
    }

    // ------------------------------------------------------------------
    // Répartitions en pourcentage réel
    // ------------------------------------------------------------------

    /**
     * Transforme des lignes [clé => libellé, total] en parts réelles de la somme.
     * $ordre : clés à afficher même si elles valent 0 (ex. les 8 groupes sanguins), dans cet ordre.
     * Résultat : [['label' => ..., 'total' => int, 'pct' => float (1 décimale)], ...]
     */
    private function repartition(array $lignes, string $cle, ?array $ordre = null)
    {
        $totaux = [];
        foreach ($lignes as $l) {
            $totaux[(string) $l[$cle]] = (int) $l['total'];
        }
        if ($ordre !== null) {
            $ordonne = [];
            foreach ($ordre as $k) {
                $ordonne[(string) $k] = $totaux[(string) $k] ?? 0;
            }
            foreach ($totaux as $k => $v) {
                if (!isset($ordonne[$k])) {
                    $ordonne[$k] = $v;
                }
            }
            $totaux = $ordonne;
        }
        $somme  = array_sum($totaux);
        $result = [];
        foreach ($totaux as $k => $v) {
            $result[] = ['label' => (string) $k, 'total' => $v, 'pct' => $somme > 0 ? round($v / $somme * 100, 1) : 0.0];
        }
        return $result;
    }

    /** Donneurs par groupe sanguin (« unknown » = Je ne sais pas, « none » = non renseigné). Centre : donneurs ayant réservé chez lui. */
    public function donneursParGroupe($scope)
    {
        $sql = "SELECT COALESCE(blood_group, 'none') AS g, COUNT(*) AS total FROM users WHERE role = 'user'"
             . ($scope !== null ? ' AND id IN (SELECT user_id FROM reservations WHERE centre_id = :c)' : '')
             . ' GROUP BY g';
        $ordre = array_merge(array_keys(labels()['blood']), ['unknown', 'none']);
        return $this->repartition($this->lignes($sql, $scope !== null ? ['c' => $scope] : []), 'g', $ordre);
    }

    public function besoinsParGroupePct($scope)
    {
        return $this->repartition($this->besoinsParGroupe($scope), 'blood_group', array_keys(labels()['blood']));
    }

    public function besoinsParUrgence($scope)
    {
        $w = $scope !== null ? ' WHERE centre_id = :c' : '';
        $lignes = $this->lignes('SELECT urgency, SUM(quantity) AS total FROM needs' . $w . ' GROUP BY urgency',
            $scope !== null ? ['c' => $scope] : []);
        return $this->repartition($lignes, 'urgency', ['urgent', 'medium', 'low']);
    }

    public function reservationsParStatutPct($scope)
    {
        return $this->repartition($this->reservationsParStatut($scope), 'status', array_keys(labels()['reservation']));
    }

    /** Admin : réservations réparties par centre (les centres sans réservation apparaissent à 0 %). */
    public function reservationsParCentre()
    {
        return $this->repartition($this->lignes(
            'SELECT c.name, COUNT(r.id) AS total FROM centres c LEFT JOIN reservations r ON r.centre_id = c.id
             GROUP BY c.id, c.name ORDER BY total DESC, c.name'), 'name');
    }

    /** Admin : centres répartis par gouvernorat. */
    public function centresParGouvernorat()
    {
        return $this->repartition($this->lignes(
            'SELECT g.name, COUNT(c.id) AS total FROM gouvernorats g LEFT JOIN centres c ON c.gouvernorat_id = g.id
             GROUP BY g.id, g.name ORDER BY total DESC, g.name'), 'name');
    }

    public function centresParStatut()
    {
        return $this->repartition($this->lignes('SELECT status, COUNT(*) AS total FROM centres GROUP BY status'),
            'status', array_keys(labels()['centre']));
    }

    public function comptesParRole()
    {
        return $this->repartition($this->lignes('SELECT role, COUNT(*) AS total FROM users GROUP BY role'),
            'role', array_keys(labels()['role']));
    }
}
