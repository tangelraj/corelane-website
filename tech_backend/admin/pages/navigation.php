
<?php

require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Navigation Management';

$pageUrl = '/admin/pages/navigation.php';

$error = '';
$success = '';


// ======================================
// DEFAULT FORM VALUES
// ======================================

$formData = [
    'id' => 0,
    'label' => '',
    'link' => '',
    'display_order' => 0,
    'is_active' => 1
];


// ======================================
// SUCCESS MESSAGE
// ======================================

if (!empty($_SESSION['navigation_success'])) {

    $success = $_SESSION['navigation_success'];

    unset($_SESSION['navigation_success']);

}


// ======================================
// VALIDATE NAVIGATION LINK
// ======================================

function validNavigationLink(string $link): bool
{
    if ($link === '') {
        return false;
    }

    if (preg_match('/[\x00-\x20\x7F]/', $link)) {
        return false;
    }

    // Single-page section links

    if (str_starts_with($link, '#')) {
        return true;
    }

    // Internal website links

    if (
        str_starts_with($link, '/') &&
        !str_starts_with($link, '//') &&
        !str_contains($link, '\\')
    ) {
        return true;
    }

    // External website links

    if (filter_var($link, FILTER_VALIDATE_URL)) {

        $scheme = strtolower(
            parse_url($link, PHP_URL_SCHEME) ?? ''
        );

        return in_array(
            $scheme,
            ['http', 'https'],
            true
        );

    }

    return false;
}


// ======================================
// ADD, EDIT AND DELETE NAVIGATION
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please try again.';

    } else {

        $action = $_POST['action'] ?? '';

        $id = (int) ($_POST['id'] ?? 0);


        // ======================================
        // ADD OR UPDATE NAVIGATION
        // ======================================

        if ($action === 'save') {

            $label = trim(
                (string) ($_POST['label'] ?? '')
            );

            $link = trim(
                (string) ($_POST['link'] ?? '')
            );

            $displayOrder = filter_var(
                $_POST['display_order'] ?? '',
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' => 2147483647
                    ]
                ]
            );

            $isActive = isset($_POST['is_active'])
                ? 1
                : 0;

            $formData = [
                'id' => $id,
                'label' => $label,
                'link' => $link,
                'display_order' =>
                    $_POST['display_order'] ?? 0,
                'is_active' => $isActive
            ];


            // VALIDATION

            if ($label === '') {

                $error = 'Navigation label is required.';

            } elseif (mb_strlen($label) > 100) {

                $error = 'Label must not exceed 100 characters.';

            } elseif ($link === '') {

                $error = 'Navigation link is required.';

            } elseif (mb_strlen($link) > 500) {

                $error = 'Link must not exceed 500 characters.';

            } elseif (!validNavigationLink($link)) {

                $error = 'Enter a valid navigation link.';

            } elseif ($displayOrder === false) {

                $error = 'Enter a valid display order.';

            } else {

                try {

                    if ($id > 0) {

                        // CHECK EXISTING RECORD

                        $check = $db->prepare(
                            "SELECT id
                             FROM navigation_links
                             WHERE id = :id"
                        );

                        $check->execute([
                            'id' => $id
                        ]);

                        if (!$check->fetchColumn()) {

                            throw new RuntimeException(
                                'Navigation link not found.'
                            );

                        }


                        // UPDATE EXISTING NAVIGATION

                        $statement = $db->prepare(
                            "UPDATE navigation_links
                             SET
                                label = :label,
                                link = :link,
                                display_order = :display_order,
                                is_active = :is_active
                             WHERE id = :id"
                        );

                        $statement->execute([

                            'label' => $label,

                            'link' => $link,

                            'display_order' => $displayOrder,

                            'is_active' => $isActive,

                            'id' => $id

                        ]);

                        $_SESSION['navigation_success'] =
                            'Navigation link updated successfully.';

                    } else {

                        // ADD NEW NAVIGATION

                        $statement = $db->prepare(
                            "INSERT INTO navigation_links (
                                label,
                                link,
                                display_order,
                                is_active
                             ) VALUES (
                                :label,
                                :link,
                                :display_order,
                                :is_active
                             )"
                        );

                        $statement->execute([

                            'label' => $label,

                            'link' => $link,

                            'display_order' => $displayOrder,

                            'is_active' => $isActive

                        ]);

                        $_SESSION['navigation_success'] =
                            'Navigation link added successfully.';

                    }

                    header('Location: ' . $pageUrl);

                    exit;

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error = 'Unable to save navigation link.';

                }

            }

        }


        // ======================================
        // DELETE NAVIGATION
        // ======================================

        elseif ($action === 'delete') {

            if ($id <= 0) {

                $error = 'Invalid navigation ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "DELETE FROM navigation_links
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if ($statement->rowCount() === 0) {

                        $error = 'Navigation link not found.';

                    } else {

                        $_SESSION['navigation_success'] =
                            'Navigation link deleted successfully.';

                        header('Location: ' . $pageUrl);

                        exit;

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error = 'Unable to delete navigation link.';

                }

            }

        }


        // ======================================
        // ACTIVE / INACTIVE TOGGLE
        // ======================================

        elseif ($action === 'toggle') {

            if ($id <= 0) {

                $error = 'Invalid navigation ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "UPDATE navigation_links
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

                        $error = 'Navigation link not found.';

                    } else {

                        $_SESSION['navigation_success'] =
                            'Navigation status updated successfully.';

                        header('Location: ' . $pageUrl);

                        exit;

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error = 'Unable to update navigation status.';

                }

            }

        } else {

            $error = 'Invalid action.';

        }

    }

}


