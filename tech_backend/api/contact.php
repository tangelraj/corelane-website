
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();

    $section = $db->query(
        "SELECT *
         FROM contact_section
         WHERE id = 1
         AND is_active = 1
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

    $types = [];

    if ($section) {

        $types = $db->query(
            "SELECT id, name, display_order
             FROM enquiry_types
             WHERE is_active = 1
             ORDER BY display_order ASC, id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

    }

    return [

        'section' => $section ?: null,

        'enquiry_types' => $types,

    ];

});
