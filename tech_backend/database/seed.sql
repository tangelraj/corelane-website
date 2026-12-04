
USE corelane_db;

START TRANSACTION;


/* =========================================
   1. WEBSITE SETTINGS
========================================= */

INSERT INTO website_settings (
    company_name,
    logo,
    tagline,
    phone,
    email,
    address,
    header_button_text,
    header_button_link,
    meta_title,
    meta_description,
    is_active
) VALUES (
    'Corelane',
    '/images/logo.png',
    'Computer Sales & Service',
    '+00 00000 00000',
    'hello@yourbusiness.com',
    'Your street address, City',
    'Get in Touch',
    '#contact',
    'Corelane Computers',
    'Computer sales and service – laptops, desktops, peripherals and networking accessories.',
    1
);


/* =========================================
   2. NAVIGATION LINKS
========================================= */

INSERT INTO navigation_links (
    label,
    link,
    display_order
) VALUES
('Home', '#home', 1),
('Services', '#services', 2),
('Products', '#products', 3),
('About', '#about', 4),
('Contact', '#contact', 5);


/* =========================================
   3. HERO SECTION
========================================= */

INSERT INTO hero_section (
    badge_text,
    title,
    highlighted_title,
    description,
    background_image,
    primary_button_text,
    primary_button_link,
    secondary_button_text,
    secondary_button_link,
    warranty_title,
    warranty_description,
    warranty_icon
) VALUES (
    'COMPUTER SALES & SERVICE',
    'One supplier for',
    'every piece',
    'We supply the products and accessories needed for a complete computer setup – from the screen you look at to the cable that connects you.',
    '/images/hero-computer.jpg',
    'Explore Products',
    '#products',
    'Request a Quote',
    '#contact',
    '1-Year Service Warranty',
    '(Warranty Protection Included)',
    'ShieldCheck'
);


/* =========================================
   4. HERO SERVICE BENEFITS
========================================= */

INSERT INTO service_benefits (
    title,
    icon,
    icon_color,
    background_color,
    display_order
) VALUES
(
    'Laptop Services',
    'Laptop',
    '#ffffff',
    '#68188b',
    1
),
(
    'Network Solutions',
    'Wifi',
    '#ffffff',
    '#68188b',
    2
),
(
    'Maintenance Plans',
    'Wrench',
    '#ffffff',
    '#df8437',
    3
);


/* =========================================
   5. SERVICES SECTION
========================================= */

INSERT INTO services_section (
    badge_text,
    title,
    highlighted_title,
    description,
    button_text,
    button_link
) VALUES (
    'LAPTOP & COMPUTER SERVICE',
    'When something isn''t right,',
    'bring it in.',
    'Describe the problem you’re facing and we’ll get back to you about service for your laptop or desktop.',
    'Enquire for Service',
    '#contact'
);


/* =========================================
   6. SERVICE CARDS
========================================= */

INSERT INTO services (
    title,
    description,
    icon,
    icon_color,
    background_color,
    display_order
) VALUES
(
    'Laptop service',
    'Help when your laptop isn''t working as it should.',
    'Wrench',
    '#df8437',
    '#fbefe3',
    1
),
(
    'Desktop service',
    'Support for desktop computers at home or work.',
    'Monitor',
    '#7442d7',
    '#eee7fa',
    2
),
(
    'Slow performance',
    'Look into sluggish startup and everyday slowness.',
    'Gauge',
    '#7442d7',
    '#eee7fa',
    3
),
(
    'Hardware issues',
    'Check components that may need attention.',
    'HardDrive',
    '#df8437',
    '#fbefe3',
    4
);


/* =========================================
   7. ABOUT SECTION
========================================= */

INSERT INTO about_section (
    badge_text,
    title,
    highlighted_title,
    description,
    first_badge_title,
    first_badge_description,
    first_badge_icon,
    second_badge_title,
    second_badge_description,
    second_badge_icon
) VALUES (
    'ABOUT US',
    'Your Trusted Partner',
    'for Computer Solutions',
    'We provide a complete range of computer solutions, including laptop and desktop sales, professional computer service, and a wide selection of accessories and peripherals – all designed to meet your personal and business needs.',
    'Reliable Solutions',
    'For home, office and business.',
    'ShieldCheck',
    'Quality Products',
    'Trusted brands. Better performance.',
    'Monitor'
);


/* =========================================
   8. ABOUT FEATURES
========================================= */

INSERT INTO about_features (
    title,
    description,
    icon,
    icon_color,
    background_color,
    link,
    display_order
) VALUES
(
    'Computer Sales',
    'Get the right laptop or desktop for work, study or everyday use.',
    'Monitor',
    '#7442d7',
    '#f1ecfa',
    '#products',
    1
),
(
    'Service Support',
    'Keep your devices running smoothly with reliable and professional service support.',
    'Settings',
    '#df8437',
    '#fcf1e4',
    '#services',
    2
),
(
    'Accessories & Peripherals',
    'Enhance your setup with quality accessories and performance peripherals.',
    'Mic',
    '#7442d7',
    '#f1ecfa',
    '#products',
    3
);


