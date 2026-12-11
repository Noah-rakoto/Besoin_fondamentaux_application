ALTER TABLE users ADD COLUMN email_verified_at TEXT;
ALTER TABLE users ADD COLUMN email_verification_token TEXT;
ALTER TABLE users ADD COLUMN email_verification_expires_at TEXT;
CREATE INDEX IF NOT EXISTS idx_users_ev_token ON users (email_verification_token);

ALTER TABLE users ADD COLUMN pending_email TEXT;
ALTER TABLE users ADD COLUMN pending_email_token TEXT;
ALTER TABLE users ADD COLUMN pending_email_token_expires_at TEXT;
CREATE INDEX IF NOT EXISTS idx_users_pe_token ON users (pending_email_token)
