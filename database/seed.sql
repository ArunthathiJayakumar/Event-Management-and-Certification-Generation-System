-- Optional sample data.
-- IMPORTANT:
-- - This script does NOT create users (because passwords should be hashed).
-- - Run `public/setup.php` once (recommended) OR create users manually first.
--
-- This seed inserts a sample event only if it finds:
--   admin@example.com (role=admin) and org@example.com (role=organizer)

SET @admin_id := (SELECT id FROM users WHERE email = 'admin@example.com' AND role = 'admin' LIMIT 1);
SET @org_id := (SELECT id FROM users WHERE email = 'org@example.com' AND role = 'organizer' LIMIT 1);

-- Insert event only when admin exists
INSERT INTO events (title, description, start_date, end_date, venue, status, created_by)
SELECT
  'Sample Workshop',
  'Demo event for testing registrations, attendance, results, and certificates.',
  CURDATE(),
  CURDATE(),
  'Main Auditorium',
  'published',
  @admin_id
WHERE @admin_id IS NOT NULL;

SET @event_id := LAST_INSERT_ID();

-- Assign organizer only if event was inserted and organizer exists
INSERT INTO event_organizers (event_id, organizer_id)
SELECT @event_id, @org_id
WHERE @event_id IS NOT NULL AND @event_id <> 0 AND @org_id IS NOT NULL;


