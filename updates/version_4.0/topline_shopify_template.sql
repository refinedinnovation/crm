-- Topline Member Onboarding Checklist (Shopify) Template
-- Based on the PDF provided by Refined Innovation (31/03/2025)

-- Insert the template
INSERT INTO `rise_onboarding_templates` (`title`, `description`, `icon`, `color`, `is_active`, `sort_order`, `created_by`, `created_at`, `deleted`)
VALUES (
    'Topline Member Checklist (Shopify)',
    'Comprehensive onboarding checklist for new Topline members building Shopify stores. Covers setup, backend configuration, assets, and technical requirements.',
    'shopping-cart',
    '#6690F4',
    1,
    0,
    1,
    NOW(),
    0
);

SET @template_id = LAST_INSERT_ID();

-- ==========================================
-- SECTION 1: SETUP & BACKEND
-- ==========================================

INSERT INTO `rise_onboarding_template_sections` (`template_id`, `title`, `description`, `sort_order`, `is_collapsible`, `deleted`)
VALUES (
    @template_id,
    'Setup & Backend',
    'Essential business and backend setup information for your Shopify store',
    1000,
    1,
    0
);

SET @section_setup = LAST_INSERT_ID();

-- Business Name
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Business Name', NULL, 'text', 1, 'Enter your business name', 1000, 0);

-- Business Address
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Business Address', NULL, 'textarea', 1, 'Full business address', 1001, 0);

-- Company Number
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Company Number', NULL, 'text', 1, 'Company registration number', 1002, 0);

-- Company VAT Number
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Company VAT Number', NULL, 'text', 1, 'VAT registration number', 1003, 0);

-- Website URL
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `validation_rules`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Website URL', 'Your URL / domain name - if you don\'t have this one registered yet, please check the availability. You can purchase a .com .ie domain with companies like GoDaddy or Blacknight. A .com domain is included within your Shopify plan.', 'url', 1, 'https://yourstore.com', 'url', 1004, 0);

-- NAME.myshopify.com URL
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'NAME.myshopify.com URL', 'If you don\'t have a store yet, we will set one up in our developer\'s account. Upon finalisation we will initiate a store transfer, so you become the store owner.', 'text', 0, 'yourstore.myshopify.com', 1005, 0);

-- Phone Number
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Phone Number', NULL, 'text', 1, 'Business phone number', 1006, 0);

-- Email Address
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `validation_rules`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Email Address', 'We can use different email addresses, or the same for all: Customer contact (contact form), Email comms ("From" for order confirmations etc), New order notifications (ie. orders@yourname.com), Shop contact (ie. your personal email to be contacted by Shopify)', 'textarea', 1, 'List all email addresses needed', 'email', 1007, 0);

-- BSB & Account Number
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'BSB & Account Number', 'If accepting credit card payments', 'text', 0, 'Banking details', 1008, 0);

-- Business Structure
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Business Structure', 'Sole trader, company, etc.', 'text', 1, 'Business structure type', 1009, 0);

-- Business Owner Details
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Business Owner Details', 'If you have multiple owners, please specify this for each owner and add in how much % of the business this person owns. For each owner fill out: First Name, Last Name, Address, Date of Birth', 'textarea', 1, 'Owner details with percentages', 1010, 0);

-- Store Currency
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Store Currency', 'This is the currency your products are sold in. After your first sale, currency is locked in and can\'t be changed.', 'text', 1, 'EUR, USD, GBP, etc.', 1011, 0);

-- Other Currencies
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Other Currencies', 'Up to 5 currencies are free', 'text', 0, 'Additional currencies if applicable', 1012, 0);

-- PayPal logins
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'PayPal logins (email + password)', 'Other payment methods if applicable', 'text', 0, 'PayPal email and password', 1013, 0);

-- Shipping Rates
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Shipping Rates / Table', 'These can be based on order price or weight and can be different for postcodes, regions or countries. If you have a lot or very complex rates, send us the rates in a document.', 'textarea', 1, 'Shipping rates details', 1014, 0);

-- Local delivery / pickup
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Details for local delivery / pickup', 'If applicable', 'textarea', 0, 'Local delivery or pickup information', 1015, 0);

-- Social media links
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Your social media links', 'Facebook, Instagram, Twitter, LinkedIn, etc.', 'textarea', 0, 'List all social media URLs', 1016, 0);

-- Personal Facebook logins
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Personal Facebook logins', 'Needed: email address & password for Facebook. These need to be YOUR personal logins linked to your business FB & Insta pages. We cannot accept "fake" logins. Please turn off your two-way verification until we have successfully connected your store.', 'text', 0, 'Facebook email and password', 1017, 0);

-- Instagram logins
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Instagram logins', 'For if you want to integrate an Instagram feed.', 'text', 0, 'Instagram credentials', 1018, 0);

-- Email marketing platform logins
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_setup, @template_id, 'Email marketing platform logins', 'We strongly recommend signing up for Mailchimp. We can link this and feed your newsletter subscribers into your Mailchimp account.', 'text', 0, 'Mailchimp or other email platform credentials', 1019, 0);