// ======================================
// GET EXISTING RECORD FOR EDITING
// ======================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    isset($_GET['edit'])
) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $statement = $db->prepare(
            "SELECT *
             FROM navigation_links
             WHERE id = :id
             LIMIT 1"
        );

        $statement->execute([
            'id' => $editId
        ]);

        $editData = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if ($editData) {

            $formData = $editData;

        } else {

            $error = 'Navigation link not found.';

        }

    }

}


// ======================================
// GET ALL NAVIGATION LINKS
// ======================================

$statement = $db->query(
    "SELECT *
     FROM navigation_links
     ORDER BY display_order ASC, id ASC"
);

$navigationLinks = $statement->fetchAll(
    PDO::FETCH_ASSOC
);


// ======================================
// NAVIGATION STATISTICS
// ======================================

$totalLinks = count($navigationLinks);

$activeLinks = 0;

foreach ($navigationLinks as $navigation) {

    if ((int) $navigation['is_active'] === 1) {

        $activeLinks++;

    }

}

$inactiveLinks = $totalLinks - $activeLinks;

$isEditing = (int) $formData['id'] > 0;


// ======================================
// ADMIN HEADER
// ======================================

require __DIR__ . '/../includes/header.php';

?>


<!-- PAGE HEADING -->

<div class="page-heading">

    <div>

        <h1>Navigation Management</h1>

        <p>
            Add, edit, delete and organize your
            website navigation links.
        </p>

    </div>

    <a
        href="#navigation-form"
        class="primary-button"
    >
        + Add Navigation
    </a>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= escapeHtml($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= escapeHtml($error) ?>

    </div>

<?php endif; ?>


<!-- NAVIGATION STATISTICS -->

<div class="navigation-stats">

    <div class="stat-card">

        <div class="stat-icon">&#9776;</div>

        <h3>Total Navigation Links</h3>

        <strong><?= $totalLinks ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10003;</div>

        <h3>Active Links</h3>

        <strong><?= $activeLinks ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10005;</div>

        <h3>Inactive Links</h3>

        <strong><?= $inactiveLinks ?></strong>

    </div>

</div>


<!-- ======================================
     NAVIGATION LIST
======================================= -->

<section class="cms-card">

    <h2>Existing Navigation Links</h2>

    <div class="table-wrapper">

        <table class="admin-table navigation-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Label</th>

                    <th>Link</th>

                    <th>Display Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($navigationLinks)): ?>

                    <tr>

                        <td
                            colspan="6"
                            class="empty-table"
                        >

                            No navigation links found.

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($navigationLinks as $item): ?>

                    <tr>

                        <td>

                            <?= (int) $item['id'] ?>

                        </td>

                        <td>

                            <strong>

                                <?= escapeHtml($item['label']) ?>

                            </strong>

                        </td>

                        <td>

                            <span class="navigation-link-value">

                                <?= escapeHtml($item['link']) ?>

                            </span>

                        </td>

                        <td>

                            <?= (int) $item['display_order'] ?>

                        </td>

                        <td>

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= escapeHtml(csrfToken()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="toggle"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $item['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="navigation-status
                                    <?= (int) $item['is_active'] === 1
                                        ? 'active-status'
                                        : 'inactive-status' ?>"
                                    title="Click to change status"
                                >

                                    <?= (int) $item['is_active'] === 1
                                        ? 'Active'
                                        : 'Inactive' ?>

                                </button>

                            </form>

                        </td>

                        <td>

                            <div class="table-actions">

                                <!-- EDIT BUTTON -->

                                <a
                                    href="<?= escapeHtml($pageUrl) ?>?edit=<?= (int) $item['id'] ?>#navigation-form"
                                    class="edit-button"
                                >
                                    Edit
                                </a>


                                <!-- DELETE BUTTON -->

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this navigation link?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= escapeHtml(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $item['id'] ?>"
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

            </tbody>

        </table>

    </div>

</section>


<!-- ======================================
     ADD / EDIT NAVIGATION FORM
======================================= -->

<section
    class="cms-card"
    id="navigation-form"
>

    <h2>

        <?= $isEditing
            ? 'Edit Navigation Link'
            : 'Add New Navigation Link' ?>

    </h2>

    <form method="POST" action="<?= escapeHtml($pageUrl) ?>">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapeHtml(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save"
        >

        <input
            type="hidden"
            name="id"
            value="<?= (int) $formData['id'] ?>"
        >


        <div class="form-grid">

            <!-- NAVIGATION LABEL -->

            <div class="form-group">

                <label for="label">

                    Navigation Label *

                </label>

                <input
                    type="text"
                    id="label"
                    name="label"
                    value="<?= escapeHtml($formData['label']) ?>"
                    placeholder="Example: Services"
                    maxlength="100"
                    required
                >

                <small class="form-help">

                    Text displayed in the website navbar.

                </small>

            </div>


            <!-- NAVIGATION LINK -->

            <div class="form-group">

                <label for="link">

                    Navigation Link *

                </label>

                <input
                    type="text"
                    id="link"
                    name="link"
                    value="<?= escapeHtml($formData['link']) ?>"
                    placeholder="Example: #services"
                    maxlength="500"
                    required
                >

                <small class="form-help">

                    Enter a section ID, internal link
                    or HTTP/HTTPS website URL.

                </small>

            </div>


            <!-- DISPLAY ORDER -->

            <div class="form-group">

                <label for="display_order">

                    Display Order

                </label>

                <input
                    type="number"
                    id="display_order"
                    name="display_order"
                    value="<?= escapeHtml($formData['display_order']) ?>"
                    min="0"
                    max="2147483647"
                    required
                >

                <small class="form-help">

                    Lower numbers appear first in the navbar.

                </small>

            </div>


            <!-- ACTIVE STATUS -->

            <div class="form-group navigation-checkbox">

                <label>Status</label>

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= (int) $formData['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    <span>Active Navigation Link</span>

                </label>

                <small class="form-help">

                    Disable to hide the link from the website.

                </small>

            </div>

        </div>


        <!-- FORM BUTTONS -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= $isEditing
                    ? 'Update Navigation'
                    : 'Save Navigation' ?>

            </button>

            <a
                href="<?= escapeHtml($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

    </form>

</section>


<!-- NAVIGATION HELP -->

<section class="cms-card">

    <h2>Navigation Link Examples</h2>

    <div class="table-wrapper">

        <table class="admin-table">

            <thead>

                <tr>

                    <th>Section</th>

                    <th>Link</th>

                </tr>

            </thead>

            <tbody>

                <tr>
                    <td>Home</td>
                    <td>#home</td>
                </tr>

                <tr>
                    <td>Services</td>
                    <td>#services</td>
                </tr>

                <tr>
                    <td>Products</td>
                    <td>#products</td>
                </tr>

                <tr>
                    <td>About</td>
                    <td>#about</td>
                </tr>

                <tr>
                    <td>Contact</td>
                    <td>#contact</td>
                </tr>

            </tbody>

        </table>

    </div>

</section>

<?php

require __DIR__ . '/../includes/footer.php';

?>
