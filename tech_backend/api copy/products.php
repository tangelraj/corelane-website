
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();


    // =====================================
    // PRODUCTS SECTION
    // =====================================

    $sectionStatement = $db->query(
        "SELECT *
         FROM products_section
         WHERE id = 1
         AND is_active = 1
         LIMIT 1"
    );

    $section = $sectionStatement->fetch(
        PDO::FETCH_ASSOC
    );


    // =====================================
    // DEFAULT RESPONSE
    // =====================================

    $categories = [];

    $products = [];


    if ($section) {


        // =================================
        // ACTIVE PRODUCT CATEGORIES
        // =================================

        $categoryStatement = $db->query(
            "SELECT
                id,
                name,
                slug,
                description,
                image,
                display_order,
                is_active
             FROM product_categories
             WHERE is_active = 1
             ORDER BY
                display_order ASC,
                id ASC"
        );

        $categories = $categoryStatement->fetchAll(
            PDO::FETCH_ASSOC
        );


        // =================================
        // ACTIVE PRODUCTS
        // =================================

        $productStatement = $db->query(
            "SELECT
                p.id,
                p.category_id,
                p.name,
                p.slug,
                p.description,
                p.short_description,
                p.image,
                p.brand,
                p.model_number,
                p.specifications,
                p.price,
                p.button_text,
                p.button_link,
                p.badge_text,
                p.display_order,
                p.is_featured,
                p.is_active,

                c.name AS category_name,
                c.slug AS category_slug

             FROM products p

             LEFT JOIN product_categories c
                ON p.category_id = c.id

             WHERE p.is_active = 1

             AND (
                p.category_id IS NULL
                OR c.is_active = 1
             )

             ORDER BY
                p.display_order ASC,
                p.id ASC"
        );

        $products = $productStatement->fetchAll(
            PDO::FETCH_ASSOC
        );

    }


    // =====================================
    // RETURN JSON RESPONSE
    // =====================================

    return [

        'section' => $section ?: null,

        'categories' => $categories,

        'products' => $products,

    ];

});
