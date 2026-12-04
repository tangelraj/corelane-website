
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();


    // =====================================
    // ABOUT SECTION
    // =====================================

    $sectionStatement = $db->query(
        "SELECT *
         FROM about_section
         WHERE id = 1
         AND is_active = 1
         LIMIT 1"
    );

    $section = $sectionStatement->fetch(
        PDO::FETCH_ASSOC
    );


    // =====================================
    // ABOUT FEATURES
    // =====================================

    $features = [];

    if ($section) {

        $featureStatement = $db->query(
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

             FROM about_features

             WHERE is_active = 1

             ORDER BY
                display_order ASC,
                id ASC"
        );

        $features = $featureStatement->fetchAll(
            PDO::FETCH_ASSOC
        );

    }


    // =====================================
    // JSON RESPONSE
    // =====================================

    return [

        'section' => $section ?: null,

        'items' => $features,

    ];

});
