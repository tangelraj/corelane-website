
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Why Choose Us Management';
$pageUrl = '/admin/pages/why-choose-us.php';

$error = '';
$success = '';


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function whyEscape($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function whyPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value) ? trim($value) : '';
}


function whyRedirect(string $message): void
{
    $_SESSION['why_choose_success'] = $message;

    header('Location: /admin/pages/why-choose-us.php');

    exit;
}


function validWhyColor(string $color): bool
{
    return preg_match(
        '/^#[0-9a-fA-F]{6}$/D',
        $color
    ) === 1;
}


function validWhyIcon(string $icon): bool
{
    return $icon === ''
        || preg_match(
            '/^[A-Za-z][A-Za-z0-9]{0,99}$/D',
            $icon
        ) === 1;
}


function validWhyLink(string $link): bool
{
    if ($link === '') {
        return true;
    }

    if (
        preg_match('/[\x00-\x20\x7F]/', $link)
        || str_contains($link, '\\')
    ) {
        return false;
    }

    if (str_starts_with($link, '#')) {
        return true;
    }

    if (
        str_starts_with($link, '/')
        && !str_starts_with($link, '//')
    ) {
        return true;
    }

    return filter_var($link, FILTER_VALIDATE_URL)
        && in_array(
            strtolower(
                parse_url($link, PHP_URL_SCHEME) ?? ''
            ),
            ['http', 'https'],
            true
        );
}


// ==========================================
// GET EXISTING SECTION
// ==========================================

$section = $db->query(
    "SELECT *
     FROM why_choose_section
     WHERE id = 1
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);


if (!$section) {

    http_response_code(500);

    exit('Why Choose Us section was not found.');

}


// ==========================================
// DEFAULT ITEM FORM
// ==========================================

$itemForm = [

    'id' => 0,

    'title' => '',

    'description' => '',

    'icon' => 'Laptop',

    'icon_color' => '#68188b',

    'background_color' => '#f1e4f8',

    'link' => '#contact',

    'display_order' => 0,

    'is_active' => 1

];


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['why_choose_success'])) {

    $success = $_SESSION['why_choose_success'];

    unset($_SESSION['why_choose_success']);

}


