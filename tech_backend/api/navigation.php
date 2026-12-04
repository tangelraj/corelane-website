
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();

    $statement = $db->query(
        "SELECT
            id,
            label,
            link,
            display_order,
            is_active
         FROM navigation_links
         WHERE is_active = 1
         ORDER BY display_order ASC, id ASC"
    );

    return $statement->fetchAll(PDO::FETCH_ASSOC);

});
