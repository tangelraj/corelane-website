
<?php

require_once __DIR__ . '/../includes/public-security.php';

$db = null;


// ==========================================
// PROCESS CUSTOMER REVIEW
// ==========================================

try {

    // READ JSON REQUEST

    $input = readPublicJson();


    // DATABASE CONNECTION

    $db = getDatabase();


    // MAXIMUM 3 ATTEMPTS PER 15 MINUTES

    checkPublicRateLimit(

        $db,

        'customer_review',

        3,

        900

    );


    // HONEYPOT VALIDATION

    checkHoneypot($input);


    // ======================================
    // READ FORM FIELDS
    // ======================================

    $name = $input['customer_name'] ?? '';

    $city = $input['city'] ?? '';

    $message = $input['review_message'] ?? '';

    $ratingValue = $input['rating'] ?? null;


    if (
        !is_string($name) ||
        !is_string($city) ||
        !is_string($message)
    ) {

        throw new PublicFormException(
            'Invalid review details.',
            422
        );
    }

    $name = trim($name);

    $city = trim($city);

    $message = trim($message);


    // ======================================
    // VALIDATE CUSTOMER NAME
    // ======================================

    if (
        mb_strlen($name) < 2 ||
        mb_strlen($name) > 100
    ) {

        throw new PublicFormException(
            'Please enter a valid customer name.',
            422
        );
    }


    // ======================================
    // VALIDATE CITY
    // ======================================

    if (mb_strlen($city) > 150) {

        throw new PublicFormException(
            'City must not exceed 150 characters.',
            422
        );
    }


    // ======================================
    // VALIDATE RATING
    // ======================================

    if (
        !is_int($ratingValue) &&
        !is_string($ratingValue)
    ) {

        throw new PublicFormException(
            'Please select a valid star rating.',
            422
        );
    }

    $rating = filter_var(

        $ratingValue,

        FILTER_VALIDATE_INT,

        [

            'options' => [

                'min_range' => 1,

                'max_range' => 5,

            ],

        ]

    );

    if ($rating === false) {

        throw new PublicFormException(
            'Rating must be between 1 and 5.',
            422
        );
    }


    // ======================================
    // VALIDATE REVIEW MESSAGE
    // ======================================

    if (
        mb_strlen($message) < 5 ||
        mb_strlen($message) > 2000
    ) {

        throw new PublicFormException(
            'Review must contain 5 to 2000 characters.',
            422
        );
    }


    // ======================================
    // CHECK REVIEWS SECTION
    // ======================================

    $section = $db->query(
        "SELECT success_message

         FROM reviews_section

         WHERE id = 1

         AND is_active = 1

         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

    if (!$section) {

        throw new PublicFormException(
            'Review submission is currently unavailable.',
            503
        );
    }


    // ======================================
    // CUSTOMER AVATAR COLOR
    // ======================================

    $avatarColors = [

        '#6841d9',

        '#e59b3d',

        '#5129cc',

        '#68188b',

        '#df8437',

    ];

    $avatarColor = $avatarColors[
        random_int(0, count($avatarColors) - 1)
    ];


    // ======================================
    // START TRANSACTION
    // ======================================

    $db->beginTransaction();


    // ======================================
    // PREVENT DUPLICATE REVIEWS
    // ======================================

    reservePublicSubmission(

        $db,

        'customer_review',

        [

            $name,

            $city,

            $rating,

            $message,

        ]

    );


    // ======================================
    // SAVE REVIEW AS PENDING
    // ======================================

    $statement = $db->prepare(
        "INSERT INTO customer_reviews
        (
            customer_name,
            city,
            avatar_image,
            avatar_color,
            rating,
            review_message,
            status,
            display_order,
            is_active
        )
        VALUES
        (
            :customer_name,
            :city,
            NULL,
            :avatar_color,
            :rating,
            :review_message,
            'pending',
            0,
            1
        )"
    );

    $statement->execute([

        'customer_name' => $name,

        'city' => $city !== '' ? $city : null,

        'avatar_color' => $avatarColor,

        'rating' => $rating,

        'review_message' => $message,

    ]);

    $reviewId = (int) $db->lastInsertId();


    // SAVE TRANSACTION

    $db->commit();


    // CLEAN EXPIRED SECURITY RECORDS

    cleanupPublicSecurity($db);


    // ======================================
    // SUCCESS RESPONSE
    // ======================================

    $successMessage = $section['success_message']
        ?: 'Thank you! Your review has been submitted for approval.';

    jsonResponse(

        true,

        $successMessage,

        [

            'id' => $reviewId,

            'status' => 'pending',

            'message' => $successMessage,

        ],

        201

    );


// ==========================================
// ERROR HANDLING
// ==========================================

} catch (Throwable $exception) {

    publicFormError(

        $exception,

        $db,

        'Unable to submit your review. Please try again later.'

    );
}
