
<?php

require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Footer Links Management';
$pageUrl = '/admin/pages/footer-links.php';

$error = '';
$success = $_SESSION['footer_links_success'] ?? '';

unset($_SESSION['footer_links_success']);


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function footerLinkEscape($value): string
{
    return escapeHtml((string) ($value ?? ''));
}

function footerLinkPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}

function footerLinkRedirect(string $message): void
{
    $_SESSION['footer_links_success'] = $message;

    header('Location: /admin/pages/footer-links.php');

    exit;
}

function validFooterLink(string $link): bool
{
    if (
        $link === ''
        || preg_match('/[\x00-\x20\x7f]/', $link)
        || str_contains($link, '\\')
    ) {

        return false;

    }

    // INTERNAL SECTION LINKS

    if (str_starts_with($link, '#')) {

        return preg_match(
            '/^#[a-zA-Z0-9_-]+$/D',
            $link
        ) === 1;

    }

    // INTERNAL PAGE LINKS

    if (
        str_starts_with($link, '/')
        && !str_starts_with($link, '//')
    ) {

        return true;

    }

    // EXTERNAL WEBSITE LINKS

    if (
        filter_var($link, FILTER_VALIDATE_URL)
        && in_array(
            strtolower(
                (string) parse_url(
                    $link,
                    PHP_URL_SCHEME
                )
            ),
            ['http', 'https'],
            true
        )
    ) {

        return true;

    }

    // PHONE LINKS

    if (preg_match(
        '/^tel:\+?[0-9][0-9().-]*$/D',
        $link
    )) {

        return true;

    }

    // EMAIL LINKS

    if (str_starts_with($link, 'mailto:')) {

        return filter_var(
            substr($link, 7),
            FILTER_VALIDATE_EMAIL
        ) !== false;

    }

    return false;

}


// ==========================================
// DEFAULT FORM
// ==========================================

$linkForm = [

    'id' => 0,

    'label' => '',

    'link' => '',

    'column_number' => 1,

    'display_order' => 0,

    'is_active' => 1

];


// ==========================================
// HANDLE POST REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !verifyCsrfToken(
            footerLinkPost('csrf_token')
        )
    ) {

        $error = 'Invalid request. Please try again.';

    } else {

        try {

            $action = footerLinkPost('action');

            $id = filter_var(
                footerLinkPost('id'),
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0
                    ]
                ]
            );

            if ($id === false) {

                throw new RuntimeException(
                    'Invalid footer link ID.'
                );

            }


            // ADD OR EDIT LINK

            if ($action === 'save') {

                $data = [

                    'label' =>
                        footerLinkPost('label'),

                    'link' =>
                        footerLinkPost('link'),

                    'column_number' =>
                        footerLinkPost('column_number'),

                    'display_order' =>
                        footerLinkPost('display_order'),

                    'is_active' =>
                        isset($_POST['is_active']) ? 1 : 0

                ];

                $linkForm = array_merge(

                    $linkForm,

                    $data,

                    ['id' => $id]

                );


                // VALIDATE LABEL

                if (
                    $data['label'] === ''
                    || mb_strlen($data['label']) > 150
                ) {

                    throw new RuntimeException(
                        'Enter a label of 1 to 150 characters.'
                    );

                }


                // VALIDATE URL

                if (
                    mb_strlen($data['link']) > 500
                    || !validFooterLink($data['link'])
                ) {

                    throw new RuntimeException(
                        'Enter a valid internal, external, phone or email link.'
                    );

                }


                // VALIDATE COLUMN

                $column = filter_var(

                    $data['column_number'],

                    FILTER_VALIDATE_INT,

                    [
                        'options' => [
                            'min_range' => 1,
                            'max_range' => 2
                        ]
                    ]

                );

                if ($column === false) {

                    throw new RuntimeException(
                        'Select column 1 or column 2.'
                    );

                }

                $data['column_number'] = $column;


                // VALIDATE DISPLAY ORDER

                $order = filter_var(

                    $data['display_order'],

                    FILTER_VALIDATE_INT,

                    [
                        'options' => [
                            'min_range' => 0,
                            'max_range' => 2147483647
                        ]
                    ]

                );

                if ($order === false) {

                    throw new RuntimeException(
                        'Display order must be zero or greater.'
                    );

                }

                $data['display_order'] = $order;


                // UPDATE EXISTING LINK

                if ($id > 0) {

                    $check = $db->prepare(
                        "SELECT id
                         FROM footer_links
                         WHERE id = :id"
                    );

                    $check->execute(['id' => $id]);

                    if (!$check->fetchColumn()) {

                        throw new RuntimeException(
                            'Footer link was not found.'
                        );

                    }

                    $data['id'] = $id;

                    $statement = $db->prepare(
                        "UPDATE footer_links
                         SET
                            label = :label,
                            link = :link,
                            column_number = :column_number,
                            display_order = :display_order,
                            is_active = :is_active
                         WHERE id = :id"
                    );

                    $statement->execute($data);

                    footerLinkRedirect(
                        'Footer link updated successfully.'
                    );

                }


                // INSERT NEW LINK

                else {

                    $statement = $db->prepare(
                        "INSERT INTO footer_links (
                            label,
                            link,
                            column_number,
                            display_order,
                            is_active
                         )
                         VALUES (
                            :label,
                            :link,
                            :column_number,
                            :display_order,
                            :is_active
                         )"
                    );

                    $statement->execute($data);

                    footerLinkRedirect(
                        'Footer link added successfully.'
                    );

                }

            }


            // DELETE OR TOGGLE LINK

            elseif (
                in_array(
                    $action,
                    ['delete', 'toggle'],
                    true
                )
            ) {

                if ($id < 1) {

                    throw new RuntimeException(
                        'Invalid footer link ID.'
                    );

                }

                if ($action === 'delete') {

                    $statement = $db->prepare(
                        "DELETE FROM footer_links
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if ($statement->rowCount() === 0) {

                        throw new RuntimeException(
                            'Footer link was not found.'
                        );

                    }

                    footerLinkRedirect(
                        'Footer link deleted successfully.'
                    );

                }

                $statement = $db->prepare(
                    "UPDATE footer_links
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

                if ($statement->rowCount() === 0) {

                    throw new RuntimeException(
                        'Footer link was not found.'
                    );

                }

                footerLinkRedirect(
                    'Footer link visibility updated.'
                );

            } else {

                throw new RuntimeException(
                    'Invalid action.'
                );

            }

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $error =
                $exception instanceof RuntimeException
                && !($exception instanceof PDOException)

                ? $exception->getMessage()

                : 'Unable to save footer link.';

        }

    }

}


