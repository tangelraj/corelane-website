
<?php

require_once __DIR__ . '/../includes/content.php';

contentApi(function () {

    $db = getDatabase();

    // GET REVIEWS SECTION

    $section = $db->query(
        "SELECT *
         FROM reviews_section
         WHERE id = 1
         AND is_active = 1
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);


    // GET APPROVED CUSTOMER REVIEWS

    $reviews = [];

    if ($section) {

        $statement = $db->query(
            "SELECT
                id,
                customer_name,
                city,
                avatar_image,
                avatar_color,
                rating,
                review_message,
                display_order,
                created_at

             FROM customer_reviews

             WHERE status = 'approved'
             AND is_active = 1

             ORDER BY display_order ASC, id DESC"
        );

        $reviews = $statement->fetchAll(
            PDO::FETCH_ASSOC
        );

    }


    // RETURN JSON RESPONSE

    return [

        'section' => $section ?: null,

        'items' => $reviews,

    ];

});
