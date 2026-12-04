
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();


    // =====================================
    // WHY CHOOSE US SECTION
    // =====================================

    $sectionStatement = $db->query(
        "SELECT *
         FROM why_choose_section
         WHERE id = 1
         AND is_active = 1
         LIMIT 1"
    );

    $section = $sectionStatement->fetch(
        PDO::FETCH_ASSOC
    );


    // =====================================
    // WHY CHOOSE US ITEMS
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
                link,
                display_order,
                is_active

             FROM why_choose_items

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
    // RETURN JSON RESPONSE
    // =====================================

    return [

        'section' => $section ?: null,

        'items' => $items,

    ];

});
