ALTER TABLE verification_requests
  ADD COLUMN agency_id VARCHAR(36) DEFAULT NULL,
  ADD COLUMN claim_code_hash CHAR(64) DEFAULT NULL,
  ADD COLUMN decided_at TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN decided_by VARCHAR(36) DEFAULT NULL,
  ADD COLUMN decision VARCHAR(20) DEFAULT NULL,
  ADD COLUMN appeal_of_request_id VARCHAR(36) DEFAULT NULL,
  ADD COLUMN recovery_code_enc TEXT DEFAULT NULL,
  ADD UNIQUE KEY uq_vr_claim (claim_code_hash),
  ADD KEY idx_vr_agency (agency_id);
