
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();

    // Get main section content

    $sectionStatement = $db->query(
        "SELECT *
         FROM services_section
         WHERE id = 1
         AND is_active = 1
         LIMIT 1"
    );

    $section = $sectionStatement->fetch(
        PDO::FETCH_ASSOC
    );


    // Get active service cards

    $services = [];

    if ($section) {

        $statement = $db->query(
            "SELECT
                id,
                title,
                description,
                icon,
                icon_color,
                background_color,
                display_order,
                is_active
             FROM services
             WHERE is_active = 1
             ORDER BY
                display_order ASC,
                id ASC"
        );

        $services = $statement->fetchAll(
            PDO::FETCH_ASSOC
        );

    }


    return [

        'section' => $section ?: null,

        'items' => $services,

    ];

});
