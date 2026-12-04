
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();


    // =====================================
    // SOLUTIONS SECTION
    // =====================================

    $sectionStatement = $db->query(
        "SELECT *
         FROM solutions_section
         WHERE id = 1
         AND is_active = 1
         LIMIT 1"
    );

    $section = $sectionStatement->fetch(
        PDO::FETCH_ASSOC
    );


    // =====================================
    // SOLUTIONS CATEGORY ITEMS
    // =====================================

    $items = [];

    if ($section) {

        $itemStatement = $db->query(
            "SELECT
                id,
                title,
                icon,
                icon_color,
                background_color,
                link,
                display_order,
                is_active

             FROM solutions_items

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
    // JSON RESPONSE
    // =====================================

    return [

        'section' => $section ?: null,

        'items' => $items,

    ];

});