// ==========================================
// HANDLE POST REQUESTS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken(whyPost('csrf_token'))) {

        $error = 'Invalid request. Please try again.';

    } else {

        $action = whyPost('action');

        $id = filter_var(
            whyPost('id'),
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 0
                ]
            ]
        );


        // ==================================
        // SAVE MAIN SECTION
        // ==================================

        if ($action === 'save_section') {

            $fields = [

                'badge_text' => 150,

                'title' => 255,

                'highlighted_title' => 255

            ];

            $data = [];

            foreach ($fields as $field => $limit) {

                $value = whyPost($field);

                $data[$field] = $value;

                if (
                    mb_strlen($value) > $limit
                    && $error === ''
                ) {

                    $error =
                        ucwords(
                            str_replace('_', ' ', $field)
                        )
                        . " must not exceed "
                        . $limit
                        . " characters.";

                }

            }

            $data['description'] =
                whyPost('description');

            $data['is_active'] =
                isset($_POST['is_active']) ? 1 : 0;

            $existingImage = $section['image'];

            $section = array_merge($section, $data);


            // VALIDATION

            if ($error === '') {

                if ($data['title'] === '') {

                    $error = 'Main title is required.';

                } elseif (
                    strlen($data['description']) > 65535
                ) {

                    $error = 'Description is too long.';

                }

            }


            // UPDATE SECTION

            if ($error === '') {

                $newImage = null;

                try {

                    $image = uploadSettingsImage(
                        'image',
                        $existingImage
                    );

                    if (
                        $image !== null
                        && $image !== $existingImage
                    ) {

                        $newImage = $image;

                    }

                    $data['image'] = $image;

                    $statement = $db->prepare(
                        "UPDATE why_choose_section
                         SET
                            badge_text = :badge_text,
                            title = :title,
                            highlighted_title = :highlighted_title,
                            description = :description,
                            image = :image,
                            is_active = :is_active
                         WHERE id = 1"
                    );

                    $statement->execute($data);

                    whyRedirect(
                        'Why Choose Us section updated successfully.'
                    );

                } catch (Throwable $exception) {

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
                            : 'Unable to save section.';

                }

            }

        }


        // ==================================
        // ADD / EDIT ITEM
        // ==================================

        elseif ($action === 'save_item') {

            $title = whyPost('title');

            $description = whyPost('description');

            $icon = whyPost('icon');

            $iconColor = whyPost('icon_color');

            $backgroundColor =
                whyPost('background_color');

            $link = whyPost('link');

            $displayOrder = filter_var(
                whyPost('display_order'),
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' => 2147483647
                    ]
                ]
            );

            $isActive =
                isset($_POST['is_active']) ? 1 : 0;


            // PRESERVE FORM VALUES

            $itemForm = [

                'id' => $id === false ? 0 : $id,

                'title' => $title,

                'description' => $description,

                'icon' => $icon,

                'icon_color' => $iconColor,

                'background_color' => $backgroundColor,

                'link' => $link,

                'display_order' =>
                    whyPost('display_order'),

                'is_active' => $isActive

            ];


            // VALIDATION

            if ($id === false) {

                $error = 'Invalid item ID.';

            } elseif ($title === '') {

                $error = 'Item title is required.';

            } elseif (mb_strlen($title) > 200) {

                $error = 'Title must not exceed 200 characters.';

            } elseif (strlen($description) > 65535) {

                $error = 'Description is too long.';

            } elseif (!validWhyIcon($icon)) {

                $error = 'Enter a valid icon name.';

            } elseif (!validWhyColor($iconColor)) {

                $error = 'Invalid icon color.';

            } elseif (!validWhyColor($backgroundColor)) {

                $error = 'Invalid background color.';

            } elseif (
                mb_strlen($link) > 500
                || !validWhyLink($link)
            ) {

                $error = 'Enter a valid item link.';

            } elseif ($displayOrder === false) {

                $error = 'Enter a valid display order.';

            }


            // SAVE ITEM

            if ($error === '') {

                try {

                    $data = [

                        'title' => $title,

                        'description' =>
                            $description !== ''
                                ? $description
                                : null,

                        'icon' =>
                            $icon !== ''
                                ? $icon
                                : null,

                        'icon_color' => $iconColor,

                        'background_color' =>
                            $backgroundColor,

                        'link' =>
                            $link !== ''
                                ? $link
                                : null,

                        'display_order' => $displayOrder,

                        'is_active' => $isActive

                    ];


                    // EDIT EXISTING ITEM

                    if ($id > 0) {

                        $statement = $db->prepare(
                            "SELECT id
                             FROM why_choose_items
                             WHERE id = :id"
                        );

                        $statement->execute([
                            'id' => $id
                        ]);

                        if (!$statement->fetchColumn()) {

                            throw new RuntimeException(
                                'Item not found.'
                            );

                        }

                        $statement = $db->prepare(
                            "UPDATE why_choose_items
                             SET
                                title = :title,
                                description = :description,
                                icon = :icon,
                                icon_color = :icon_color,
                                background_color = :background_color,
                                link = :link,
                                display_order = :display_order,
                                is_active = :is_active
                             WHERE id = :id"
                        );

                        $data['id'] = $id;

                        $statement->execute($data);

                        whyRedirect(
                            'Why Choose Us item updated successfully.'
                        );

                    } else {

                        // ADD NEW ITEM

                        $statement = $db->prepare(
                            "INSERT INTO why_choose_items (
                                title,
                                description,
                                icon,
                                icon_color,
                                background_color,
                                link,
                                display_order,
                                is_active
                             ) VALUES (
                                :title,
                                :description,
                                :icon,
                                :icon_color,
                                :background_color,
                                :link,
                                :display_order,
                                :is_active
                             )"
                        );

                        $statement->execute($data);

                        whyRedirect(
                            'Why Choose Us item added successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error =
                        $exception instanceof RuntimeException
                        && !($exception instanceof PDOException)
                            ? $exception->getMessage()
                            : 'Unable to save item.';

                }

            }

        }


        // ==================================
        // DELETE ITEM
        // ==================================

        elseif ($action === 'delete_item') {

            if ($id === false || $id <= 0) {

                $error = 'Invalid item ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "DELETE FROM why_choose_items
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if ($statement->rowCount() === 0) {

                        $error = 'Item not found.';

                    } else {

                        whyRedirect(
                            'Why Choose Us item deleted successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error = 'Unable to delete item.';

                }

            }

        }


        // ==================================
        // ACTIVE / INACTIVE ITEM
        // ==================================

        elseif ($action === 'toggle_item') {

            if ($id === false || $id <= 0) {

                $error = 'Invalid item ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "UPDATE why_choose_items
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

                        $error = 'Item not found.';

                    } else {

                        whyRedirect(
                            'Item status updated successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error = 'Unable to update item status.';

                }

            }

        } else {

            $error = 'Invalid action.';

        }

    }

}


