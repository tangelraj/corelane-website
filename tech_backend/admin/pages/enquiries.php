
<?php

require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Customer Enquiries';
$pageUrl = '/admin/pages/enquiries.php';

$error = '';
$success = '';

$allowedStatuses = [
    'new',
    'read',
    'replied',
    'closed'
];


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function enquiryEscape($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function enquiryPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function enquiryGet(string $field): string
{
    $value = $_GET[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function enquiryDate($value): string
{
    if (empty($value)) {
        return '-';
    }

    $timestamp = strtotime($value);

    return $timestamp
        ? date('d M Y, h:i A', $timestamp)
        : '-';
}


function enquiryRedirect(
    string $message,
    string $url
): void
{
    $_SESSION['enquiry_success'] = $message;

    header('Location: ' . $url);

    exit;
}


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['enquiry_success'])) {

    $success = $_SESSION['enquiry_success'];

    unset($_SESSION['enquiry_success']);

}


// ==========================================
// HANDLE POST REQUESTS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken(enquiryPost('csrf_token'))) {

        $error = 'Invalid request. Please try again.';

    } else {

        $action = enquiryPost('action');

        $id = filter_var(
            enquiryPost('id'),
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1
                ]
            ]
        );


        if (!$id) {

            $error = 'Invalid enquiry ID.';

        } else {

            try {

                // CHECK EXISTING ENQUIRY

                $statement = $db->prepare(
                    "SELECT id
                     FROM contact_enquiries
                     WHERE id = :id
                     LIMIT 1"
                );

                $statement->execute([
                    'id' => $id
                ]);


                if (!$statement->fetch(PDO::FETCH_ASSOC)) {

                    throw new RuntimeException(
                        'Enquiry was not found.'
                    );

                }


                // ==================================
                // UPDATE STATUS AND NOTES
                // ==================================

                if ($action === 'update') {

                    $status = enquiryPost('status');

                    $adminNotes =
                        enquiryPost('admin_notes');


                    if (
                        !in_array(
                            $status,
                            $allowedStatuses,
                            true
                        )
                    ) {

                        throw new RuntimeException(
                            'Invalid enquiry status.'
                        );

                    }


                    if (strlen($adminNotes) > 65535) {

                        throw new RuntimeException(
                            'Admin notes are too long.'
                        );

                    }


                    $statement = $db->prepare(
                        "UPDATE contact_enquiries
                         SET
                            status = :status,
                            admin_notes = :admin_notes
                         WHERE id = :id"
                    );


                    $statement->execute([

                        'status' => $status,

                        'admin_notes' => $adminNotes,

                        'id' => $id

                    ]);


                    enquiryRedirect(

                        'Enquiry updated successfully.',

                        $pageUrl . '?view=' . $id

                    );

                }


                // ==================================
                // MARK AS READ
                // ==================================

                elseif ($action === 'mark_read') {

                    $statement = $db->prepare(
                        "UPDATE contact_enquiries
                         SET status = 'read'
                         WHERE id = :id
                         AND status = 'new'"
                    );


                    $statement->execute([
                        'id' => $id
                    ]);


                    enquiryRedirect(

                        'Enquiry marked as read.',

                        $pageUrl . '?view=' . $id

                    );

                }


                // ==================================
                // DELETE ENQUIRY
                // ==================================

                elseif ($action === 'delete') {

                    $statement = $db->prepare(
                        "DELETE FROM contact_enquiries
                         WHERE id = :id"
                    );


                    $statement->execute([
                        'id' => $id
                    ]);


                    enquiryRedirect(

                        'Enquiry deleted successfully.',

                        $pageUrl

                    );

                } else {

                    $error = 'Invalid action.';

                }


            } catch (Throwable $exception) {

                error_log(
                    $exception->getMessage()
                );


                $error =
                    $exception instanceof RuntimeException
                    && !($exception instanceof PDOException)

                    ? $exception->getMessage()

                    : 'Unable to process the enquiry.';

            }

        }

    }

}


// ==========================================
// ENQUIRY STATISTICS
// ==========================================

$statistics = $db->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'new') AS new_count,
        SUM(status = 'read') AS read_count,
        SUM(status = 'replied') AS replied_count,
        SUM(status = 'closed') AS closed_count
     FROM contact_enquiries"
)->fetch(PDO::FETCH_ASSOC);


// ==========================================
// SEARCH AND FILTER
// ==========================================

