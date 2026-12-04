<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/content.php";

contentApi(function () {

    $db = getDatabase();

    $products = $db->query(
        "SELECT
            p.*,
            c.name AS category_name
         FROM products p
         LEFT JOIN product_categories c
            ON p.category_id = c.id
         WHERE p.is_active = 1
           AND (
               p.category_id IS NULL
               OR c.is_active = 1
           )
         ORDER BY p.display_order ASC, p.id ASC"
    )->fetchAll();


    return [

        "website" => getSection("website_settings"),

        "navigation" => getItems("navigation_links"),

        "hero" => [
            "section" => getSection("hero_section"),
            "benefits" => getItems("service_benefits"),
        ],

        "services" => [
            "section" => getSection("services_section"),
            "items" => getItems("services"),
        ],

        "products" => [
            "categories" => getItems("product_categories"),
            "items" => $products,
        ],

        "about" => [
            "section" => getSection("about_section"),
            "features" => getItems("about_features"),
        ],

        "featured" => [
            "section" => getSection("featured_section"),
            "items" => getItems("featured_items"),
        ],

        "solutions" => getSection("solutions_section"),

        "why_choose" => [
            "section" => getSection("why_choose_section"),
            "items" => getItems("why_choose_items"),
        ],

        "promotion" => getSection("promotion_section"),

        "contact" => getSection("contact_section"),

        "reviews" => [
            "section" => getSection("reviews_section"),
            "items" => getItems("customer_reviews"),
        ],

        "footer" => [
            "section" => getSection("footer_settings"),
            "links" => getItems("footer_links"),
        ],

    ];

});
