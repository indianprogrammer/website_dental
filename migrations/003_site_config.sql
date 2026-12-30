PRAGMA foreign_keys = ON;

-- Key/value site configuration (SEO, analytics, booking rules, toggles, notifications).
CREATE TABLE IF NOT EXISTS site_settings (
  key TEXT PRIMARY KEY,
  value TEXT NOT NULL DEFAULT '',
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Editable public copy blocks, grouped by page in Admin > Site content.
CREATE TABLE IF NOT EXISTS site_content (
  key TEXT PRIMARY KEY,
  value TEXT NOT NULL DEFAULT '',
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Per-route SEO overrides (title, description, OG image, robots, canonical).
CREATE TABLE IF NOT EXISTS page_seo (
  route TEXT PRIMARY KEY,
  meta_title TEXT NOT NULL DEFAULT '',
  meta_desc TEXT NOT NULL DEFAULT '',
  og_image TEXT NOT NULL DEFAULT '',
  robots TEXT NOT NULL DEFAULT '',
  canonical TEXT NOT NULL DEFAULT '',
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_audit_logs_created ON audit_logs(created_at);