// ==========================================
// GET LINK FOR EDITING
// ==========================================

$editId = filter_var(

    $_GET['edit'] ?? '',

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
         FROM footer_links
         WHERE id = :id
         LIMIT 1"
    );

    $statement->execute([
        'id' => $editId
    ]);

    $existingLink =
        $statement->fetch(PDO::FETCH_ASSOC);

    if ($existingLink) {

        $linkForm = $existingLink;

    } else {

        $error = 'Footer link was not found.';

    }

}


// ==========================================
// GET ALL FOOTER LINKS
// ==========================================

$links = $db->query(
    "SELECT *
     FROM footer_links
     ORDER BY
        column_number ASC,
        display_order ASC,
        id ASC"
)->fetchAll(PDO::FETCH_ASSOC);


$activeLinks = array_filter(

    $links,

    fn($link) => (int) $link['is_active'] === 1

);

$columnOne = array_filter(

    $activeLinks,

    fn($link) => (int) $link['column_number'] === 1

);

$columnTwo = array_filter(

    $activeLinks,

    fn($link) => (int) $link['column_number'] === 2

);


require __DIR__ . '/../includes/header.php';

?>


<div class="page-heading">

    <div>

        <h1>Footer Links Management</h1>

        <p>
            Manage footer navigation,
            external links and link visibility.
        </p>

    </div>

    <a
        href="/admin/pages/footer-settings.php"
        class="secondary-button"
    >
        Footer Settings
    </a>

</div>


<?php if ($success !== ''): ?>

    <div class="success-message">
        <?= footerLinkEscape($success) ?>
    </div>

<?php endif; ?>


<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">
        <?= footerLinkEscape($error) ?>
    </div>

<?php endif; ?>


<!-- STATISTICS -->

<div class="footer-link-stats">

    <?php

    $stats = [

        'Total Links' => count($links),

        'Active Links' => count($activeLinks),

        'Column 1 Links' => count($columnOne),

        'Column 2 Links' => count($columnTwo)

    ];

    ?>

    <?php foreach ($stats as $label => $value): ?>

        <div class="footer-stat-card">

            <span>
                <?= footerLinkEscape($label) ?>
            </span>

            <strong>
                <?= $value ?>
            </strong>

        </div>

    <?php endforeach; ?>

</div>


<!-- ADD / EDIT FORM -->

<section
    class="cms-card footer-admin-card"
    id="footer-link-form"
