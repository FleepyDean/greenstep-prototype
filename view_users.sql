-- View all users in the SQLite database
SELECT id, name, email, role, joined_at, streak_days, total_badges FROM users;

-- Update user information examples:
-- UPDATE users SET name = 'New Name' WHERE email = 'danish@greenstep.com';
-- UPDATE users SET email = 'newemail@example.com' WHERE id = 1;
-- UPDATE users SET role = 'admin' WHERE email = 'danish@greenstep.com';

-- Change password (requires bcrypt hash - use online tool to generate)
-- UPDATE users SET password_hash = '$2a$10$newhash...' WHERE email = 'danish@greenstep.com';