// ==========================================
// GET ITEM FOR EDITING
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && isset($_GET['edit'])
) {

    $editId = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    );

    if ($editId !== false) {

        $statement = $db->prepare(
            "SELECT *
             FROM why_choose_items
             WHERE id = :id
             LIMIT 1"
        );

        $statement->execute([
            'id' => $editId
        ]);

        $item = $statement->fetch(PDO::FETCH_ASSOC);

        if ($item) {

            $itemForm = $item;

        } else {

            $error = 'Item not found.';

        }

    } else {

        $error = 'Invalid item ID.';

    }

}


// ==========================================
// GET ALL ITEMS
// ==========================================

$items = $db->query(
    "SELECT *
     FROM why_choose_items
     ORDER BY display_order ASC, id ASC"
)->fetchAll(PDO::FETCH_ASSOC);


$totalItems = count($items);

$activeItems = 0;

foreach ($items as $item) {

    if ((int) $item['is_active'] === 1) {

        $activeItems++;

    }

}

$inactiveItems = $totalItems - $activeItems;

$isEditing = (int) $itemForm['id'] > 0;


// ==========================================
// ICON OPTIONS
// ==========================================

$iconNames = [

    'Laptop',

    'Monitor',

    'ShieldCheck',

    'Headphones',

    'Zap',

    'CheckCircle',

    'BadgeCheck',

    'Award',

    'Clock',

    'Wrench',

    'Settings',

    'Package',

    'Cpu',

    'Wifi',

    'Truck',

    'Users',

    'HeartHandshake',

    'MessageCircle',

    'Star',

    'ShoppingCart'

];


// ==========================================
// ADMIN HEADER
// ==========================================

require __DIR__ . '/../includes/header.php';

?>


