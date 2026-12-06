-- Fonctionnalité « Signalement d'un commentaire » (Module 4)
-- À exécuter UNE FOIS dans phpMyAdmin (base BloodLink), avant d'utiliser les nouvelles pages.
-- Si comments.id / users.id sont en INT UNSIGNED, mettre le même type ici (sinon erreur de clé étrangère).

CREATE TABLE IF NOT EXISTS comment_reports (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    comment_id  INT NOT NULL,
    user_id     INT NOT NULL,                      -- l'utilisateur qui signale
    reason      VARCHAR(20) NOT NULL,              -- spam | offensant | desinformation | autre
    details     VARCHAR(255) NULL,
    traite      TINYINT(1) NOT NULL DEFAULT 0,     -- 0 = en attente, 1 = décision de l'admin prise
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- un utilisateur ne signale qu'une seule fois un même commentaire
    UNIQUE KEY uq_report (comment_id, user_id),
    KEY idx_report_traite (traite),
    CONSTRAINT fk_report_comment FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    CONSTRAINT fk_report_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