-- ==========================================
-- SECTION 2: INFO (Brand & Content)
-- ==========================================

INSERT INTO `rise_onboarding_template_sections` (`template_id`, `title`, `description`, `sort_order`, `is_collapsible`, `deleted`)
VALUES (
    @template_id,
    'Info (Brand & Content)',
    'Brand assets, content, and design information',
    2000,
    1,
    0
);

SET @section_info = LAST_INSERT_ID();

-- Specific requests
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_info, @template_id, 'Specific requests, functionalities or integrations', 'If desired', 'textarea', 0, 'Any specific features or integrations you need', 2000, 0);

-- Brand bible
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `allowed_file_types`, `max_file_size`, `sort_order`, `deleted`)
VALUES (@section_info, @template_id, 'Your brand bible', 'Upload your brand guidelines document if available', 'file', 0, 'pdf,doc,docx', 10240, 2001, 0);

-- Logo
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `allowed_file_types`, `max_file_size`, `sort_order`, `deleted`)
VALUES (@section_info, @template_id, 'Your logo', 'In PNG file format', 'file', 1, 'png', 5120, 2002, 0);

-- Colour usage
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_info, @template_id, 'Colour usage', 'If you don\'t have a brand guide, provide hex codes for your brand colors', 'text', 0, 'e.g., Primary: #6690F4, Secondary: #9ba7ca', 2003, 0);

-- Banner images
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `allowed_file_types`, `max_file_size`, `sort_order`, `deleted`)
VALUES (@section_info, @template_id, 'Banner Images', 'HORIZONTAL (not vertical) and a minimum of 1500 pixels wide and a maximum of 3000 pixels wide. We only accept PNG & JPG files. Ensure your images are compressed and ready to be uploaded < 1MB (500-900kb is perfect). Banner images should align with your brand.', 'multifile', 1, 'jpg,jpeg,png', 5120, 2004, 0);

-- Product images
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `allowed_file_types`, `max_file_size`, `sort_order`, `deleted`)
VALUES (@section_info, @template_id, 'Product Images', 'Where the Topline PIM is utilised, these images will be pre-populated on your behalf. If you are providing images to non-Topline products: Ideally square and min. 1080 x 1080 pixels or max. 2500 x 2500 pixels and named correctly. We only accept PNG & JPG files < 1MB.', 'multifile', 0, 'jpg,jpeg,png', 5120, 2005, 0);

-- Contact info
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_info, @template_id, 'Contact info', 'Phone number, Standard response times, Map location and/or street address, Additional information about your hours/premises etc', 'textarea', 1, 'All contact information for your store', 2006, 0);

-- Policy pages
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_info, @template_id, 'Policy pages', 'Privacy Policy, Terms of Service/Use, Shipping Policy, Refunds & Returns Policy, Cookies Notification. Shopify offers free templates for Privacy & Terms of Use.', 'textarea', 1, 'Provide policy content or indicate you want to use Shopify templates', 2007, 0);

-- ==========================================
-- SECTION 3: TECH STUFF
-- ==========================================

INSERT INTO `rise_onboarding_template_sections` (`template_id`, `title`, `description`, `sort_order`, `is_collapsible`, `deleted`)
VALUES (
    @template_id,
    'Tech Stuff',
    'Technical integrations and analytics setup',
    3000,
    1,
    0
);

SET @section_tech = LAST_INSERT_ID();

-- Google Search Console
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_tech, @template_id, 'Google Search Console', 'Your website will be submitted to Google. You\'ll have to provide your Google Account logins or add hello@refinedinnovation.ie as a user with Full permissions.', 'text', 1, 'Google Account email or confirmation that user has been added', 3000, 0);

-- UA-code (Google Analytics)
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_tech, @template_id, 'UA-code (Google Analytics)', 'Provide Google Analytics tracking ID or Google login information so we can find the script. Turn off your two-way verification.', 'text', 0, 'UA-XXXXXXXXX-X or Google login', 3001, 0);

-- Other scripts
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_tech, @template_id, 'Other scripts', 'Any other scripts you would like installed (such as live chat, review sites, email marketing tracking codes etc)', 'textarea', 0, 'List any additional scripts or tracking codes', 3002, 0);

-- ==========================================
-- SECTION 4: BRAIN DUMP
-- ==========================================

INSERT INTO `rise_onboarding_template_sections` (`template_id`, `title`, `description`, `sort_order`, `is_collapsible`, `deleted`)
VALUES (
    @template_id,
    'Brain Dump',
    'Anything else that springs to mind - be as specific or vague as you like!',
    4000,
    1,
    0
);

SET @section_braindump = LAST_INSERT_ID();

-- Brain dump free text
INSERT INTO `rise_onboarding_template_items` (`section_id`, `template_id`, `title`, `description`, `field_type`, `is_required`, `placeholder`, `sort_order`, `deleted`)
VALUES (@section_braindump, @template_id, 'Additional Notes & Requirements', 'Anything that springs to mind is relevant. Use this space to share any additional thoughts, requirements, or information that will help us build your perfect Shopify store.', 'textarea', 0, 'Share any additional thoughts, ideas, or requirements...', 4000, 0);
