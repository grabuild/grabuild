CREATE TABLE admins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('owner','admin','staff') NOT NULL DEFAULT 'staff',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE niches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO niches(name) VALUES ('Electricians'),('Roofers'),('Tree Surgeons'),('Dentists');

CREATE TABLE leads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_code VARCHAR(32) NOT NULL UNIQUE,
  niche_id BIGINT UNSIGNED NOT NULL,
  business_name VARCHAR(190) NOT NULL,
  contact_name VARCHAR(190) NULL,
  website VARCHAR(500) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(80) NULL,
  city VARCHAR(120) NULL,
  country VARCHAR(100) DEFAULT 'United Kingdom',
  source_sheet VARCHAR(120) NULL,
  original_data LONGTEXT NULL,
  pipeline_status ENUM('New Lead','First Email Sent','Opened','Follow-up Required','Interested','Audit Requested','Audit In Progress','Audit Sent','Client Follow-up','Converted','Not Interested','Bounced','Unsubscribed') NOT NULL DEFAULT 'New Lead',
  last_contacted_at DATETIME NULL,
  next_followup_at DATETIME NULL,
  followup_count INT UNSIGNED NOT NULL DEFAULT 0,
  replied_at DATETIME NULL,
  reply_notes TEXT NULL,
  interest_notes TEXT NULL,
  converted_at DATETIME NULL,
  unsubscribed_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_lead_niche FOREIGN KEY (niche_id) REFERENCES niches(id),
  CONSTRAINT fk_lead_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_leads_status (pipeline_status),
  INDEX idx_leads_followup (next_followup_at),
  INDEX idx_leads_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE campaigns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  niche_id BIGINT UNSIGNED NULL,
  subject VARCHAR(255) NOT NULL,
  body_html MEDIUMTEXT NOT NULL,
  status ENUM('draft','active','paused','completed') NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_campaign_niche FOREIGN KEY (niche_id) REFERENCES niches(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id BIGINT UNSIGNED NOT NULL,
  campaign_id BIGINT UNSIGNED NULL,
  tracking_token CHAR(48) NOT NULL UNIQUE,
  message_id VARCHAR(255) NULL,
  subject VARCHAR(255) NOT NULL,
  body_html MEDIUMTEXT NULL,
  error_message TEXT NULL,
  sent_at DATETIME NULL,
  first_opened_at DATETIME NULL,
  open_count INT UNSIGNED NOT NULL DEFAULT 0,
  click_count INT UNSIGNED NOT NULL DEFAULT 0,
  replied_at DATETIME NULL,
  reply_note TEXT NULL,
  delivery_status ENUM('queued','sent','failed','bounced') NOT NULL DEFAULT 'queued',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_email_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
  CONSTRAINT fk_email_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE SET NULL,
  INDEX idx_email_sent (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email_message_id BIGINT UNSIGNED NOT NULL,
  event_type ENUM('open','click','reply','bounce') NOT NULL,
  target_url VARCHAR(1000) NULL,
  ip_hash CHAR(64) NULL,
  user_agent VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_event_email FOREIGN KEY (email_message_id) REFERENCES email_messages(id) ON DELETE CASCADE,
  INDEX idx_event_type (event_type,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE followups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id BIGINT UNSIGNED NOT NULL,
  email_message_id BIGINT UNSIGNED NULL,
  sequence_no TINYINT UNSIGNED NOT NULL,
  due_at DATETIME NOT NULL,
  status ENUM('pending','done','skipped','cancelled') NOT NULL DEFAULT 'pending',
  completed_at DATETIME NULL,
  note TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_followup_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
  CONSTRAINT fk_followup_email FOREIGN KEY (email_message_id) REFERENCES email_messages(id) ON DELETE SET NULL,
  INDEX idx_followup_due (status,due_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id BIGINT UNSIGNED NOT NULL,
  audit_type ENUM('Technical SEO Audit','On-Page SEO Audit','Local SEO Audit') NOT NULL,
  status ENUM('Requested','In Progress','Ready to Send','Sent','Cancelled') NOT NULL DEFAULT 'Requested',
  file_name VARCHAR(255) NULL,
  stored_name VARCHAR(255) NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  delivery_note TEXT NULL,
  created_by BIGINT UNSIGNED NULL,
  CONSTRAINT fk_audit_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
  CONSTRAINT fk_audit_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_audit_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
