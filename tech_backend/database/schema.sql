
CREATE DATABASE IF NOT EXISTS corelane_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE corelane_db;


/* =========================================
   1. ADMIN USERS
========================================= */

CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'admin')
        DEFAULT 'admin',
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   2. WEBSITE SETTINGS
========================================= */

CREATE TABLE IF NOT EXISTS website_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(200) NOT NULL
        DEFAULT 'Corelane',
    logo VARCHAR(500),
    favicon VARCHAR(500),
    tagline VARCHAR(255),
    phone VARCHAR(50),
    email VARCHAR(190),
    address TEXT,
    whatsapp_number VARCHAR(50),
    header_button_text VARCHAR(100),
    header_button_link VARCHAR(500),
    meta_title VARCHAR(255),
    meta_description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   3. NAVIGATION LINKS
========================================= */

CREATE TABLE IF NOT EXISTS navigation_links (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(100) NOT NULL,
    link VARCHAR(500) NOT NULL,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   4. HERO SECTION
========================================= */

CREATE TABLE IF NOT EXISTS hero_section (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    badge_text VARCHAR(150),
    title VARCHAR(255),
    highlighted_title VARCHAR(255),
    description TEXT,
    background_image VARCHAR(500),
    primary_button_text VARCHAR(100),
    primary_button_link VARCHAR(500),
    secondary_button_text VARCHAR(100),
    secondary_button_link VARCHAR(500),
    warranty_title VARCHAR(255),
    warranty_description VARCHAR(255),
    warranty_icon VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   5. SERVICE BENEFITS
========================================= */

CREATE TABLE IF NOT EXISTS service_benefits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    icon VARCHAR(100),
    icon_color VARCHAR(30),
    background_color VARCHAR(30),
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   6. SERVICES SECTION
========================================= */

CREATE TABLE IF NOT EXISTS services_section (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    badge_text VARCHAR(150),
    title VARCHAR(255),
    highlighted_title VARCHAR(255),
    description TEXT,
    background_image VARCHAR(500),
    button_text VARCHAR(100),
    button_link VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   7. SERVICES
========================================= */

CREATE TABLE IF NOT EXISTS services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    icon VARCHAR(100),
    icon_color VARCHAR(30),
    background_color VARCHAR(30),
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   8. PRODUCT CATEGORIES
========================================= */

CREATE TABLE IF NOT EXISTS product_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(500),
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   9. PRODUCTS
========================================= */

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    description TEXT,
    short_description VARCHAR(500),
    image VARCHAR(500),
    brand VARCHAR(150),
    model_number VARCHAR(150),
    specifications TEXT,
    price DECIMAL(12,2) DEFAULT NULL,
    button_text VARCHAR(100) DEFAULT 'Enquire Now',
    button_link VARCHAR(500),
    badge_text VARCHAR(100),
    display_order INT DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_product_category
        FOREIGN KEY (category_id)
        REFERENCES product_categories(id)
        ON DELETE SET NULL
);


/* =========================================
   10. ABOUT SECTION
========================================= */

CREATE TABLE IF NOT EXISTS about_section (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    badge_text VARCHAR(150),
    title VARCHAR(255),
    highlighted_title VARCHAR(255),
    description TEXT,
    image VARCHAR(500),

    first_badge_title VARCHAR(150),
    first_badge_description VARCHAR(255),
    first_badge_icon VARCHAR(100),

    second_badge_title VARCHAR(150),
    second_badge_description VARCHAR(255),
    second_badge_icon VARCHAR(100),

    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   11. ABOUT FEATURES
========================================= */

CREATE TABLE IF NOT EXISTS about_features (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    icon VARCHAR(100),
    icon_color VARCHAR(30),
    background_color VARCHAR(30),
    link VARCHAR(500),
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   12. FEATURED SECTION
========================================= */

CREATE TABLE IF NOT EXISTS featured_section (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    badge_text VARCHAR(150),
    title VARCHAR(255),
    highlighted_title VARCHAR(255),
    description TEXT,
    image VARCHAR(500),
    button_text VARCHAR(100),
    button_link VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   13. FEATURED ITEMS
========================================= */

CREATE TABLE IF NOT EXISTS featured_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    icon VARCHAR(100),
    icon_color VARCHAR(30),
    background_color VARCHAR(30),
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   14. SOLUTIONS SECTION
========================================= */

CREATE TABLE IF NOT EXISTS solutions_section (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    badge_text VARCHAR(150),
    title VARCHAR(255),
    highlighted_title VARCHAR(255),
    description TEXT,
    image VARCHAR(500),
    background_image VARCHAR(500),
    button_text VARCHAR(100),
    button_link VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   15. WHY CHOOSE US SECTION
========================================= */

CREATE TABLE IF NOT EXISTS why_choose_section (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    badge_text VARCHAR(150),
    title VARCHAR(255),
    highlighted_title VARCHAR(255),
    description TEXT,
    image VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   16. WHY CHOOSE US ITEMS
========================================= */

CREATE TABLE IF NOT EXISTS why_choose_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    icon VARCHAR(100),
    icon_color VARCHAR(30),
    background_color VARCHAR(30),
    link VARCHAR(500),
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   17. PROMOTION SECTION
========================================= */

CREATE TABLE IF NOT EXISTS promotion_section (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    badge_text VARCHAR(150),
    title VARCHAR(255),
    highlighted_title VARCHAR(255),
    description TEXT,
    background_image VARCHAR(500),
    button_text VARCHAR(100),
    button_link VARCHAR(500),
    additional_text VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   18. CONTACT SECTION
========================================= */

CREATE TABLE IF NOT EXISTS contact_section (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    badge_text VARCHAR(150),
    title VARCHAR(255),
    highlighted_title VARCHAR(255),
    description TEXT,
    image VARCHAR(500),
    phone VARCHAR(50),
    email VARCHAR(190),
    address TEXT,
    working_hours VARCHAR(255),
    whatsapp_number VARCHAR(50),
    map_url TEXT,
    form_title VARCHAR(200),
    form_description TEXT,
    button_text VARCHAR(100),
    success_message VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   19. CONTACT ENQUIRIES
========================================= */

CREATE TABLE IF NOT EXISTS contact_enquiries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190),
    phone VARCHAR(50),
    company VARCHAR(200),
    subject VARCHAR(255),
    enquiry_type VARCHAR(150),
    message TEXT NOT NULL,

    status ENUM(
        'new',
        'read',
        'replied',
        'closed'
    ) DEFAULT 'new',

    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_enquiry_status (status),
    INDEX idx_enquiry_date (created_at)
);


/* =========================================
   20. REVIEWS SECTION
========================================= */

CREATE TABLE IF NOT EXISTS reviews_section (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    badge_text VARCHAR(150),
    title VARCHAR(255),
    highlighted_title VARCHAR(255),
    second_title VARCHAR(255),
    description TEXT,
    form_title VARCHAR(200),
    form_description TEXT,
    button_text VARCHAR(100),
    success_message VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   21. CUSTOMER REVIEWS
========================================= */

CREATE TABLE IF NOT EXISTS customer_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(150) NOT NULL,
    city VARCHAR(150),
    avatar_image VARCHAR(500),
    avatar_color VARCHAR(30) DEFAULT '#6841d9',
    rating TINYINT UNSIGNED NOT NULL,
    review_message TEXT NOT NULL,

    status ENUM(
        'pending',
        'approved',
        'rejected'
    ) DEFAULT 'pending',

    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT chk_review_rating
        CHECK (rating BETWEEN 1 AND 5),

    INDEX idx_review_status (status)
);


/* =========================================
   22. FOOTER SETTINGS
========================================= */

CREATE TABLE IF NOT EXISTS footer_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(200),
    logo VARCHAR(500),
    description TEXT,
    phone VARCHAR(50),
    phone_link VARCHAR(500),
    email VARCHAR(190),
    email_link VARCHAR(500),
    address TEXT,
    copyright_text VARCHAR(255),
    background_color VARCHAR(30)
        DEFAULT '#18081f',
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);


/* =========================================
   23. FOOTER LINKS
========================================= */

CREATE TABLE IF NOT EXISTS footer_links (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(150) NOT NULL,
    link VARCHAR(500) NOT NULL,
    column_number TINYINT UNSIGNED DEFAULT 1,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);