$search = mb_substr(
    enquiryGet('search'),
    0,
    200
);

$statusFilter = enquiryGet('status');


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

    $searchValue = '%' . $search . '%';

    $where[] = "(
        name LIKE :search_name
        OR email LIKE :search_email
        OR phone LIKE :search_phone
        OR company LIKE :search_company
        OR subject LIKE :search_subject
        OR enquiry_type LIKE :search_type
        OR message LIKE :search_message
    )";


    $params['search_name'] = $searchValue;

    $params['search_email'] = $searchValue;

    $params['search_phone'] = $searchValue;

    $params['search_company'] = $searchValue;

    $params['search_subject'] = $searchValue;

    $params['search_type'] = $searchValue;

    $params['search_message'] = $searchValue;

}


if ($statusFilter !== '') {

    $where[] = 'status = :filter_status';

    $params['filter_status'] = $statusFilter;

}


$whereSql = '';

if (!empty($where)) {

    $whereSql =
        ' WHERE ' . implode(' AND ', $where);

}


// ==========================================
// PAGINATION
// ==========================================

$perPage = 20;

$page = filter_var(
    enquiryGet('page'),
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1
        ]
    ]
) ?: 1;


$countStatement = $db->prepare(
    "SELECT COUNT(*)
     FROM contact_enquiries"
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
// GET ALL ENQUIRIES
// ==========================================

$sql =
    "SELECT *
     FROM contact_enquiries"
    . $whereSql
    . " ORDER BY created_at DESC, id DESC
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

$enquiries = $statement->fetchAll(
    PDO::FETCH_ASSOC
);


// ==========================================
// VIEW SINGLE ENQUIRY
// ==========================================

$selectedEnquiry = null;

$viewId = filter_var(
    enquiryGet('view'),
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1
        ]
    ]
);


if ($viewId) {

    $statement = $db->prepare(
        "SELECT *
         FROM contact_enquiries
         WHERE id = :id
         LIMIT 1"
    );


    $statement->execute([
        'id' => $viewId
    ]);


    $selectedEnquiry =
        $statement->fetch(PDO::FETCH_ASSOC);


    if (!$selectedEnquiry) {

        $error = 'Requested enquiry was not found.';

    }

}


// ==========================================
// PREPARE REPLY LINKS
// ==========================================

$emailLink = '';

$whatsappLink = '';


