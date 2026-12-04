
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();


    // ==========================================
    // GET FOOTER SETTINGS
    // ==========================================

    $settings = $db->query(
        "SELECT *
         FROM footer_settings
         WHERE id = 1
         AND is_active = 1
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);


    // ==========================================
    // GET FOOTER NAVIGATION LINKS
    // ==========================================

    $links = [];

    if ($settings) {

        $statement = $db->query(
            "SELECT
                id,
                label,
                link,
                column_number,
                display_order,
                is_active

             FROM footer_links

             WHERE is_active = 1

             ORDER BY
                column_number ASC,
                display_order ASC,
                id ASC"
        );

        $links = $statement->fetchAll(
            PDO::FETCH_ASSOC
        );

    }


    // ==========================================
    // RETURN FOOTER DATA
    // ==========================================

    return [

        'settings' => $settings ?: null,

        'links' => $links,

    ];

});
