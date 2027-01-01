-- Run once in the AgroLink database. Existing acceptance timestamps are retained.
ALTER TABLE funding_agreements
  MODIFY farmer_accepted_at DATETIME NULL DEFAULT NULL,
  MODIFY agreement_status ENUM('awaiting_investor_acceptance','active','completed','terminated','awaiting_acceptance')
    NOT NULL DEFAULT 'awaiting_acceptance',
  ADD CONSTRAINT chk_active_both_parties CHECK
    (agreement_status <> 'active' OR (farmer_accepted_at IS NOT NULL AND investor_accepted_at IS NOT NULL));
