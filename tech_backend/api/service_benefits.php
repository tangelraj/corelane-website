
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();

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
         FROM service_benefits
         WHERE is_active = 1
         ORDER BY
            display_order ASC,
            id ASC"
    );

    return $statement->fetchAll(
        PDO::FETCH_ASSOC
    );

});
