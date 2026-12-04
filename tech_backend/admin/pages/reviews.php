
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Customer Reviews Management';
$pageUrl = '/admin/pages/reviews.php';

$error = '';
$success = '';

$allowedStatuses = [
    'pending',
    'approved',
    'rejected'
];


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function reviewEscape($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function reviewPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function reviewGet(string $field): string
{
    $value = $_GET[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function reviewRedirect(string $message): void
{
    $_SESSION['review_success'] = $message;

    header('Location: /admin/pages/reviews.php');

    exit;
}


function validReviewColor(string $color): bool
{
    return preg_match(
        '/^#[0-9a-fA-F]{6}$/D',
        $color
    ) === 1;
}


function reviewInitial(string $name): string
{
    return mb_strtoupper(
        mb_substr(trim($name), 0, 1)
    );
}


// ==========================================
// GET REVIEWS SECTION
// ==========================================

$section = $db->query(
    "SELECT *
     FROM reviews_section
     WHERE id = 1
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);


if (!$section) {

    http_response_code(500);

    exit('Reviews section was not found.');

}


// ==========================================
// SECTION FIELD CONFIGURATION
// ==========================================

$sectionFields = [

    'badge_text' => [
        'Badge Text',
        150
    ],

    'title' => [
        'Main Title',
        255
    ],

    'highlighted_title' => [
        'Highlighted Title',
        255
    ],

    'second_title' => [
        'Second Title',
        255
    ],

    'description' => [
        'Section Description',
        0
    ],

    'form_title' => [
        'Review Form Title',
        200
    ],

    'form_description' => [
        'Review Form Description',
        0
    ],

    'button_text' => [
        'Submit Button Text',
        100
    ],

    'success_message' => [
        'Success Message',
        500
    ]

];


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['review_success'])) {

    $success = $_SESSION['review_success'];

    unset($_SESSION['review_success']);

}


// ==========================================
// DEFAULT REVIEW FORM
// ==========================================

$reviewForm = [

    'id' => 0,

    'customer_name' => '',

    'city' => '',

    'avatar_image' => null,

    'avatar_color' => '#6841d9',

    'rating' => 5,

    'review_message' => '',

    'status' => 'pending',

    'display_order' => 0,

    'is_active' => 1

];


// ==========================================
// HANDLE POST REQUESTS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = reviewPost('action');

    if (!verifyCsrfToken(reviewPost('csrf_token'))) {

        $error = 'Invalid request. Please try again.';

    } else {

        $newImage = null;

        try {

            // ==================================
            // SAVE REVIEWS SECTION
            // ==================================

            if ($action === 'save_section') {

                $data = [];

                foreach (
                    $sectionFields as $field => $config
                ) {

                    $data[$field] = reviewPost($field);

                }

                $data['is_active'] =
                    isset($_POST['is_active']) ? 1 : 0;

                $section = array_merge(
                    $section,
                    $data
                );


                foreach (
                    $sectionFields as $field => $config
                ) {

                    $limit = $config[1];

                    if (
                        $limit > 0
                        && mb_strlen($data[$field]) > $limit
                    ) {

                        throw new RuntimeException(
                            $config[0]
                            . ' must not exceed '
                            . $limit
                            . ' characters.'
                        );

                    }

                    if (
                        $limit === 0
                        && strlen($data[$field]) > 65535
                    ) {

                        throw new RuntimeException(
                            $config[0] . ' is too long.'
                        );

                    }

                }


                if ($data['title'] === '') {

                    throw new RuntimeException(
                        'Main title is required.'
                    );

                }


                $statement = $db->prepare(
                    "UPDATE reviews_section
                     SET
                        badge_text = :badge_text,
                        title = :title,
                        highlighted_title = :highlighted_title,
                        second_title = :second_title,
                        description = :description,
                        form_title = :form_title,
                        form_description = :form_description,
                        button_text = :button_text,
                        success_message = :success_message,
                        is_active = :is_active
                     WHERE id = 1"
                );

                $statement->execute($data);

                reviewRedirect(
                    'Reviews section updated successfully.'
                );

            }


            // ==================================
            // ADD OR EDIT CUSTOMER REVIEW
            // ==================================

            elseif ($action === 'save_review') {

                $id = filter_var(
                    reviewPost('id'),
                    FILTER_VALIDATE_INT,
                    [
                        'options' => [
                            'min_range' => 0
                        ]
                    ]
                );

                if ($id === false) {

                    throw new RuntimeException(
                        'Invalid review ID.'
                    );

                }


                $existingImage = null;

                if ($id > 0) {

                    $statement = $db->prepare(
                        "SELECT *
                         FROM customer_reviews
                         WHERE id = :id
                         LIMIT 1"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    $existingReview =
                        $statement->fetch(PDO::FETCH_ASSOC);

                    if (!$existingReview) {

                        throw new RuntimeException(
                            'Customer review was not found.'
                        );

                    }

                    $existingImage =
                        $existingReview['avatar_image'];

                }


                $data = [

                    'customer_name' =>
                        reviewPost('customer_name'),

                    'city' =>
                        reviewPost('city'),

                    'avatar_color' =>
                        reviewPost('avatar_color'),

                    'rating' =>
                        reviewPost('rating'),

                    'review_message' =>
                        reviewPost('review_message'),

                    'status' =>
                        reviewPost('status'),

                    'display_order' =>
                        reviewPost('display_order'),

                    'is_active' =>
                        isset($_POST['is_active']) ? 1 : 0

                ];


                // PRESERVE FORM VALUES

                $reviewForm = array_merge(

                    $reviewForm,

                    $data,

                    [
                        'id' => $id,

                        'avatar_image' => $existingImage
                    ]

                );


                // VALIDATE CUSTOMER NAME

                if ($data['customer_name'] === '') {

                    throw new RuntimeException(
                        'Customer name is required.'
                    );

                }

                if (
                    mb_strlen($data['customer_name']) > 150
                ) {

                    throw new RuntimeException(
                        'Customer name is too long.'
                    );

                }


                // VALIDATE CITY

                if (mb_strlen($data['city']) > 150) {

                    throw new RuntimeException(
                        'City must not exceed 150 characters.'
                    );

                }


                // VALIDATE REVIEW MESSAGE

                if ($data['review_message'] === '') {

                    throw new RuntimeException(
                        'Review message is required.'
                    );

                }

                if (
                    strlen($data['review_message']) > 65535
                ) {

                    throw new RuntimeException(
                        'Review message is too long.'
                    );

                }


                // VALIDATE RATING

                $rating = filter_var(

                    $data['rating'],

                    FILTER_VALIDATE_INT,

                    [
                        'options' => [
                            'min_range' => 1,
                            'max_range' => 5
                        ]
                    ]

                );

                if ($rating === false) {

                    throw new RuntimeException(
                        'Rating must be between 1 and 5.'
                    );

                }

                $data['rating'] = $rating;


                // VALIDATE STATUS

                if (
                    !in_array(
                        $data['status'],
                        $allowedStatuses,
                        true
                    )
                ) {

                    throw new RuntimeException(
                        'Invalid review status.'
                    );

                }


                // VALIDATE AVATAR COLOR

                if (
                    !validReviewColor(
                        $data['avatar_color']
                    )
                ) {

                    throw new RuntimeException(
                        'Select a valid avatar color.'
                    );

                }


                // VALIDATE DISPLAY ORDER

                $displayOrder = filter_var(

                    $data['display_order'],

                    FILTER_VALIDATE_INT,

                    [
                        'options' => [
                            'min_range' => 0,
                            'max_range' => 2147483647
                        ]
                    ]

                );

                if ($displayOrder === false) {

                    throw new RuntimeException(
                        'Display order must be a positive number or zero.'
                    );

                }

                $data['display_order'] = $displayOrder;


                // UPLOAD CUSTOMER IMAGE

                $image = uploadSettingsImage(
                    'avatar_image',
                    $existingImage
                );

                if (
                    $image !== null
                    && $image !== $existingImage
                ) {

                    $newImage = $image;

                }


                // OPTIONAL IMAGE REMOVAL

                if (
                    isset($_POST['remove_avatar'])
                    && $newImage === null
                ) {

                    $image = null;

                }

                $data['avatar_image'] = $image;


                // ==================================
                // UPDATE EXISTING REVIEW
                // ==================================

                if ($id > 0) {

                    $data['id'] = $id;

                    $statement = $db->prepare(
                        "UPDATE customer_reviews
                         SET
                            customer_name = :customer_name,
                            city = :city,
                            avatar_image = :avatar_image,
                            avatar_color = :avatar_color,
                            rating = :rating,
                            review_message = :review_message,
                            status = :status,
                            display_order = :display_order,
                            is_active = :is_active
                         WHERE id = :id"
                    );

                    $statement->execute($data);

                    reviewRedirect(
                        'Customer review updated successfully.'
                    );

                }


                // ==================================
                // ADD NEW REVIEW
                // ==================================

                else {

                    $statement = $db->prepare(
                        "INSERT INTO customer_reviews (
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
                         VALUES (
                            :customer_name,
                            :city,
                            :avatar_image,
                            :avatar_color,
                            :rating,
                            :review_message,
                            :status,
                            :display_order,
                            :is_active
                         )"
                    );

                    $statement->execute($data);

                    reviewRedirect(
                        'Customer review added successfully.'
                    );

                }

            }


            // ==================================
            // APPROVE / REJECT / TOGGLE / DELETE
            // ==================================

            elseif (
                in_array(
                    $action,
                    [
                        'approve',
                        'reject',
                        'pending',
                        'toggle',
                        'delete'
                    ],
                    true
                )
            ) {

                $id = filter_var(

                    reviewPost('id'),

                    FILTER_VALIDATE_INT,

                    [
                        'options' => [
                            'min_range' => 1
                        ]
                    ]

                );

                if (!$id) {

                    throw new RuntimeException(
                        'Invalid review ID.'
                    );

                }


                $statement = $db->prepare(
                    "SELECT id
                     FROM customer_reviews
                     WHERE id = :id"
                );

                $statement->execute([
                    'id' => $id
                ]);

                if (!$statement->fetchColumn()) {

                    throw new RuntimeException(
                        'Review was not found.'
                    );

                }


                // DELETE REVIEW

                if ($action === 'delete') {

                    $statement = $db->prepare(
                        "DELETE FROM customer_reviews
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    reviewRedirect(
                        'Customer review deleted successfully.'
                    );

                }


                // ACTIVE / INACTIVE

                if ($action === 'toggle') {

                    $statement = $db->prepare(
                        "UPDATE customer_reviews
                         SET is_active =
                            CASE
                                WHEN is_active = 1 THEN 0
                                ELSE 1
                            END
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    reviewRedirect(
                        'Review visibility updated successfully.'
                    );

                }


                // APPROVAL STATUS

                $statusMap = [

                    'approve' => 'approved',

                    'reject' => 'rejected',

                    'pending' => 'pending'

                ];

                $status = $statusMap[$action];

                $statement = $db->prepare(
                    "UPDATE customer_reviews
                     SET status = :status
                     WHERE id = :id"
                );

                $statement->execute([

                    'status' => $status,

                    'id' => $id

                ]);

                reviewRedirect(
                    'Review status changed to '
                    . $status
                    . '.'
                );

            } else {

                throw new RuntimeException(
                    'Invalid action.'
                );

            }

        } catch (Throwable $exception) {

            // REMOVE NEW UPLOAD IF DATABASE SAVE FAILS

            if ($newImage !== null) {

                $path =
                    __DIR__
                    . '/../../uploads/settings/'
                    . basename($newImage);

                if (is_file($path)) {

                    unlink($path);

                }

            }

            error_log($exception->getMessage());

            $error =
                $exception instanceof RuntimeException
                && !($exception instanceof PDOException)

                ? $exception->getMessage()

                : 'Unable to save review settings.';

        }

    }

}


// ==========================================
// GET REVIEW FOR EDITING
// ==========================================

$editId = filter_var(

    reviewGet('edit'),

    FILTER_VALIDATE_INT,

    [
        'options' => [
            'min_range' => 1
        ]
    ]

);


if (
    $editId
    && $_SERVER['REQUEST_METHOD'] !== 'POST'
) {

    $statement = $db->prepare(
        "SELECT *
         FROM customer_reviews
         WHERE id = :id
         LIMIT 1"
    );

    $statement->execute([
        'id' => $editId
    ]);

    $existingReview =
        $statement->fetch(PDO::FETCH_ASSOC);

    if ($existingReview) {

        $reviewForm = $existingReview;

    } else {

        $error = 'Requested review was not found.';

    }

}


// ==========================================
// REVIEW STATISTICS
// ==========================================

$statistics = $db->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending_count,
        SUM(status = 'approved') AS approved_count,
        SUM(status = 'rejected') AS rejected_count,
        SUM(
            status = 'approved'
            AND is_active = 1
        ) AS published_count,
        AVG(
            CASE
                WHEN status = 'approved'
                AND is_active = 1
                THEN rating
                ELSE NULL
            END
        ) AS average_rating
     FROM customer_reviews"
)->fetch(PDO::FETCH_ASSOC);


// ==========================================
// SEARCH AND FILTER
// ==========================================

$search = mb_substr(
    reviewGet('search'),
    0,
    200
);

$statusFilter = reviewGet('status');

if (
    !in_array(
        $statusFilter,
        $allowedStatuses,
        true
    )
) {

    $statusFilter = '';

}

$where = [];

$params = [];


if ($search !== '') {

    $where[] = "(
        customer_name LIKE :search_name
        OR city LIKE :search_city
        OR review_message LIKE :search_message
    )";

    $searchValue = '%' . $search . '%';

    $params['search_name'] = $searchValue;

    $params['search_city'] = $searchValue;

    $params['search_message'] = $searchValue;

}


if ($statusFilter !== '') {

    $where[] = 'status = :filter_status';

    $params['filter_status'] = $statusFilter;

}


$whereSql = $where
    ? ' WHERE ' . implode(' AND ', $where)
    : '';


// ==========================================
// PAGINATION
// ==========================================

$perPage = 20;

$page = filter_var(

    reviewGet('page'),

    FILTER_VALIDATE_INT,

    [
        'options' => [
            'min_range' => 1
        ]
    ]

) ?: 1;


$countStatement = $db->prepare(
    "SELECT COUNT(*)
     FROM customer_reviews"
    . $whereSql
);

$countStatement->execute($params);

$totalFiltered = (int) $countStatement->fetchColumn();

$totalPages = max(
    1,
    (int) ceil($totalFiltered / $perPage)
);

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;


// ==========================================
// GET CUSTOMER REVIEWS
// ==========================================

$sql =
    "SELECT *
     FROM customer_reviews"
    . $whereSql
    . " ORDER BY display_order ASC, id DESC
        LIMIT :limit OFFSET :offset";

$statement = $db->prepare($sql);

foreach ($params as $key => $value) {

    $statement->bindValue(
        ':' . $key,
        $value,
        PDO::PARAM_STR
    );

}

$statement->bindValue(
    ':limit',
    $perPage,
    PDO::PARAM_INT
);

$statement->bindValue(
    ':offset',
    $offset,
    PDO::PARAM_INT
);

$statement->execute();

$reviews = $statement->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// ADMIN HEADER
// ==========================================

require __DIR__ . '/../includes/header.php';

?>


<!-- ==========================================
     PAGE HEADING
=========================================== -->

<div class="page-heading">

    <div>

        <h1>Customer Reviews Management</h1>

        <p>
            Manage review section content,
            customer feedback and review approvals.
        </p>

    </div>

    <a
        href="<?= reviewEscape($pageUrl) ?>#review-form"
        class="primary-button"
    >
        + Add Review
    </a>

</div>


<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= reviewEscape($success) ?>

    </div>

<?php endif; ?>


<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= reviewEscape($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     REVIEW STATISTICS
=========================================== -->

<div class="review-admin-stats">

    <?php

    $statCards = [

        [
            'Total Reviews',
            'total',
            '#68188b'
        ],

        [
            'Pending',
            'pending_count',
            '#df8437'
        ],

        [
            'Approved',
            'approved_count',
            '#218344'
        ],

        [
            'Rejected',
            'rejected_count',
            '#dc2626'
        ],

        [
            'Published',
            'published_count',
            '#2563eb'
        ]

    ];

    ?>

    <?php foreach ($statCards as $card): ?>

        <div
            class="review-stat-card"
            style="border-left-color: <?= reviewEscape($card[2]) ?>"
        >

            <span>
                <?= reviewEscape($card[0]) ?>
            </span>

            <strong>
                <?= (int) ($statistics[$card[1]] ?? 0) ?>
            </strong>

        </div>

    <?php endforeach; ?>


    <div class="review-stat-card">

        <span>Average Published Rating</span>

        <strong class="review-average-rating">

            <?= number_format(
                (float) ($statistics['average_rating'] ?? 0),
                1
            ) ?>

            <span>&#9733;</span>

        </strong>

    </div>

</div>


<!-- ==========================================
     REVIEWS SECTION SETTINGS
=========================================== -->

<section class="cms-card review-settings-card">

    <div class="review-section-heading">

        <div>

            <h2>Reviews Section Settings</h2>

            <p>
                Edit the website reviews section
                and review submission form text.
            </p>

        </div>

        <span class="navigation-status <?= (int) $section['is_active'] === 1
            ? 'active-status'
            : 'inactive-status' ?>">

            <?= (int) $section['is_active'] === 1
                ? 'Active'
                : 'Inactive' ?>

        </span>

    </div>


    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= reviewEscape(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save_section"
        >


        <div class="form-grid">

            <?php foreach (
                $sectionFields as $field => $config
            ): ?>

                <?php

                $isTextarea = in_array(
                    $field,
                    [
                        'description',
                        'form_description',
                        'success_message'
                    ],
                    true
                );

                ?>

                <div class="form-group <?= $isTextarea
                    ? 'full-width'
                    : '' ?>">

                    <label for="section_<?= reviewEscape($field) ?>">

                        <?= reviewEscape($config[0]) ?>

                    </label>


                    <?php if ($isTextarea): ?>

                        <textarea
                            id="section_<?= reviewEscape($field) ?>"
                            name="<?= reviewEscape($field) ?>"
                            rows="4"
                            <?= $config[1] > 0
                                ? 'maxlength="' . (int) $config[1] . '"'
                                : '' ?>
                        ><?= reviewEscape($section[$field]) ?></textarea>

                    <?php else: ?>

                        <input
                            type="text"
                            id="section_<?= reviewEscape($field) ?>"
                            name="<?= reviewEscape($field) ?>"
                            maxlength="<?= (int) $config[1] ?>"
                            value="<?= reviewEscape($section[$field]) ?>"
                            <?= $field === 'title'
                                ? 'required'
                                : '' ?>
                        >

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>


            <div class="form-group full-width">

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= (int) $section['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    Show Customer Reviews Section

                </label>

            </div>

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >
                Save Section Settings
            </button>

            <a
                href="<?= reviewEscape($pageUrl) ?>"
                class="secondary-button"
            >
                Cancel
            </a>

        </div>


        <p class="last-updated">

            Last updated:
            <?= reviewEscape($section['updated_at']) ?>

        </p>

    </form>

</section>


<!-- ==========================================
     ADD / EDIT CUSTOMER REVIEW
=========================================== -->

<section
    class="cms-card review-settings-card"
    id="review-form"
>

    <div class="review-section-heading">

        <div>

            <h2>

                <?= (int) $reviewForm['id'] > 0
                    ? 'Edit Customer Review'
                    : 'Add Customer Review' ?>

            </h2>

            <p>
                Manage genuine customer feedback,
                rating and profile information.
            </p>

        </div>

    </div>


    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= reviewEscape($pageUrl) ?>#review-form"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= reviewEscape(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save_review"
        >

        <input
            type="hidden"
            name="id"
            value="<?= (int) $reviewForm['id'] ?>"
        >


        <div class="form-grid">

            <!-- CUSTOMER NAME -->

            <div class="form-group">

                <label for="review_customer_name">
                    Customer Name *
                </label>

                <input
                    type="text"
                    id="review_customer_name"
                    name="customer_name"
                    maxlength="150"
                    value="<?= reviewEscape($reviewForm['customer_name']) ?>"
                    placeholder="Enter customer name"
                    required
                >

            </div>


            <!-- CITY -->

            <div class="form-group">

                <label for="review_city">
                    City
                </label>

                <input
                    type="text"
                    id="review_city"
                    name="city"
                    maxlength="150"
                    value="<?= reviewEscape($reviewForm['city']) ?>"
                    placeholder="Enter customer city"
                >

            </div>


            <!-- AVATAR IMAGE -->

            <div class="form-group">

                <label for="review_avatar_image">
                    Customer Profile Image
                </label>


                <div class="review-avatar-upload">

                    <img
                        id="reviewUploadPreview"
                        alt="Customer avatar"
                        <?php if (!empty($reviewForm['avatar_image'])): ?>
                            src="<?= reviewEscape($reviewForm['avatar_image']) ?>"
                        <?php else: ?>
                            hidden
                        <?php endif; ?>
                    >

                    <div
                        id="reviewUploadPlaceholder"
                        class="review-avatar-placeholder"
                        <?= !empty($reviewForm['avatar_image'])
                            ? 'hidden'
                            : '' ?>
                    >

                        &#128100;

                    </div>

                </div>


                <input
                    type="file"
                    id="review_avatar_image"
                    name="avatar_image"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small class="form-help">
                    JPG, PNG or WEBP. Maximum 2 MB.
                </small>


                <?php if (!empty($reviewForm['avatar_image'])): ?>

                    <label class="checkbox-label">

                        <input
                            type="checkbox"
                            name="remove_avatar"
                            id="review_remove_avatar"
                            value="1"
                        >

                        Remove existing profile image

                    </label>

                <?php endif; ?>

            </div>


            <!-- AVATAR COLOR -->

            <div class="form-group">

                <label for="review_avatar_color">
                    Avatar Background Color
                </label>

                <?php

                $avatarColor = validReviewColor(
                    (string) $reviewForm['avatar_color']
                )
                    ? $reviewForm['avatar_color']
                    : '#6841d9';

                ?>

                <div class="review-color-control">

                    <input
                        type="color"
                        id="review_avatar_color"
                        name="avatar_color"
                        value="<?= reviewEscape($avatarColor) ?>"
                    >

                    <span id="reviewColorValue">

                        <?= reviewEscape($avatarColor) ?>

                    </span>

                </div>

                <small class="form-help">
                    Used when no customer image is available.
                </small>

            </div>


            <!-- RATING -->

            <div class="form-group">

                <label for="review_rating">
                    Customer Rating *
                </label>

                <select
                    name="rating"
                    id="review_rating"
                    required
                >

                    <?php for ($rating = 5; $rating >= 1; $rating--): ?>

                        <option
                            value="<?= $rating ?>"
                            <?= (int) $reviewForm['rating'] === $rating
                                ? 'selected'
                                : '' ?>
                        >

                            <?= str_repeat('★', $rating) ?>
                            - <?= $rating ?> / 5

                        </option>

                    <?php endfor; ?>

                </select>

            </div>


            <!-- STATUS -->

            <div class="form-group">

                <label for="review_status">
                    Approval Status
                </label>

                <select
                    name="status"
                    id="review_status"
                    required
                >

                    <?php foreach ($allowedStatuses as $status): ?>

                        <option
                            value="<?= reviewEscape($status) ?>"
                            <?= $reviewForm['status'] === $status
                                ? 'selected'
                                : '' ?>
                        >

                            <?= reviewEscape(ucfirst($status)) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <!-- REVIEW MESSAGE -->

            <div class="form-group full-width">

                <label for="review_message">
                    Review Message *
                </label>

                <textarea
                    name="review_message"
                    id="review_message"
                    rows="5"
                    placeholder="Enter customer feedback..."
                    required
                ><?= reviewEscape($reviewForm['review_message']) ?></textarea>

            </div>


            <!-- DISPLAY ORDER -->

            <div class="form-group">

                <label for="review_display_order">
                    Display Order
                </label>

                <input
                    type="number"
                    id="review_display_order"
                    name="display_order"
                    min="0"
                    max="2147483647"
                    value="<?= reviewEscape($reviewForm['display_order']) ?>"
                    required
                >

                <small class="form-help">
                    Smaller numbers appear first.
                </small>

            </div>


            <!-- VISIBILITY -->

            <div class="form-group">

                <label>Visibility</label>

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= (int) $reviewForm['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    Active Review

                </label>

                <small class="form-help">
                    Only approved and active reviews
                    are eligible for public display.
                </small>

            </div>

        </div>


        <!-- ==================================
             LIVE REVIEW PREVIEW
        =================================== -->

        <h3 class="review-preview-heading">

            Live Review Preview

        </h3>


        <div class="review-live-card">

            <div class="review-live-header">

                <div
                    id="reviewLiveAvatar"
                    class="review-live-avatar"
                >

                    <img
                        id="reviewLiveImage"
                        alt="Customer profile"
                        hidden
                    >

                    <span id="reviewLiveInitial">C</span>

                </div>


                <div class="review-live-customer">

                    <strong id="reviewLiveName">

                        Customer Name

                    </strong>

                    <small id="reviewLiveCity">

                        Customer City

                    </small>

                </div>

                <span
                    id="reviewLiveStatus"
                    class="review-status review-status-pending"
                >

                    Pending

                </span>

            </div>


            <div
                class="review-stars"
                id="reviewLiveStars"
            >

                &#9733;&#9733;&#9733;&#9733;&#9733;

            </div>


            <p id="reviewLiveMessage">

                Customer review message will appear here.

            </p>

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= (int) $reviewForm['id'] > 0
                    ? 'Update Review'
                    : 'Add Customer Review' ?>

            </button>

            <a
                href="<?= reviewEscape($pageUrl) ?>"
                class="secondary-button"
            >
                Cancel
            </a>

        </div>

    </form>

</section>


<!-- ==========================================
     ALL CUSTOMER REVIEWS
=========================================== -->

<section class="cms-card">

    <div class="review-section-heading">

        <div>

            <h2>All Customer Reviews</h2>

            <p>
                <?= $totalFiltered ?> matching reviews
            </p>

        </div>

    </div>


    <!-- SEARCH AND FILTER -->

    <form
        method="GET"
        action="<?= reviewEscape($pageUrl) ?>"
        class="review-filter-form"
    >

        <div class="form-group">

            <label for="review_search">
                Search Reviews
            </label>

            <input
                type="search"
                name="search"
                id="review_search"
                maxlength="200"
                value="<?= reviewEscape($search) ?>"
                placeholder="Search customer, city or review..."
            >

        </div>


        <div class="form-group">

            <label for="review_filter_status">
                Filter by Status
            </label>

            <select
                name="status"
                id="review_filter_status"
            >

                <option value="">All Statuses</option>

                <?php foreach ($allowedStatuses as $status): ?>

                    <option
                        value="<?= reviewEscape($status) ?>"
                        <?= $statusFilter === $status
                            ? 'selected'
                            : '' ?>
                    >

                        <?= reviewEscape(ucfirst($status)) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="review-filter-actions">

            <button
                type="submit"
                class="primary-button"
            >
                Search
            </button>

            <a
                href="<?= reviewEscape($pageUrl) ?>"
                class="secondary-button"
            >
                Reset
            </a>

        </div>

    </form>


    <!-- REVIEWS TABLE -->

    <div class="table-wrapper">

        <table class="admin-table review-admin-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Customer</th>

                    <th>Rating</th>

                    <th>Review Message</th>

                    <th>Approval</th>

                    <th>Order</th>

                    <th>Visibility</th>

                    <th>Actions</th>

                </tr>

            </thead>


            <tbody>

                <?php if (empty($reviews)): ?>

                    <tr>

                        <td colspan="8">

                            <div class="review-empty-state">

                                <div>&#9734;</div>

                                <h3>No Customer Reviews Found</h3>

                                <p>
                                    Add a genuine customer review
                                    or wait for website submissions.
                                </p>

                            </div>

                        </td>

                    </tr>

                <?php else: ?>

                    <?php foreach ($reviews as $review): ?>

                        <?php

                        $status = in_array(
                            $review['status'],
                            $allowedStatuses,
                            true
                        )
                            ? $review['status']
                            : 'unknown';

                        $color = validReviewColor(
                            (string) $review['avatar_color']
                        )
                            ? $review['avatar_color']
                            : '#6841d9';

                        $rating = max(
                            0,
                            min(5, (int) $review['rating'])
                        );

                        ?>


                        <tr>

                            <td>
                                #<?= (int) $review['id'] ?>
                            </td>


                            <!-- CUSTOMER -->

                            <td>

                                <div class="review-table-customer">

                                    <div
                                        class="review-table-avatar"
                                        style="background-color: <?= reviewEscape($color) ?>"
                                    >

                                        <?php if (!empty($review['avatar_image'])): ?>

                                            <img
                                                src="<?= reviewEscape($review['avatar_image']) ?>"
                                                alt="Customer profile"
                                            >

                                        <?php else: ?>

                                            <?= reviewEscape(
                                                reviewInitial(
                                                    $review['customer_name']
                                                )
                                            ) ?>

                                        <?php endif; ?>

                                    </div>


                                    <div>

                                        <strong>

                                            <?= reviewEscape($review['customer_name']) ?>

                                        </strong>

                                        <small>

                                            <?= reviewEscape($review['city'] ?: '-') ?>

                                        </small>

                                    </div>

                                </div>

                            </td>


                            <!-- RATING -->

                            <td>

                                <div class="review-stars">

                                    <?= str_repeat('★', $rating) ?>

                                    <span class="review-empty-stars">

                                        <?= str_repeat('☆', 5 - $rating) ?>

                                    </span>

                                </div>

                                <small class="review-rating-number">

                                    <?= $rating ?> / 5

                                </small>

                            </td>


                            <!-- MESSAGE -->

                            <td>

                                <div class="review-table-message">

                                    <?= reviewEscape(
                                        mb_strimwidth(
                                            $review['review_message'],
                                            0,
                                            120,
                                            '...'
                                        )
                                    ) ?>

                                </div>

                            </td>


                            <!-- APPROVAL STATUS -->

                            <td>

                                <span class="review-status review-status-<?= reviewEscape($status) ?>">

                                    <?= reviewEscape(ucfirst($status)) ?>

                                </span>

                            </td>


                            <!-- DISPLAY ORDER -->

                            <td>

                                <?= (int) $review['display_order'] ?>

                            </td>


                            <!-- VISIBILITY -->

                            <td>

                                <span class="navigation-status <?= (int) $review['is_active'] === 1
                                    ? 'active-status'
                                    : 'inactive-status' ?>">

                                    <?= (int) $review['is_active'] === 1
                                        ? 'Active'
                                        : 'Inactive' ?>

                                </span>

                            </td>


                            <!-- ACTIONS -->

                            <td>

                                <div class="review-table-actions">

                                    <a
                                        href="<?= reviewEscape($pageUrl) ?>?edit=<?= (int) $review['id'] ?>#review-form"
                                        class="review-edit-button"
                                    >
                                        Edit
                                    </a>


                                    <?php

                                    $actions = [];

                                    if ($status !== 'approved') {

                                        $actions['approve'] = [
                                            'Approve',
                                            'review-approve-button'
                                        ];

                                    }

                                    if ($status !== 'rejected') {

                                        $actions['reject'] = [
                                            'Reject',
                                            'review-reject-button'
                                        ];

                                    }

                                    if ($status !== 'pending') {

                                        $actions['pending'] = [
                                            'Pending',
                                            'secondary-button'
                                        ];

                                    }

                                    $actions['toggle'] = [

                                        (int) $review['is_active'] === 1
                                            ? 'Deactivate'
                                            : 'Activate',

                                        'secondary-button'

                                    ];

                                    $actions['delete'] = [

                                        'Delete',

                                        'danger-button'

                                    ];

                                    ?>


                                    <?php foreach ($actions as $action => $config): ?>

                                        <form
                                            method="POST"
                                            action="<?= reviewEscape($pageUrl) ?>"
                                            <?= $action === 'delete'
                                                ? 'onsubmit="return confirm(\'Permanently delete this review?\');"'
                                                : '' ?>
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= reviewEscape(csrfToken()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $review['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="<?= reviewEscape($action) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="<?= reviewEscape($config[1]) ?>"
                                            >

                                                <?= reviewEscape($config[0]) ?>

                                            </button>

                                        </form>

                                    <?php endforeach; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>


    <!-- PAGINATION -->

    <?php if ($totalPages > 1): ?>

        <div class="review-pagination">

            <span>
                Page <?= $page ?> of <?= $totalPages ?>
            </span>

            <div class="review-filter-actions">

                <?php if ($page > 1): ?>

                    <a
                        class="secondary-button"
                        href="<?= reviewEscape(
                            $pageUrl . '?' . http_build_query([
                                'page' => $page - 1,
                                'search' => $search,
                                'status' => $statusFilter
                            ])
                        ) ?>"
                    >
                        Previous
                    </a>

                <?php endif; ?>


                <?php if ($page < $totalPages): ?>

                    <a
                        class="secondary-button"
                        href="<?= reviewEscape(
                            $pageUrl . '?' . http_build_query([
                                'page' => $page + 1,
                                'search' => $search,
                                'status' => $statusFilter
                            ])
                        ) ?>"
                    >
                        Next
                    </a>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>

</section>


<!-- ==========================================
     JAVASCRIPT LIVE PREVIEW
=========================================== -->

<script>

    const reviewName =
        document.getElementById('review_customer_name');

    const reviewCity =
        document.getElementById('review_city');

    const reviewColor =
        document.getElementById('review_avatar_color');

    const reviewRating =
        document.getElementById('review_rating');

    const reviewMessage =
        document.getElementById('review_message');

    const reviewStatus =
        document.getElementById('review_status');

    const reviewImageInput =
        document.getElementById('review_avatar_image');

    const removeAvatar =
        document.getElementById('review_remove_avatar');

    const uploadPreview =
        document.getElementById('reviewUploadPreview');

    const uploadPlaceholder =
        document.getElementById('reviewUploadPlaceholder');

    const liveImage =
        document.getElementById('reviewLiveImage');

    const liveInitial =
        document.getElementById('reviewLiveInitial');

    const originalReviewImage =
        uploadPreview.getAttribute('src');

    let reviewObjectUrl = null;


    // ======================================
    // UPDATE IMAGE PREVIEW
    // ======================================

    function showReviewImage(url) {

        if (url) {

            uploadPreview.src = url;

            uploadPreview.hidden = false;

            uploadPlaceholder.hidden = true;

            liveImage.src = url;

            liveImage.hidden = false;

            liveInitial.hidden = true;

        } else {

            uploadPreview.removeAttribute('src');

            uploadPreview.hidden = true;

            uploadPlaceholder.hidden = false;

            liveImage.removeAttribute('src');

            liveImage.hidden = true;

            liveInitial.hidden = false;

        }

    }


    // ======================================
    // IMAGE FILE SELECTION
    // ======================================

    reviewImageInput.addEventListener(
        'change',
        function () {

            if (reviewObjectUrl) {

                URL.revokeObjectURL(reviewObjectUrl);

                reviewObjectUrl = null;

            }

            const file = this.files[0];

            if (!file) {

                showReviewImage(
                    removeAvatar && removeAvatar.checked
                        ? null
                        : originalReviewImage
                );

                return;

            }

            const allowedTypes = [

                'image/jpeg',

                'image/png',

                'image/webp'

            ];

            if (
                !allowedTypes.includes(file.type)
                || file.size > 2 * 1024 * 1024
            ) {

                alert(
                    'Select a JPG, PNG or WEBP image up to 2 MB.'
                );

                this.value = '';

                showReviewImage(
                    removeAvatar && removeAvatar.checked
                        ? null
                        : originalReviewImage
                );

                return;

            }

            if (removeAvatar) {

                removeAvatar.checked = false;

            }

            reviewObjectUrl =
                URL.createObjectURL(file);

            showReviewImage(reviewObjectUrl);

        }
    );


    if (removeAvatar) {

        removeAvatar.addEventListener(
            'change',
            function () {

                if (this.checked) {

                    reviewImageInput.value = '';

                    if (reviewObjectUrl) {

                        URL.revokeObjectURL(reviewObjectUrl);

                        reviewObjectUrl = null;

                    }

                    showReviewImage(null);

                } else {

                    showReviewImage(originalReviewImage);

                }

            }
        );

    }


    // ======================================
    // UPDATE LIVE REVIEW CARD
    // ======================================

    function updateReviewPreview() {

        const name =
            reviewName.value.trim() || 'Customer Name';

        const city =
            reviewCity.value.trim() || 'Customer City';

        const color =
            reviewColor.value;

        const rating =
            Math.max(
                1,
                Math.min(
                    5,
                    Number(reviewRating.value) || 5
                )
            );

        const message =
            reviewMessage.value.trim()
            || 'Customer review message will appear here.';

        const status =
            reviewStatus.value;


        document.getElementById(
            'reviewLiveName'
        ).textContent = name;


        document.getElementById(
            'reviewLiveCity'
        ).textContent = city;


        document.getElementById(
            'reviewLiveAvatar'
        ).style.backgroundColor = color;


        liveInitial.textContent =
            Array.from(name)[0].toUpperCase();


        document.getElementById(
            'reviewColorValue'
        ).textContent = color;


        document.getElementById(
            'reviewLiveStars'
        ).textContent =
            '★'.repeat(rating)
            + '☆'.repeat(5 - rating);


        document.getElementById(
            'reviewLiveMessage'
        ).textContent = message;


        const statusElement =
            document.getElementById('reviewLiveStatus');

        statusElement.textContent =
            status.charAt(0).toUpperCase()
            + status.slice(1);

        statusElement.className =
            'review-status review-status-' + status;

    }


    [

        reviewName,

        reviewCity,

        reviewColor,

        reviewRating,

        reviewMessage,

        reviewStatus

    ].forEach(function (element) {

        element.addEventListener(
            'input',
            updateReviewPreview
        );

        element.addEventListener(
            'change',
            updateReviewPreview
        );

    });


    showReviewImage(originalReviewImage);

    updateReviewPreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