<div class="page-heading">

    <div>

        <h1>Why Choose Us Management</h1>

        <p>
            Manage section content, images,
            feature cards, icons and visibility.
        </p>

    </div>

    <a
        href="<?= whyEscape($pageUrl) ?>#why-item-form"
        class="primary-button"
    >
        + Add Item
    </a>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= whyEscape($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= whyEscape($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     STATISTICS
=========================================== -->

<div class="why-admin-stats">

    <div class="stat-card">

        <div class="stat-icon">&#9638;</div>

        <h3>Total Items</h3>

        <strong><?= $totalItems ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10003;</div>

        <h3>Active Items</h3>

        <strong><?= $activeItems ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10005;</div>

        <h3>Inactive Items</h3>

        <strong><?= $inactiveItems ?></strong>

    </div>

</div>


<!-- ==========================================
     MAIN SECTION FORM
=========================================== -->

<section class="cms-card">

    <h2>Why Choose Us Section Content</h2>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= whyEscape($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= whyEscape(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save_section"
        >

        <h3 class="why-form-heading">

            Main Content

        </h3>

        <div class="form-grid">

            <div class="form-group full-width">

                <label for="why_badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="why_badge_text"
                    name="badge_text"
                    maxlength="150"
                    value="<?= whyEscape($section['badge_text']) ?>"
                >

            </div>


            <div class="form-group">

                <label for="why_title">

                    Main Title *

                </label>

                <input
                    type="text"
                    id="why_title"
                    name="title"
                    maxlength="255"
                    value="<?= whyEscape($section['title']) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="why_highlighted_title">

                    Highlighted Title

                </label>

                <input
                    type="text"
                    id="why_highlighted_title"
                    name="highlighted_title"
                    maxlength="255"
                    value="<?= whyEscape($section['highlighted_title']) ?>"
                >

            </div>


            <div class="form-group full-width">

                <label for="why_description">

                    Description

                </label>

                <textarea
                    id="why_description"
                    name="description"
                    rows="5"
                ><?= whyEscape($section['description']) ?></textarea>

            </div>


            <!-- IMAGE UPLOAD -->

            <div class="form-group full-width">

                <label for="why_image">

                    Section Image

                </label>

                <div class="why-image-preview">

                    <img
                        id="whyImagePreview"
                        alt="Why Choose Us image preview"
                        <?php if (!empty($section['image'])): ?>
                            src="<?= whyEscape($section['image']) ?>"
                        <?php else: ?>
                            hidden
                        <?php endif; ?>
                    >

                    <div
                        id="whyImagePlaceholder"
                        class="why-image-placeholder"
                        <?= !empty($section['image'])
                            ? 'hidden'
                            : '' ?>
                    >

                        <svg
                            width="44"
                            height="44"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                        >

                            <rect
                                x="3"
                                y="3"
                                width="18"
                                height="18"
                                rx="2"
                            />

                            <circle
                                cx="8.5"
                                cy="8.5"
                                r="1.5"
                            />

                            <path d="m21 15-5-5L5 21"/>

                        </svg>

                        <p>No section image selected</p>

                    </div>

                </div>

                <input
                    type="file"
                    id="why_image"
                    name="image"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small class="form-help">

                    JPG, PNG or WEBP. Maximum 2 MB.

                </small>

                <small class="form-help">

                    Leave empty to keep the existing image.

                </small>

                <?php if (!empty($section['image'])): ?>

                    <small class="form-help">

                        Current image:
                        <?= whyEscape($section['image']) ?>

                    </small>

                <?php endif; ?>

            </div>

        </div>


        <!-- SECTION VISIBILITY -->

        <h3 class="why-form-heading">

            Section Visibility

        </h3>

        <div class="form-group">

            <label class="checkbox-label">

                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    <?= (int) $section['is_active'] === 1
                        ? 'checked'
                        : '' ?>
                >

                <span>Show Why Choose Us Section</span>

            </label>

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                Save Why Choose Us Section

            </button>

            <a
                href="<?= whyEscape($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

        <p class="last-updated">

            Last updated:
            <?= whyEscape($section['updated_at']) ?>

        </p>

    </form>

</section>


<!-- ==========================================
     EXISTING ITEMS
=========================================== -->

<section class="cms-card">

    <div class="why-section-heading">

        <h2>Existing Why Choose Us Items</h2>

        <span class="category-total-label">

            <?= $totalItems ?> Items

        </span>

    </div>


    <div class="table-wrapper">

        <table class="admin-table why-items-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Icon</th>

                    <th>Item</th>

                    <th>Colors</th>

                    <th>Link</th>

                    <th>Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($items)): ?>

                    <tr>

                        <td colspan="8">

                            <div class="category-empty-state">

                                <h3>No items found</h3>

                                <p>Add a new item below.</p>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($items as $item): ?>

                    <?php

                    $itemIconColor = validWhyColor(
                        (string) $item['icon_color']
                    )
                        ? $item['icon_color']
                        : '#68188b';

                    $itemBackgroundColor = validWhyColor(
                        (string) $item['background_color']
                    )
                        ? $item['background_color']
                        : '#f1e4f8';

                    ?>

                    <tr>

                        <td><?= (int) $item['id'] ?></td>


                        <!-- ICON -->

                        <td>

                            <div
                                class="why-table-icon"
                                style="
                                    color: <?= whyEscape($itemIconColor) ?>;
                                    background-color: <?= whyEscape($itemBackgroundColor) ?>;
                                "
                                data-why-icon="<?= whyEscape($item['icon']) ?>"
                            ></div>

                            <small class="why-icon-name">

                                <?= whyEscape($item['icon']) ?>

                            </small>

                        </td>


                        <!-- TITLE AND DESCRIPTION -->

                        <td>

                            <strong>

                                <?= whyEscape($item['title']) ?>

                            </strong>

                            <p class="why-item-description">

                                <?= whyEscape(
                                    mb_strimwidth(
                                        (string) $item['description'],
                                        0,
                                        120,
                                        '...'
                                    )
                                ) ?>

                            </p>

                        </td>


                        <!-- COLORS -->

                        <td>

                            <div class="why-table-colors">

                                <div class="why-color-item">

                                    <span
                                        class="why-color-swatch"
                                        style="background: <?= whyEscape($itemIconColor) ?>"
                                    ></span>

                                    <?= whyEscape($itemIconColor) ?>

                                </div>

                                <div class="why-color-item">

                                    <span
                                        class="why-color-swatch"
                                        style="background: <?= whyEscape($itemBackgroundColor) ?>"
                                    ></span>

                                    <?= whyEscape($itemBackgroundColor) ?>

                                </div>

                            </div>

                        </td>


                        <!-- LINK -->

                        <td>

                            <span class="why-link-value">

                                <?= whyEscape(
                                    $item['link'] ?: 'No link'
                                ) ?>

                            </span>

                        </td>


                        <!-- DISPLAY ORDER -->

                        <td>

                            <?= (int) $item['display_order'] ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <form
                                method="POST"
                                action="<?= whyEscape($pageUrl) ?>"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= whyEscape(csrfToken()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="toggle_item"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $item['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="navigation-status <?= (int) $item['is_active'] === 1
                                        ? 'active-status'
                                        : 'inactive-status' ?>"
                                >

                                    <?= (int) $item['is_active'] === 1
                                        ? 'Active'
                                        : 'Inactive' ?>

                                </button>

                            </form>

                        </td>


                        <!-- ACTIONS -->

                        <td>

                            <div class="table-actions">

                                <a
                                    href="<?= whyEscape($pageUrl) ?>?edit=<?= (int) $item['id'] ?>#why-item-form"
                                    class="edit-button"
                                >

                                    Edit

                                </a>

                                <form
                                    method="POST"
                                    action="<?= whyEscape($pageUrl) ?>"
                                    onsubmit="return confirm('Are you sure you want to delete this item?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= whyEscape(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete_item"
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


<!-- ==========================================
     ADD / EDIT ITEM FORM
=========================================== -->

<section class="cms-card" id="why-item-form">

    <h2>

        <?= $isEditing
            ? 'Edit Why Choose Us Item'
            : 'Add New Why Choose Us Item' ?>

    </h2>

    <form
        method="POST"
        action="<?= whyEscape($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= whyEscape(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save_item"
        >

        <input
            type="hidden"
            name="id"
            value="<?= (int) $itemForm['id'] ?>"
        >


        <div class="form-grid">

            <!-- TITLE -->

            <div class="form-group">

                <label for="why_item_title">

                    Item Title *

                </label>

                <input
                    type="text"
                    id="why_item_title"
                    name="title"
                    maxlength="200"
                    value="<?= whyEscape($itemForm['title']) ?>"
                    placeholder="Example: Quality Products"
                    required
                >

            </div>


            <!-- ICON -->

            <div class="form-group">

                <label for="why_item_icon">

                    Icon Name

                </label>

                <input
                    type="text"
                    id="why_item_icon"
                    name="icon"
                    list="whyIconNames"
                    maxlength="100"
                    value="<?= whyEscape($itemForm['icon']) ?>"
                >

                <small class="form-help">

                    Enter a supported Lucide icon name.

                </small>

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group full-width">

                <label for="why_item_description">

                    Description

                </label>

                <textarea
                    id="why_item_description"
                    name="description"
                    rows="4"
                ><?= whyEscape($itemForm['description']) ?></textarea>

            </div>


            <!-- ICON COLOR -->

            <div class="form-group">

                <label for="why_icon_color">

                    Icon Color

                </label>

                <div class="why-color-control">

                    <input
                        type="color"
                        id="why_icon_color"
                        name="icon_color"
                        value="<?= whyEscape(
                            validWhyColor(
                                (string) $itemForm['icon_color']
                            )
                                ? $itemForm['icon_color']
                                : '#68188b'
                        ) ?>"
                    >

                    <span id="whyIconColorValue"></span>

                </div>

            </div>


            <!-- BACKGROUND COLOR -->

            <div class="form-group">

                <label for="why_background_color">

                    Icon Background Color

                </label>

                <div class="why-color-control">

                    <input
                        type="color"
                        id="why_background_color"
                        name="background_color"
                        value="<?= whyEscape(
                            validWhyColor(
                                (string) $itemForm['background_color']
                            )
                                ? $itemForm['background_color']
                                : '#f1e4f8'
                        ) ?>"
                    >

                    <span id="whyBackgroundColorValue"></span>

                </div>

            </div>


            <!-- LINK -->

            <div class="form-group">

                <label for="why_item_link">

                    Item Link

                </label>

                <input
                    type="text"
                    id="why_item_link"
                    name="link"
                    maxlength="500"
                    value="<?= whyEscape($itemForm['link']) ?>"
                    placeholder="#contact"
                >

                <small class="form-help">

                    Example: #products, #services or #contact

                </small>

            </div>


            <!-- DISPLAY ORDER -->

            <div class="form-group">

                <label for="why_display_order">

                    Display Order

                </label>

                <input
                    type="number"
                    id="why_display_order"
                    name="display_order"
                    min="0"
                    max="2147483647"
                    value="<?= whyEscape($itemForm['display_order']) ?>"
                    required
                >

                <small class="form-help">

                    Lower numbers appear first.

                </small>

            </div>


            <!-- ACTIVE STATUS -->

            <div class="form-group full-width">

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= (int) $itemForm['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    <span>Active Item</span>

                </label>

            </div>


            <!-- LIVE PREVIEW -->

            <div class="form-group full-width">

                <label>Live Item Preview</label>

                <div class="why-item-preview">

                    <div
                        id="whyPreviewIcon"
                        class="why-preview-icon"
                    ></div>

                    <div class="why-preview-content">

                        <h3 id="whyPreviewTitle">

                            Item Title

                        </h3>

                        <p id="whyPreviewDescription">

                            Item description

                        </p>

                        <small id="whyPreviewLink"></small>

                    </div>

                </div>

            </div>

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= $isEditing
                    ? 'Update Item'
                    : 'Save Item' ?>

            </button>

            <a
                href="<?= whyEscape($pageUrl) ?>#why-item-form"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

    </form>

</section>


<!-- ==========================================
     ICON SUGGESTIONS
=========================================== -->

<datalist id="whyIconNames">

    <?php foreach ($iconNames as $iconName): ?>

        <option value="<?= whyEscape($iconName) ?>">

    <?php endforeach; ?>

</datalist>


<!-- ==========================================
     JAVASCRIPT
=========================================== -->

<script>

    const whyIcons = {

        Laptop:
            '<rect x="4" y="3" width="16" height="13" rx="2"/><path d="M2 20h20l-2-4H4z"/>',

        Monitor:
            '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4M8 21h8"/>',

        ShieldCheck:
            '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',

        Headphones:
            '<path d="M3 14v-3a9 9 0 0 1 18 0v3"/><rect x="3" y="12" width="4" height="8" rx="2"/><rect x="17" y="12" width="4" height="8" rx="2"/>',

        Zap:
            '<path d="m13 2-9 12h7l-1 8 10-12h-7z"/>',

        CheckCircle:
            '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        BadgeCheck:
            '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        Award:
            '<circle cx="12" cy="8" r="6"/><path d="m8 13-2 9 6-3 6 3-2-9"/>',

        Clock:
            '<circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/>',

        Wrench:
            '<path d="M14 6a6 6 0 0 0-8 8l-4 4a2 2 0 0 0 3 3l5-5a6 6 0 0 0 8-8l-4 4-4-4z"/>',

        Settings:
            '<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="7"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2"/>',

        Package:
            '<path d="m12 2 10 5-10 5L2 7zM2 7v10l10 5 10-5V7M12 12v10"/>',

        Cpu:
            '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/>',

        Wifi:
            '<path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M8 16a6 6 0 0 1 8 0"/><circle cx="12" cy="20" r="1"/>',

        Truck:
            '<rect x="2" y="4" width="13" height="13" rx="1"/><path d="M15 8h4l3 4v5h-7"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',

        Users:
            '<circle cx="9" cy="7" r="4"/><path d="M2 21v-3a7 7 0 0 1 14 0v3M17 3a4 4 0 0 1 0 8M22 21v-3a6 6 0 0 0-4-6"/>',

        HeartHandshake:
            '<path d="M20 8a5 5 0 0 0-8-3 5 5 0 0 0-8 3c0 4 8 11 8 11s8-7 8-11z"/><path d="m8 10 4 4 4-4"/>',

        MessageCircle:
            '<path d="M21 11a9 9 0 0 1-9 9 10 10 0 0 1-4-1l-5 2 2-5a9 9 0 1 1 16-5z"/>',

        Star:
            '<path d="m12 2 3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/>',

        ShoppingCart:
            '<path d="M2 3h3l3 13h11l3-10H6"/><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/>'

    };


    function renderWhyIcon(element, name) {

        const icon = Object.hasOwn(whyIcons, name)
            ? whyIcons[name]
            : whyIcons.CheckCircle;

        element.innerHTML =
            '<svg xmlns="http://www.w3.org/2000/svg" '
            + 'width="26" height="26" '
            + 'viewBox="0 0 24 24" fill="none" '
            + 'stroke="currentColor" stroke-width="1.8" '
            + 'stroke-linecap="round" '
            + 'stroke-linejoin="round">'
            + icon
            + '</svg>';

    }


    document.querySelectorAll(
        '[data-why-icon]'
    ).forEach(function (element) {

        renderWhyIcon(
            element,
            element.dataset.whyIcon
        );

    });


    // ======================================
    // IMAGE PREVIEW
    // ======================================

    const whyImageInput =
        document.getElementById('why_image');

    const whyImagePreview =
        document.getElementById('whyImagePreview');

    const whyImagePlaceholder =
        document.getElementById('whyImagePlaceholder');

    const originalWhyImage =
        whyImagePreview.getAttribute('src');

    let whyPreviewUrl = null;


    function showWhyImage(url) {

        if (url) {

            whyImagePreview.src = url;

            whyImagePreview.hidden = false;

            whyImagePlaceholder.hidden = true;

        } else {

            whyImagePreview.removeAttribute('src');

            whyImagePreview.hidden = true;

            whyImagePlaceholder.hidden = false;

        }

    }


    whyImageInput.addEventListener(
        'change',
        function () {

            if (whyPreviewUrl) {

                URL.revokeObjectURL(whyPreviewUrl);

                whyPreviewUrl = null;

            }

            const file = this.files[0];

            if (!file) {

                showWhyImage(originalWhyImage);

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

                showWhyImage(originalWhyImage);

                return;

            }

            whyPreviewUrl =
                URL.createObjectURL(file);

            showWhyImage(whyPreviewUrl);

        }
    );


    // ======================================
    // LIVE ITEM PREVIEW
    // ======================================

    const whyTitle =
        document.getElementById('why_item_title');

    const whyDescription =
        document.getElementById('why_item_description');

    const whyIcon =
        document.getElementById('why_item_icon');

    const whyIconColor =
        document.getElementById('why_icon_color');

    const whyBackgroundColor =
        document.getElementById('why_background_color');

    const whyLink =
        document.getElementById('why_item_link');


    function updateWhyPreview() {

        const previewIcon =
            document.getElementById('whyPreviewIcon');

        renderWhyIcon(
            previewIcon,
            whyIcon.value.trim()
        );

        previewIcon.style.color =
            whyIconColor.value;

        previewIcon.style.backgroundColor =
            whyBackgroundColor.value;


        document.getElementById(
            'whyPreviewTitle'
        ).textContent =
            whyTitle.value.trim()
            || 'Item Title';


        document.getElementById(
            'whyPreviewDescription'
        ).textContent =
            whyDescription.value.trim()
            || 'Item description';


        document.getElementById(
            'whyPreviewLink'
        ).textContent =
            whyLink.value.trim()
                ? 'Link: ' + whyLink.value.trim()
                : 'No link';


        document.getElementById(
            'whyIconColorValue'
        ).textContent =
            whyIconColor.value;


        document.getElementById(
            'whyBackgroundColorValue'
        ).textContent =
            whyBackgroundColor.value;

    }


    [

        whyTitle,

        whyDescription,

        whyIcon,

        whyIconColor,

        whyBackgroundColor,

        whyLink

    ].forEach(function (element) {

        element.addEventListener(
            'input',
            updateWhyPreview
        );

        element.addEventListener(
            'change',
            updateWhyPreview
        );

    });


    updateWhyPreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
