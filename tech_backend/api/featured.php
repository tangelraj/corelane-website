
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();


    // =====================================
    // FEATURED SECTION
    // =====================================

    $sectionStatement = $db->query(
        "SELECT *
         FROM featured_section
         WHERE id = 1
         AND is_active = 1
         LIMIT 1"
    );

    $section = $sectionStatement->fetch(
        PDO::FETCH_ASSOC
    );


    // =====================================
    // FEATURED ITEMS
    // =====================================

    $items = [];

    if ($section) {

        $itemStatement = $db->query(
            "SELECT
                id,
                title,
                description,
                icon,
                icon_color,
                background_color,
                display_order,
                is_active

             FROM featured_items

             WHERE is_active = 1

             ORDER BY
                display_order ASC,
                id ASC"
        );

        $items = $itemStatement->fetchAll(
            PDO::FETCH_ASSOC
        );

    }


    // =====================================
    // RETURN RESPONSE
    // =====================================

    return [

        'section' => $section ?: null,

        'items' => $items,

    ];

});
