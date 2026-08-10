USE rentora;

ALTER TABLE kyc_verifications
    ADD COLUMN review_note VARCHAR(500) NULL AFTER provider_response,
    ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER review_note,
    ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
    ADD CONSTRAINT fk_kyc_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL;
