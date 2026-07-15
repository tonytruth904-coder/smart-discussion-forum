-- ============================================================================
-- fix_password_hashes.sql
--
-- The sample INSERT statements in smart_discussion_forum.sql use placeholder
-- strings like '$2y$10$hashadmin0000...' for password_hash - these look like
-- bcrypt hashes but aren't real ones, so nobody can actually log in as those
-- seeded users. Run this AFTER importing smart_discussion_forum.sql to set
-- every seeded account's password to "password" with a real bcrypt hash.
--
-- Run: mysql -u root -p Smart_Discussion_Forum < fix_password_hashes.sql
-- ============================================================================

UPDATE users
SET password_hash = '$2y$10$Sn6SvcKMF8XLqv3SF66ZEuBo0BEU3.kM/aGBgzuMHBol8SlHSSOrm'
WHERE id IN (1,2,3,4,5,6,7,8,9,10);

-- Verify: every user above can now log in with password "password".
-- Regenerate a real hash for production use, e.g. from a Laravel Tinker shell:
--   php artisan tinker
--   >>> Hash::make('your-new-password')
