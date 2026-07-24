-- Per-user dark/light mode preference. NULL = not explicitly set (falls back to OS/browser).
ALTER TABLE users ADD COLUMN theme VARCHAR(10) DEFAULT NULL AFTER avatar;
