
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();


    // =====================================
    // PROMOTION SECTION
    // =====================================

    $statement = $db->query(
        "SELECT
            id,
            badge_text,
            title,
            highlighted_title,
            description,
            background_image,
            button_text,
            button_link,
            additional_text,
            is_active

         FROM promotion_section

         WHERE id = 1
         AND is_active = 1

         LIMIT 1"
    );


    $section = $statement->fetch(
        PDO::FETCH_ASSOC
    );


    // =====================================
    // RETURN JSON RESPONSE
    // =====================================

    return [

        'section' => $section ?: null,

    ];

});
