-- Create test database
CREATE DATABASE IF NOT EXISTS platform_db_test;
GRANT ALL PRIVILEGES ON platform_db_test.* TO 'app_user'@'%';
FLUSH PRIVILEGES;