>

    <div class="footer-admin-heading">

        <div>

            <h2>

                <?= (int) $linkForm['id'] > 0
                    ? 'Edit Footer Link'
                    : 'Add Footer Link' ?>

            </h2>

            <p>
                Add internal navigation links
                or external website links.
            </p>

        </div>

    </div>


    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= footerLinkEscape(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save"
        >

        <input
            type="hidden"
            name="id"
            value="<?= (int) $linkForm['id'] ?>"
        >


        <div class="form-grid">

            <div class="form-group">

                <label for="label">
                    Link Label *
                </label>

                <input
                    type="text"
                    name="label"
                    id="label"
                    maxlength="150"
                    value="<?= footerLinkEscape($linkForm['label']) ?>"
                    placeholder="Example: Products"
                    required
                >

            </div>


            <div class="form-group">

                <label for="link">
                    Link URL *
                </label>

                <input
                    type="text"
                    name="link"
                    id="link"
                    maxlength="500"
                    value="<?= footerLinkEscape($linkForm['link']) ?>"
                    placeholder="#products"
                    required
                >

                <small class="form-help">
                    Internal anchor or full HTTPS URL.
                </small>

            </div>


            <div class="form-group">

                <label for="column_number">
                    Footer Column
                </label>

                <select
                    name="column_number"
                    id="column_number"
                    required
                >

                    <option
                        value="1"
                        <?= (int) $linkForm['column_number'] === 1
                            ? 'selected'
                            : '' ?>
                    >
                        Column 1
                    </option>

                    <option
                        value="2"
                        <?= (int) $linkForm['column_number'] === 2
                            ? 'selected'
                            : '' ?>
                    >
                        Column 2
                    </option>

                </select>

            </div>


            <div class="form-group">

                <label for="display_order">
                    Display Order
                </label>

                <input
                    type="number"
                    name="display_order"
                    id="display_order"
                    min="0"
                    max="2147483647"
                    value="<?= footerLinkEscape($linkForm['display_order']) ?>"
                    required
                >

                <small class="form-help">
                    Smaller numbers appear first.
                </small>

            </div>


            <div class="form-group full-width">

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= (int) $linkForm['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    Active Footer Link

                </label>

            </div>

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= (int) $linkForm['id'] > 0
                    ? 'Update Footer Link'
                    : 'Add Footer Link' ?>

            </button>

            <a
                href="<?= footerLinkEscape($pageUrl) ?>"
                class="secondary-button"
            >
                Cancel
            </a>

        </div>

    </form>

</section>


<!-- FOOTER LINKS TABLE -->

<section class="cms-card footer-admin-card">

    <div class="footer-admin-heading">

        <div>

            <h2>All Footer Links</h2>

            <p>
                <?= count($links) ?> footer links
                available.
            </p>

        </div>

    </div>


    <div class="table-wrapper">

        <table class="admin-table footer-links-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Label</th>

                    <th>Link URL</th>

                    <th>Column</th>

                    <th>Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>


            <tbody>

                <?php if (empty($links)): ?>

                    <tr>

                        <td colspan="7">

                            <div class="footer-empty-state">
                                No footer links found.
                            </div>

                        </td>

                    </tr>

                <?php else: ?>

                    <?php foreach ($links as $link): ?>

                        <tr>

                            <td>
                                <?= (int) $link['id'] ?>
                            </td>

                            <td>

                                <strong>
                                    <?= footerLinkEscape($link['label']) ?>
                                </strong>

                            </td>

                            <td>

                                <span class="footer-link-url">
                                    <?= footerLinkEscape($link['link']) ?>
                                </span>

                            </td>

                            <td>

                                <span class="footer-column-label">

                                    Column
                                    <?= (int) $link['column_number'] ?>

                                </span>

                            </td>

                            <td>
                                <?= (int) $link['display_order'] ?>
                            </td>

                            <td>

                                <span class="navigation-status <?= (int) $link['is_active'] === 1
                                    ? 'active-status'
                                    : 'inactive-status' ?>">

                                    <?= (int) $link['is_active'] === 1
                                        ? 'Active'
                                        : 'Inactive' ?>

                                </span>

                            </td>

                            <td>

                                <div class="footer-table-actions">

                                    <a
                                        href="<?= footerLinkEscape($pageUrl) ?>?edit=<?= (int) $link['id'] ?>#footer-link-form"
                                        class="footer-edit-button"
                                    >
                                        Edit
                                    </a>


                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= footerLinkEscape(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="toggle"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $link['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="secondary-button"
                                        >

                                            <?= (int) $link['is_active'] === 1
                                                ? 'Deactivate'
                                                : 'Activate' ?>

                                        </button>

                                    </form>


                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Delete this footer link permanently?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= footerLinkEscape(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $link['id'] ?>"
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

</section>


<!-- FOOTER LINKS PREVIEW -->

<section class="cms-card">

    <div class="footer-admin-heading">

        <div>

            <h2>Footer Links Preview</h2>

            <p>
                Only active links are included
                in this preview.
            </p>

        </div>

    </div>


    <div class="footer-links-preview">

        <?php foreach (
            [
                1 => $columnOne,
                2 => $columnTwo
            ] as $column => $items
        ): ?>

            <div>

                <h3>
                    Column <?= $column ?>
                </h3>

                <?php if (empty($items)): ?>

                    <p>No active links.</p>

                <?php else: ?>

                    <?php foreach ($items as $item): ?>

                        <div class="footer-preview-link">

                            <span>&rsaquo;</span>

                            <?= footerLinkEscape($item['label']) ?>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    </div>

</section>


<?php

require __DIR__ . '/../includes/footer.php';

?>
