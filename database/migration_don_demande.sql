-- Relation 1-N : blood_requests (1) --- (N) donations. A exécuter une seule fois sur une base existante.
ALTER TABLE donations
    ADD COLUMN request_id INT NULL AFTER visibility,
    ADD CONSTRAINT fk_don_request FOREIGN KEY (request_id) REFERENCES blood_requests(id) ON DELETE SET NULL;