/* =========================================
   9. LAPTOP & COMPUTER SALES
========================================= */

INSERT INTO featured_section (
    badge_text,
    title,
    highlighted_title,
    description,
    button_text,
    button_link
) VALUES (
    'LAPTOP & COMPUTER SALES',
    'Find the computer that fits',
    'how you work.',
    'Whether you need a laptop to carry or a desktop to settle into, tell us what you need it for and we’ll help you explore the options available.',
    'Enquire about a computer',
    '#contact'
);


/* =========================================
   10. FEATURED ITEMS
========================================= */

INSERT INTO featured_items (
    title,
    description,
    icon,
    icon_color,
    background_color,
    display_order
) VALUES
(
    'Laptops',
    'For work, study and travel',
    'Laptop',
    '#68188b',
    '#f1e4f8',
    1
),
(
    'Desktops',
    'For home and office desks',
    'MonitorCheck',
    '#df8437',
    '#fcf1e4',
    2
);


/* =========================================
   11. SOLUTIONS SECTION
========================================= */

INSERT INTO solutions_section (
    title
) VALUES (
    'One supplier for every piece'
);


/* =========================================
   12. WHY CHOOSE US SECTION
========================================= */

INSERT INTO why_choose_section (
    badge_text,
    title,
    highlighted_title
) VALUES (
    'WHY CHOOSE US',
    'Built around',
    'your whole setup.'
);


/* =========================================
   13. WHY CHOOSE US ITEMS
========================================= */

INSERT INTO why_choose_items (
    title,
    description,
    icon,
    icon_color,
    background_color,
    link,
    display_order
) VALUES
(
    'Complete Computer Solutions',
    'Products and accessories for a computer setup.',
    'Laptop',
    '#df8437',
    '#fcf1e4',
    '#products',
    1
),
(
    'Product Variety',
    'Laptops, desktops, peripherals, and networking accessories.',
    'ShieldCheck',
    '#68188b',
    '#f1e4f8',
    '#products',
    2
),
(
    'Sales & Service',
    'Computer purchasing and service support.',
    'Headphones',
    '#df8437',
    '#fcf1e4',
    '#services',
    3
),
(
    'Easy Enquiries',
    'A straightforward way to enquire about products and services.',
    'Zap',
    '#68188b',
    '#f1e4f8',
    '#contact',
    4
);


/* =========================================
   14. PROMOTION SECTION
========================================= */

INSERT INTO promotion_section (
    badge_text,
    title,
    highlighted_title,
    description,
    button_text,
    button_link,
    additional_text
) VALUES (
    'HAVE A QUESTION?',
    'Let''s talk',
    'computers.',
    'Looking for a product, an accessory, or service for your computer? Send us an enquiry.',
    'Get in Touch',
    '#contact',
    'Products · Accessories · Service'
);


/* =========================================
   15. CONTACT SECTION
========================================= */

INSERT INTO contact_section (
    phone,
    email,
    address
) VALUES (
    '+00 00000 00000',
    'hello@yourbusiness.com',
    'Your street address, City'
);


/* =========================================
   16. REVIEWS SECTION
========================================= */

INSERT INTO reviews_section (
    badge_text,
    title,
    highlighted_title,
    second_title,
    description,
    form_title,
    form_description,
    button_text,
    success_message
) VALUES (
    'CUSTOMER REVIEWS',
    'What our',
    'customers',
    'say',
    'Real people. Real experiences. Trusted by many.',
    'Write a Review',
    'Share your experience with us. Your feedback helps us serve you better.',
    'Submit Review',
    'Thank you! Your review has been submitted for approval.'
);


/* =========================================
   17. FOOTER SETTINGS
========================================= */

INSERT INTO footer_settings (
    company_name,
    logo,
    description,
    phone,
    email,
    address,
    copyright_text,
    background_color
) VALUES (
    'Corelane',
    '/images/logo.png',
    'Computer sales and service – laptops, desktops, peripherals and networking accessories.',
    '+00 00000 00000',
    'hello@yourbusiness.com',
    'Your street address, City',
    '© 2026 Corelane Computers',
    '#18081f'
);


/* =========================================
   18. FOOTER LINKS
========================================= */

INSERT INTO footer_links (
    label,
    link,
    column_number,
    display_order
) VALUES
('Home', '#home', 1, 1),
('Services', '#services', 1, 2),
('Contact', '#contact', 1, 3),
('Products', '#products', 2, 1),
('About', '#about', 2, 2);


COMMIT;