if ($selectedEnquiry) {

    $customerName =
        $selectedEnquiry['name'];

    $customerEmail =
        $selectedEnquiry['email'] ?? '';

    $customerPhone =
        $selectedEnquiry['phone'] ?? '';


    $replySubject =
        'Re: '
        . (
            $selectedEnquiry['subject']
            ?: 'Your Corelane enquiry'
        );


    $replyMessage =
        "Hello " . $customerName . ",\n\n"
        . "Thank you for contacting Corelane. "
        . "We received your enquiry.\n\n"
        . "Regards,\n"
        . "Corelane Team";


    // EMAIL LINK

    if (
        filter_var(
            $customerEmail,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $emailLink =
            'mailto:'
            . rawurlencode($customerEmail)
            . '?subject='
            . rawurlencode($replySubject)
            . '&body='
            . rawurlencode($replyMessage);

    }


    // WHATSAPP LINK
    // Require international phone format.

    $phoneDigits = preg_replace(
        '/\D/',
        '',
        $customerPhone
    );


    if (
        str_starts_with(
            trim($customerPhone),
            '+'
        )
        && preg_match(
            '/^[1-9][0-9]{6,14}$/D',
            $phoneDigits
        )
    ) {

        $whatsappLink =
            'https://wa.me/'
            . $phoneDigits
            . '?text='
            . rawurlencode($replyMessage);

    }

}


// ==========================================
// PAGINATION URL
// ==========================================

function enquiryPageUrl(
    int $page,
    string $search,
    string $status
): string
{
    return '/admin/pages/enquiries.php?'
        . http_build_query([

            'page' => $page,

            'search' => $search,

            'status' => $status

        ]);
}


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

        <h1>Customer Enquiries</h1>

        <p>
            View, manage and respond to
            customer enquiries received
            through your website.
        </p>

    </div>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= enquiryEscape($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= enquiryEscape($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     ENQUIRY STATISTICS
=========================================== -->

<div class="enquiry-stats">

    <?php

    $statCards = [

        [
            'Total Enquiries',
            'total',
            'enquiry-stat-total'
        ],

        [
            'New Enquiries',
            'new_count',
            'enquiry-stat-new'
        ],

        [
            'Read',
            'read_count',
            'enquiry-stat-read'
        ],

        [
            'Replied',
            'replied_count',
            'enquiry-stat-replied'
        ],

        [
            'Closed',
            'closed_count',
            'enquiry-stat-closed'
        ]

    ];

    ?>


    <?php foreach ($statCards as $card): ?>

        <div
            class="enquiry-stat-card
            <?= enquiryEscape($card[2]) ?>"
        >

            <span>

                <?= enquiryEscape($card[0]) ?>

            </span>

            <strong>

                <?= (int) (
                    $statistics[$card[1]] ?? 0
                ) ?>

            </strong>

        </div>

    <?php endforeach; ?>

</div>


<!-- ==========================================
     SINGLE ENQUIRY DETAILS
=========================================== -->

<?php if ($selectedEnquiry): ?>

    <section
        class="cms-card enquiry-details-card"
        id="enquiry-details"
    >

        <div class="enquiry-section-heading">

            <div>

                <h2>

                    Enquiry
                    #<?= (int) $selectedEnquiry['id'] ?>

                </h2>

                <p>

                    Received:
                    <?= enquiryEscape(
                        enquiryDate(
                            $selectedEnquiry['created_at']
                        )
                    ) ?>

                </p>

            </div>


            <a
                href="<?= enquiryEscape($pageUrl) ?>"
                class="secondary-button"
            >

                Back to Enquiries

            </a>

        </div>


        <!-- CUSTOMER DETAILS -->

        <h3 class="enquiry-form-heading">

            Customer Information

        </h3>


        <div class="enquiry-information-grid">

            <?php

            $customerFields = [

                'name' => 'Customer Name',

                'email' => 'Email Address',

                'phone' => 'Phone Number',

                'company' => 'Company',

                'subject' => 'Subject',

                'enquiry_type' => 'Enquiry Type'

            ];

            ?>


            <?php foreach (
                $customerFields as $field => $label
            ): ?>

                <div class="enquiry-information-item">

                    <span>

                        <?= enquiryEscape($label) ?>

                    </span>

                    <strong>

                        <?= enquiryEscape(
                            $selectedEnquiry[$field]
                            ?: 'Not provided'
                        ) ?>

                    </strong>

                </div>

            <?php endforeach; ?>

        </div>


        <!-- CUSTOMER MESSAGE -->

        <h3 class="enquiry-form-heading">

            Customer Message

        </h3>


        <div class="enquiry-message-box"><?= enquiryEscape(
            $selectedEnquiry['message']
        ) ?></div>


        <!-- REPLY OPTIONS -->

        <h3 class="enquiry-form-heading">

            Reply to Customer

        </h3>


        <div class="enquiry-reply-actions">

            <?php if ($emailLink !== ''): ?>

                <a
                    href="<?= enquiryEscape($emailLink) ?>"
                    class="enquiry-email-button"
                >

                    Reply via Email

                </a>

            <?php endif; ?>


            <?php if ($whatsappLink !== ''): ?>

                <a
                    href="<?= enquiryEscape($whatsappLink) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="enquiry-whatsapp-button"
                >

                    Reply via WhatsApp

                </a>

            <?php endif; ?>


            <?php if (
                $selectedEnquiry['status'] === 'new'
            ): ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= enquiryEscape(csrfToken()) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="mark_read"
                    >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $selectedEnquiry['id'] ?>"
                    >

                    <button
                        type="submit"
                        class="secondary-button"
                    >

                        Mark as Read

                    </button>

                </form>

            <?php endif; ?>

        </div>


        <?php if ($emailLink === ''): ?>

            <p class="form-help">

                No valid customer email is available.

            </p>

        <?php endif; ?>


        <?php if ($whatsappLink === ''): ?>

            <p class="form-help">

                WhatsApp requires a phone number
                with international country code,
                for example +91 followed by the
                customer's mobile number.

            </p>

        <?php endif; ?>


        <p class="form-help">

            After sending your reply, manually
            change the enquiry status to Replied.

        </p>


        <!-- ==================================
             UPDATE STATUS AND ADMIN NOTES
        =================================== -->

        <h3 class="enquiry-form-heading">

            Enquiry Management

        </h3>


        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= enquiryEscape(csrfToken()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="update"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int) $selectedEnquiry['id'] ?>"
            >


            <div class="form-grid">

                <div class="form-group">

                    <label for="enquiry_status">

                        Enquiry Status

                    </label>


                    <select
                        name="status"
                        id="enquiry_status"
                        required
                    >

                        <?php foreach (
                            $allowedStatuses as $status
                        ): ?>

                            <option
                                value="<?= enquiryEscape($status) ?>"
                                <?= (
                                    $selectedEnquiry['status']
                                    ?: 'new'
                                ) === $status
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= enquiryEscape(
                                    ucfirst($status)
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group full-width">

                    <label for="enquiry_admin_notes">

                        Admin Notes

                    </label>


                    <textarea
                        name="admin_notes"
                        id="enquiry_admin_notes"
                        rows="6"
                        placeholder="Enter follow-up details, customer requirements or internal notes..."
                    ><?= enquiryEscape(
                        $selectedEnquiry['admin_notes']
                    ) ?></textarea>


                    <small class="form-help">

                        These notes are private
                        and visible only in the
                        admin panel.

                    </small>

                </div>

            </div>


            <div class="form-actions">

                <button
                    type="submit"
                    class="primary-button"
                >

                    Save Enquiry

                </button>


                <a
                    href="<?= enquiryEscape($pageUrl) ?>"
                    class="secondary-button"
                >

                    Cancel

                </a>

            </div>

        </form>


        <p class="last-updated">

            Last updated:

            <?= enquiryEscape(
                enquiryDate(
                    $selectedEnquiry['updated_at']
                )
            ) ?>

        </p>

    </section>

<?php endif; ?>


<!-- ==========================================
     ALL CUSTOMER ENQUIRIES
=========================================== -->

<section class="cms-card">

    <div class="enquiry-section-heading">

        <div>

            <h2>All Customer Enquiries</h2>

            <p>

                <?= $totalFiltered ?>
                matching enquiries

            </p>

        </div>

    </div>


    <!-- SEARCH AND FILTER -->

    <form
        method="GET"
        action="<?= enquiryEscape($pageUrl) ?>"
        class="enquiry-filter-form"
    >

        <div class="form-group enquiry-search-group">

            <label for="enquiry_search">

                Search Enquiries

            </label>


            <input
                type="search"
                id="enquiry_search"
                name="search"
                maxlength="200"
                value="<?= enquiryEscape($search) ?>"
                placeholder="Search name, email, phone, subject..."
            >

        </div>


        <div class="form-group">

            <label for="enquiry_filter_status">

                Filter by Status

            </label>


            <select
                name="status"
                id="enquiry_filter_status"
            >

                <option value="">

                    All Statuses

                </option>


                <?php foreach (
                    $allowedStatuses as $status
                ): ?>

                    <option
                        value="<?= enquiryEscape($status) ?>"
                        <?= $statusFilter === $status
                            ? 'selected'
                            : '' ?>
                    >

                        <?= enquiryEscape(
                            ucfirst($status)
                        ) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="enquiry-filter-actions">

            <button
                type="submit"
                class="primary-button"
            >

                Search

            </button>


            <a
                href="<?= enquiryEscape($pageUrl) ?>"
                class="secondary-button"
            >

                Reset

            </a>

        </div>

    </form>


    <!-- ======================================
         ENQUIRIES TABLE
    ======================================= -->

    <div class="table-wrapper">

        <table class="admin-table enquiry-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Customer</th>

                    <th>Contact</th>

                    <th>Enquiry</th>

                    <th>Status</th>

                    <th>Received Date</th>

                    <th>Actions</th>

                </tr>

            </thead>


            <tbody>

                <?php if (empty($enquiries)): ?>

                    <tr>

                        <td colspan="7">

                            <div class="enquiry-empty-state">

                                <svg
                                    width="55"
                                    height="55"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                >

                                    <rect
                                        x="3"
                                        y="5"
                                        width="18"
                                        height="14"
                                        rx="2"
                                    />

                                    <path d="m3 7 9 6 9-6"/>

                                </svg>


                                <h3>

                                    No Enquiries Found

                                </h3>


                                <p>

                                    <?php if (
                                        $search !== ''
                                        || $statusFilter !== ''
                                    ): ?>

                                        No enquiries match
                                        your search filters.

                                    <?php else: ?>

                                        Customer enquiries
                                        will appear here
                                        after submission
                                        through your website.

                                    <?php endif; ?>

                                </p>

                            </div>

                        </td>

                    </tr>

                <?php else: ?>


                    <?php foreach (
                        $enquiries as $enquiry
                    ): ?>

                        <?php

                        $status =
                            $enquiry['status'] ?? '';

                        if (
                            !in_array(
                                $status,
                                $allowedStatuses,
                                true
                            )
                        ) {

                            $status = 'unknown';

                        }

                        ?>


                        <tr class="<?= $status === 'new'
                            ? 'enquiry-unread-row'
                            : '' ?>">

                            <td>

                                #<?= (int) $enquiry['id'] ?>

                            </td>


                            <!-- CUSTOMER -->

                            <td>

                                <strong class="enquiry-customer-name">

                                    <?= enquiryEscape(
                                        $enquiry['name']
                                    ) ?>

                                </strong>


                                <?php if (
                                    !empty($enquiry['company'])
                                ): ?>

                                    <small class="enquiry-company">

                                        <?= enquiryEscape(
                                            $enquiry['company']
                                        ) ?>

                                    </small>

                                <?php endif; ?>

                            </td>


                            <!-- CONTACT -->

                            <td>

                                <div class="enquiry-contact-cell">

                                    <span>

                                        <?= enquiryEscape(
                                            $enquiry['email']
                                            ?: '-'
                                        ) ?>

                                    </span>

                                    <small>

                                        <?= enquiryEscape(
                                            $enquiry['phone']
                                            ?: '-'
                                        ) ?>

                                    </small>

                                </div>

                            </td>


                            <!-- ENQUIRY SUBJECT -->

                            <td>

                                <strong>

                                    <?= enquiryEscape(
                                        $enquiry['subject']
                                        ?: 'General Enquiry'
                                    ) ?>

                                </strong>


                                <?php if (
                                    !empty(
                                        $enquiry['enquiry_type']
                                    )
                                ): ?>

                                    <small class="enquiry-type">

                                        <?= enquiryEscape(
                                            $enquiry['enquiry_type']
                                        ) ?>

                                    </small>

                                <?php endif; ?>


                                <small class="enquiry-message-summary">

                                    <?= enquiryEscape(
                                        mb_strimwidth(
                                            $enquiry['message'],
                                            0,
                                            75,
                                            '...'
                                        )
                                    ) ?>

                                </small>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <span
                                    class="enquiry-status
                                    enquiry-status-<?= enquiryEscape($status) ?>"
                                >

                                    <?= enquiryEscape(
                                        ucfirst($status)
                                    ) ?>

                                </span>

                            </td>


                            <!-- DATE -->

                            <td class="enquiry-date">

                                <?= enquiryEscape(
                                    enquiryDate(
                                        $enquiry['created_at']
                                    )
                                ) ?>

                            </td>


                            <!-- ACTIONS -->

                            <td>

                                <div class="table-actions">

                                    <a
                                        href="<?= enquiryEscape($pageUrl) ?>?view=<?= (int) $enquiry['id'] ?>#enquiry-details"
                                        class="enquiry-view-button"
                                    >

                                        View

                                    </a>


                                    <form
                                        method="POST"
                                        action="<?= enquiryEscape($pageUrl) ?>"
                                        onsubmit="return confirm('Permanently delete this enquiry?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= enquiryEscape(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $enquiry['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="danger-button"
                                        >

                                            Delete

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>


    <!-- ======================================
         PAGINATION
    ======================================= -->

    <?php if ($totalPages > 1): ?>

        <div class="enquiry-pagination">

            <span>

                Page <?= $page ?>
                of <?= $totalPages ?>

            </span>


            <div class="enquiry-pagination-buttons">

                <?php if ($page > 1): ?>

                    <a
                        class="secondary-button"
                        href="<?= enquiryEscape(
                            enquiryPageUrl(
                                $page - 1,
                                $search,
                                $statusFilter
                            )
                        ) ?>"
                    >

                        Previous

                    </a>

                <?php endif; ?>


                <?php if ($page < $totalPages): ?>

                    <a
                        class="secondary-button"
                        href="<?= enquiryEscape(
                            enquiryPageUrl(
                                $page + 1,
                                $search,
                                $statusFilter
                            )
                        ) ?>"
                    >

                        Next

                    </a>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>

</section>


<?php

require __DIR__ . '/../includes/footer.php';

?>
