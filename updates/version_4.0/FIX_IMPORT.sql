-- ==========================================
-- DROP EXISTING TABLES IF ANY
-- ==========================================
DROP TABLE IF EXISTS `rise_onboarding_activity_log`;
DROP TABLE IF EXISTS `rise_onboarding_files`;
DROP TABLE IF EXISTS `rise_client_onboarding_responses`;
DROP TABLE IF EXISTS `rise_client_onboarding`;
DROP TABLE IF EXISTS `rise_onboarding_template_items`;
DROP TABLE IF EXISTS `rise_onboarding_template_sections`;
DROP TABLE IF EXISTS `rise_onboarding_templates`;

-- Delete settings if exist
DELETE FROM `rise_settings` WHERE `setting_name` IN ('module_onboarding', 'onboarding_file_max_size', 'onboarding_allowed_file_types', 'onboarding_notify_on_completion');

-- ==========================================
-- NOW RUN THE MAIN IMPORT FILE
-- ==========================================
-- After running this, import IMPORT_THIS_SINGLE_FILE.sql
