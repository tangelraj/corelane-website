
<?php

require_once __DIR__ . '/../includes/public-security.php';

$db = null;


// ==========================================
// PROCESS CUSTOMER ENQUIRY
// ==========================================

try {

    // READ JSON REQUEST

    $input = readPublicJson();


    // DATABASE CONNECTION

    $db = getDatabase();


    // MAXIMUM 5 ATTEMPTS PER 15 MINUTES

    checkPublicRateLimit(
        $db,
        'contact_enquiry',
        5,
        900
    );


    // HONEYPOT VALIDATION

    checkHoneypot($input);


    // ======================================
    // REQUIRED FIELDS
    // ======================================

    $fields = [

        'name',

        'email',

        'phone',

        'enquiry_type',

        'message',

    ];

    foreach ($fields as $field) {

        if (
            !isset($input[$field]) ||
            !is_string($input[$field])
        ) {

            throw new PublicFormException(
                'Please complete all required fields.',
                422
            );
        }
    }


    // ======================================
    // READ FORM VALUES
    // ======================================

    $name = trim($input['name']);

    $email = trim($input['email']);

    $phone = trim($input['phone']);

    $enquiryType = trim($input['enquiry_type']);

    $message = trim($input['message']);


    // ======================================
    // VALIDATE NAME
    // ======================================

    if (
        mb_strlen($name) < 2 ||
        mb_strlen($name) > 100
    ) {

        throw new PublicFormException(
            'Please enter a valid name.',
            422
        );
    }


    // ======================================
    // VALIDATE EMAIL
    // ======================================

    if (
        mb_strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        throw new PublicFormException(
            'Please enter a valid email address.',
            422
        );
    }


    // ======================================
    // VALIDATE PHONE
    // ======================================

    $phoneDigits = preg_replace(
        '/\D/',
        '',
        $phone
    );

    if (
        strlen($phone) > 20 ||
        !preg_match('/^\+?[0-9 ()-]+$/', $phone) ||
        strlen($phoneDigits) < 7 ||
        strlen($phoneDigits) > 15
    ) {

        throw new PublicFormException(
            'Please enter a valid phone number.',
            422
        );
    }


    // ======================================
    // VALIDATE MESSAGE
    // ======================================

    if (
        mb_strlen($message) < 5 ||
        mb_strlen($message) > 2000
    ) {

        throw new PublicFormException(
            'Message must contain 5 to 2000 characters.',
            422
        );
    }


    // ======================================
    // VALIDATE ENQUIRY TYPE
    // ======================================

    if (
        $enquiryType === '' ||
        mb_strlen($enquiryType) > 150
    ) {

        throw new PublicFormException(
            'Please select an enquiry type.',
            422
        );
    }


    // ======================================
    // CHECK CONTACT SECTION
    // ======================================

    $section = $db->query(
        "SELECT success_message

         FROM contact_section

         WHERE id = 1

         AND is_active = 1

         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

    if (!$section) {

        throw new PublicFormException(
            'Enquiry submission is currently unavailable.',
            503
        );
    }


    // ======================================
    // CHECK AVAILABLE ENQUIRY TYPE
    // ======================================

    $typeStatement = $db->prepare(
        "SELECT name

         FROM enquiry_types

         WHERE name = ?

         AND is_active = 1

         LIMIT 1"
    );

    $typeStatement->execute([
        $enquiryType
    ]);

    $validType = $typeStatement->fetchColumn();

    if ($validType === false) {

        throw new PublicFormException(
            'Please select an available enquiry type.',
            422
        );
    }


    // ======================================
    // START SUBMISSION TRANSACTION
    // ======================================

    $db->beginTransaction();


    // ======================================
    // PREVENT DUPLICATE SUBMISSIONS
    // ======================================

    reservePublicSubmission(

        $db,

        'contact_enquiry',

        [

            $name,

            $email,

            $phoneDigits,

            $validType,

            $message,

        ]

    );


    // ======================================
    // SAVE CUSTOMER ENQUIRY
    // ======================================

    $statement = $db->prepare(
        "INSERT INTO contact_enquiries
        (
            name,
            email,
            phone,
            enquiry_type,
            message,
            status
        )
        VALUES (?, ?, ?, ?, ?, 'new')"
    );

    $statement->execute([

        $name,

        $email,

        $phone,

        $validType,

        $message,

    ]);

    $enquiryId = (int) $db->lastInsertId();


    // SAVE TRANSACTION

    $db->commit();


    // CLEAN EXPIRED SECURITY RECORDS

    cleanupPublicSecurity($db);


    // ======================================
    // SUCCESS RESPONSE
    // ======================================

    $successMessage = $section['success_message']
        ?: 'Thank you! Your enquiry has been submitted successfully.';

    jsonResponse(

        true,

        $successMessage,

        [

            'id' => $enquiryId,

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

        'Unable to submit your enquiry. Please try again later.'

    );
}
