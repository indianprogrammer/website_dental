-- One-time upgrade of legacy Australian-seeded settings/copy to Indian localisation.
-- Guarded by a marker so future user-authored content is never rewritten.
INSERT OR IGNORE INTO site_settings (key, value) VALUES ('_india_localisation_done', '');

-- Site settings
UPDATE site_settings SET value = replace(value, 'Australia/Melbourne', 'Asia/Kolkata')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_settings SET value = replace(value, 'Australian Eastern Time', 'Indian Standard Time (IST)')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_settings SET value = 'en-US' WHERE key='site_lang' AND (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_settings SET value = 'en_US' WHERE key='site_locale' AND (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_settings SET value = 'IN' WHERE key='country_code' AND (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';

-- Editable public copy
UPDATE site_content SET value = replace(value, 'APP 5 Collection Notice', 'Privacy Collection Notice')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, 'the Privacy Act 1988 (Cth)', 'the Digital Personal Data Protection Act, 2023')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, 'Booking APP 5 notice', 'Booking privacy notice')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, 'Health fund claiming & CDBS welcome', 'Cashless insurance & corporate dental benefits')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, 'Health funds card heading', 'Insurance & cashless options card heading')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, 'Health funds card text', 'Insurance card text')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, 'Health funds & CDBS', 'Insurance & cashless options')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, 'We can provide itemised accounts for health fund claims. Eligible children may access benefits under the Child Dental Benefits Schedule (CDBS) — please contact us to confirm eligibility.', 'We can provide itemised bills and treatment estimates for insurance reimbursement or cashless corporate dental plans. Please contact us to confirm the options available to you.')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, 'the *Privacy Act 1988* (Cth) and the Australian Privacy Principles (APPs)', 'the *Digital Personal Data Protection Act, 2023* (DPDP Act) and applicable Indian data protection rules')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, 'Health Care Identifier numbers', 'Aadhaar numbers or health insurance identifiers')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = replace(value, '## AHPRA & advertising', '## Registration & advertising')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = '<strong>Privacy Collection Notice:</strong> We collect your contact details solely to respond to your enquiry and arrange an appointment. We do not collect sensitive health information through this form. Your information is handled in accordance with our <a href="/privacy">Privacy Policy</a> and the Digital Personal Data Protection Act, 2023. Please do not include medical history here.'
  WHERE key='form_collection_notice' AND (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = '<strong>Privacy Collection Notice:</strong> We collect your name, phone, email and appointment preferences to confirm your booking and contact you about your visit. We do not collect sensitive health information through this form. See our <a href="/privacy">Privacy Policy</a> and the Digital Personal Data Protection Act, 2023. Please do not include medical history here.'
  WHERE key='book_collection_notice' AND (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
UPDATE site_content SET value = '**{clinic}** ("we", "us") is committed to protecting your privacy in accordance with the *Digital Personal Data Protection Act, 2023* (DPDP Act) and applicable Indian data protection rules.

## What we collect
When you submit an enquiry form on this website, we collect your name, phone number, optional email address, preferred call window, treatment interest, and any non-sensitive note you choose to provide. We also record basic attribution information such as the page you enquired from and UTM campaign parameters.

**We do not collect sensitive health information through our web forms.** Please do not include medical histories, Aadhaar numbers, health insurance identifiers, or details of health conditions in website messages.

## How we use it
We use your contact details solely to respond to your enquiry, contact you about your appointment request, and manage our clinic''s patient communication. We do not sell or disclose your details to third parties for marketing, except where required by law or with your consent.

## Access, correction and grievances
You may request access to, or correction or erasure of, the personal information we hold about you by contacting us at [{email}](mailto:{email}) or {phone}. If you have a grievance about our handling of your information, please contact us so we can respond.

## Registration & advertising
Information on this website is general in nature and does not constitute medical advice. Treatment suitability, fees, and outcomes vary between individuals and require a clinical assessment. We do not publish patient testimonials, outcome guarantees, or unverified before-and-after imagery.'
  WHERE key='privacy_body_md' AND (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';

-- Per-page SEO defaults
UPDATE page_seo SET meta_title = replace(meta_title, 'Geelong', 'Bengaluru'),
                    meta_desc  = replace(meta_desc, 'Geelong', 'Bengaluru')
  WHERE (SELECT value FROM site_settings WHERE key='_india_localisation_done') = '';
