USE `obo_systemad_db`;

-- Insert default roles
INSERT INTO `roles` (`name`, `description`) VALUES
('systemadmin', 'System Administrator with full access to backup system')
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

-- Insert default system admin user
-- Username: systemadmin, Password: admin123
INSERT INTO `users` (`name`, `password`, `role_id`, `status`) VALUES
('systemadmin', 'admin123', (SELECT id FROM roles WHERE name = 'systemadmin'), 'active')
ON DUPLICATE KEY UPDATE `status` = 'active';

