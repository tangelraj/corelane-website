
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Computer Sales Management';
$pageUrl = '/admin/pages/computer-sales.php';

$error = '';
$success = '';


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function salesEscape($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function salesPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function salesRedirect(string $message): void
{
    $_SESSION['computer_sales_success'] = $message;

    header('Location: /admin/pages/computer-sales.php');

    exit;
}


function validSalesColor(string $color): bool
{
    return preg_match(
        '/^#[0-9a-fA-F]{6}$/D',
        $color
    ) === 1;
}


function validSalesIcon(string $icon): bool
{
    return $icon === ''
        || preg_match(
            '/^[A-Za-z][A-Za-z0-9]{0,99}$/D',
            $icon
        ) === 1;
}


function validSalesLink(string $link): bool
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
     FROM featured_section
     WHERE id = 1
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);


if (!$section) {

    http_response_code(500);

    exit('Computer Sales section was not found.');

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

    'display_order' => 0,

    'is_active' => 1

];


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['computer_sales_success'])) {

    $success = $_SESSION['computer_sales_success'];

    unset($_SESSION['computer_sales_success']);

}


// ==========================================
// HANDLE POST REQUESTS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken(salesPost('csrf_token'))) {

        $error = 'Invalid request. Please try again.';

    } else {

        $action = salesPost('action');

        $id = (int) salesPost('id');


        // ==================================
        // SAVE MAIN SECTION
        // ==================================

        if ($action === 'save_section') {

            $fields = [

                'badge_text' => 150,

                'title' => 255,

                'highlighted_title' => 255,

                'button_text' => 100,

                'button_link' => 500

            ];

            $data = [];

            foreach ($fields as $field => $limit) {

                $value = salesPost($field);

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
                salesPost('description');

            $data['is_active'] =
                isset($_POST['is_active']) ? 1 : 0;

            $existingImage = $section['image'];

            $section = array_merge($section, $data);


            // VALIDATION

            if ($error === '') {

                if ($data['title'] === '') {

                    $error = 'Section title is required.';

                } elseif (
                    strlen($data['description']) > 65535
                ) {

                    $error = 'Description is too long.';

                } elseif (
                    !validSalesLink($data['button_link'])
                ) {

                    $error = 'Enter a valid button link.';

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

                    if ($image !== $existingImage) {

                        $newImage = $image;

                    }

                    $data['image'] = $image;

                    $statement = $db->prepare(
                        "UPDATE featured_section
                         SET
                            badge_text = :badge_text,
                            title = :title,
                            highlighted_title = :highlighted_title,
                            description = :description,
                            image = :image,
                            button_text = :button_text,
                            button_link = :button_link,
                            is_active = :is_active
                         WHERE id = 1"
                    );

                    $statement->execute($data);

                    salesRedirect(
                        'Computer Sales section updated successfully.'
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
        // ADD / EDIT COMPUTER SALES ITEM
        // ==================================

        elseif ($action === 'save_item') {

            $title = salesPost('title');

            $description = salesPost('description');

            $icon = salesPost('icon');

            $iconColor = salesPost('icon_color');

            $backgroundColor =
                salesPost('background_color');

            $displayOrder = filter_var(
                salesPost('display_order'),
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

                'id' => $id,

                'title' => $title,

                'description' => $description,

                'icon' => $icon,

                'icon_color' => $iconColor,

                'background_color' => $backgroundColor,

                'display_order' =>
                    salesPost('display_order'),

                'is_active' => $isActive

            ];


            // VALIDATION

            if ($title === '') {

                $error = 'Item title is required.';

            } elseif (mb_strlen($title) > 200) {

                $error = 'Item title is too long.';

            } elseif (strlen($description) > 65535) {

                $error = 'Description is too long.';

            } elseif (!validSalesIcon($icon)) {

                $error = 'Enter a valid icon name.';

            } elseif (!validSalesColor($iconColor)) {

                $error = 'Invalid icon color.';

            } elseif (!validSalesColor($backgroundColor)) {

                $error = 'Invalid background color.';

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

                        'display_order' => $displayOrder,

                        'is_active' => $isActive

                    ];


                    // EDIT EXISTING ITEM

                    if ($id > 0) {

                        $statement = $db->prepare(
                            "SELECT id
                             FROM featured_items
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
                            "UPDATE featured_items
                             SET
                                title = :title,
                                description = :description,
                                icon = :icon,
                                icon_color = :icon_color,
                                background_color = :background_color,
                                display_order = :display_order,
                                is_active = :is_active
                             WHERE id = :id"
                        );

                        $data['id'] = $id;

                        $statement->execute($data);

                        salesRedirect(
                            'Computer Sales item updated successfully.'
                        );

                    } else {

                        // ADD NEW ITEM

                        $statement = $db->prepare(
                            "INSERT INTO featured_items (
                                title,
                                description,
                                icon,
                                icon_color,
                                background_color,
                                display_order,
                                is_active
                             ) VALUES (
                                :title,
                                :description,
                                :icon,
                                :icon_color,
                                :background_color,
                                :display_order,
                                :is_active
                             )"
                        );

                        $statement->execute($data);

                        salesRedirect(
                            'Computer Sales item added successfully.'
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

            if ($id <= 0) {

                $error = 'Invalid item ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "DELETE FROM featured_items
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if ($statement->rowCount() === 0) {

                        $error = 'Item not found.';

                    } else {

                        salesRedirect(
                            'Computer Sales item deleted successfully.'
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

            if ($id <= 0) {

                $error = 'Invalid item ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "UPDATE featured_items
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

                        salesRedirect(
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

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $statement = $db->prepare(
            "SELECT *
             FROM featured_items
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

    }

}


// ==========================================
// GET ALL ITEMS
// ==========================================

$items = $db->query(
    "SELECT *
     FROM featured_items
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
// AVAILABLE ICONS
// ==========================================

$iconNames = [

    'Laptop',

    'Monitor',

    'MonitorCheck',

    'Computer',

    'Cpu',

    'HardDrive',

    'Keyboard',

    'Mouse',

    'Printer',

    'Wifi',

    'Server',

    'Tablet',

    'Smartphone',

    'Headphones',

    'Package',

    'ShieldCheck',

    'CheckCircle',

    'Settings',

    'Wrench'

];


// ==========================================
// ADMIN HEADER
// ==========================================

require __DIR__ . '/../includes/header.php';

?>


<div class="page-heading">

    <div>

        <h1>Computer Sales Management</h1>

        <p>
            Manage computer sales content,
            images, buttons and featured items.
        </p>

    </div>

    <a
        href="<?= salesEscape($pageUrl) ?>#sales-item-form"
        class="primary-button"
    >

        + Add Item

    </a>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= salesEscape($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= salesEscape($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     STATISTICS
=========================================== -->

<div class="sales-admin-stats">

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

    <h2>Computer Sales Section Content</h2>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= salesEscape($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= salesEscape(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save_section"
        >

        <h3 class="sales-form-heading">

            Main Content

        </h3>

        <div class="form-grid">

            <div class="form-group full-width">

                <label for="sales_badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="sales_badge_text"
                    name="badge_text"
                    maxlength="150"
                    value="<?= salesEscape($section['badge_text']) ?>"
                >

            </div>


            <div class="form-group">

                <label for="sales_title">

                    Main Title *

                </label>

                <input
                    type="text"
                    id="sales_title"
                    name="title"
                    maxlength="255"
                    value="<?= salesEscape($section['title']) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="sales_highlighted_title">

                    Highlighted Title

                </label>

                <input
                    type="text"
                    id="sales_highlighted_title"
                    name="highlighted_title"
                    maxlength="255"
                    value="<?= salesEscape($section['highlighted_title']) ?>"
                >

            </div>


            <div class="form-group full-width">

                <label for="sales_description">

                    Description

                </label>

                <textarea
                    id="sales_description"
                    name="description"
                    rows="6"
                ><?= salesEscape($section['description']) ?></textarea>

            </div>


            <!-- IMAGE UPLOAD -->

            <div class="form-group full-width">

                <label for="sales_image">

                    Computer Sales Image

                </label>

                <div class="sales-image-preview">

                    <img
                        id="salesImagePreview"
                        alt="Computer Sales image preview"
                        <?php if (!empty($section['image'])): ?>
                            src="<?= salesEscape($section['image']) ?>"
                        <?php else: ?>
                            hidden
                        <?php endif; ?>
                    >

                    <div
                        id="salesImagePlaceholder"
                        class="sales-image-placeholder"
                        <?= !empty($section['image'])
                            ? 'hidden'
                            : '' ?>
                    >

                        <span>&#128187;</span>

                        <p>No section image selected</p>

                    </div>

                </div>

                <input
                    type="file"
                    id="sales_image"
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
                        <?= salesEscape($section['image']) ?>

                    </small>

                <?php endif; ?>

            </div>

        </div>


        <!-- BUTTON SETTINGS -->

        <h3 class="sales-form-heading">

            Button Settings

        </h3>

        <div class="form-grid">

            <div class="form-group">

                <label for="sales_button_text">

                    Button Text

                </label>

                <input
                    type="text"
                    id="sales_button_text"
                    name="button_text"
                    maxlength="100"
                    value="<?= salesEscape($section['button_text']) ?>"
                >

            </div>


            <div class="form-group">

                <label for="sales_button_link">

                    Button Link

                </label>

                <input
                    type="text"
                    id="sales_button_link"
                    name="button_link"
                    maxlength="500"
                    value="<?= salesEscape($section['button_link']) ?>"
                    placeholder="#contact"
                >

                <small class="form-help">

                    Example: #contact or #products

                </small>

            </div>

        </div>


        <!-- SECTION VISIBILITY -->

        <h3 class="sales-form-heading">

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

                <span>Show Computer Sales Section</span>

            </label>

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                Save Computer Sales Section

            </button>

            <a
                href="<?= salesEscape($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>


        <p class="last-updated">

            Last updated:
            <?= salesEscape($section['updated_at']) ?>

        </p>

    </form>

</section>


<!-- ==========================================
     EXISTING COMPUTER SALES ITEMS
=========================================== -->

<section class="cms-card">

    <div class="sales-section-heading">

        <h2>Existing Computer Sales Items</h2>

        <span class="category-total-label">

            <?= $totalItems ?> Items

        </span>

    </div>


    <div class="table-wrapper">

        <table class="admin-table sales-items-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Icon</th>

                    <th>Item</th>

                    <th>Colors</th>

                    <th>Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($items)): ?>

                    <tr>

                        <td colspan="7">

                            <div class="category-empty-state">

                                <h3>No items found</h3>

                                <p>Add a new item below.</p>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($items as $item): ?>

                    <?php

                    $itemIconColor = validSalesColor(
                        (string) $item['icon_color']
                    )
                        ? $item['icon_color']
                        : '#68188b';

                    $itemBackgroundColor = validSalesColor(
                        (string) $item['background_color']
                    )
                        ? $item['background_color']
                        : '#f1e4f8';

                    ?>

                    <tr>

                        <td><?= (int) $item['id'] ?></td>


                        <td>

                            <div
                                class="sales-table-icon"
                                style="
                                    color: <?= salesEscape($itemIconColor) ?>;
                                    background-color: <?= salesEscape($itemBackgroundColor) ?>;
                                "
                                data-sales-icon="<?= salesEscape($item['icon']) ?>"
                            ></div>

                            <small class="sales-icon-name">

                                <?= salesEscape($item['icon']) ?>

                            </small>

                        </td>


                        <td>

                            <strong>

                                <?= salesEscape($item['title']) ?>

                            </strong>

                            <p class="sales-item-description">

                                <?= salesEscape(
                                    mb_strimwidth(
                                        (string) $item['description'],
                                        0,
                                        120,
                                        '...'
                                    )
                                ) ?>

                            </p>

                        </td>


                        <td>

                            <div class="sales-table-colors">

                                <div class="sales-color-item">

                                    <span
                                        class="sales-color-swatch"
                                        style="background: <?= salesEscape($itemIconColor) ?>"
                                    ></span>

                                    <?= salesEscape($itemIconColor) ?>

                                </div>

                                <div class="sales-color-item">

                                    <span
                                        class="sales-color-swatch"
                                        style="background: <?= salesEscape($itemBackgroundColor) ?>"
                                    ></span>

                                    <?= salesEscape($itemBackgroundColor) ?>

                                </div>

                            </div>

                        </td>


                        <td>

                            <?= (int) $item['display_order'] ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <form
                                method="POST"
                                action="<?= salesEscape($pageUrl) ?>"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= salesEscape(csrfToken()) ?>"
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
                                    href="<?= salesEscape($pageUrl) ?>?edit=<?= (int) $item['id'] ?>#sales-item-form"
                                    class="edit-button"
                                >

                                    Edit

                                </a>

                                <form
                                    method="POST"
                                    action="<?= salesEscape($pageUrl) ?>"
                                    onsubmit="return confirm('Are you sure you want to delete this item?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= salesEscape(csrfToken()) ?>"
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

<section class="cms-card" id="sales-item-form">

    <h2>

        <?= $isEditing
            ? 'Edit Computer Sales Item'
            : 'Add New Computer Sales Item' ?>

    </h2>

    <form
        method="POST"
        action="<?= salesEscape($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= salesEscape(csrfToken()) ?>"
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

                <label for="sales_item_title">

                    Item Title *

                </label>

                <input
                    type="text"
                    id="sales_item_title"
                    name="title"
                    maxlength="200"
                    value="<?= salesEscape($itemForm['title']) ?>"
                    placeholder="Example: Laptops"
                    required
                >

            </div>


            <!-- ICON -->

            <div class="form-group">

                <label for="sales_item_icon">

                    Icon Name

                </label>

                <input
                    type="text"
                    id="sales_item_icon"
                    name="icon"
                    list="salesIconNames"
                    maxlength="100"
                    value="<?= salesEscape($itemForm['icon']) ?>"
                >

                <small class="form-help">

                    Enter a supported Lucide icon name.

                </small>

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group full-width">

                <label for="sales_item_description">

                    Description

                </label>

                <textarea
                    id="sales_item_description"
                    name="description"
                    rows="4"
                ><?= salesEscape($itemForm['description']) ?></textarea>

            </div>


            <!-- ICON COLOR -->

            <div class="form-group">

                <label for="sales_icon_color">

                    Icon Color

                </label>

                <div class="sales-color-control">

                    <input
                        type="color"
                        id="sales_icon_color"
                        name="icon_color"
                        value="<?= salesEscape(
                            validSalesColor(
                                (string) $itemForm['icon_color']
                            )
                                ? $itemForm['icon_color']
                                : '#68188b'
                        ) ?>"
                    >

                    <span id="salesIconColorValue"></span>

                </div>

            </div>


            <!-- BACKGROUND COLOR -->

            <div class="form-group">

                <label for="sales_background_color">

                    Icon Background Color

                </label>

                <div class="sales-color-control">

                    <input
                        type="color"
                        id="sales_background_color"
                        name="background_color"
                        value="<?= salesEscape(
                            validSalesColor(
                                (string) $itemForm['background_color']
                            )
                                ? $itemForm['background_color']
                                : '#f1e4f8'
                        ) ?>"
                    >

                    <span id="salesBackgroundColorValue"></span>

                </div>

            </div>


            <!-- DISPLAY ORDER -->

            <div class="form-group">

                <label for="sales_display_order">

                    Display Order

                </label>

                <input
                    type="number"
                    id="sales_display_order"
                    name="display_order"
                    min="0"
                    max="2147483647"
                    value="<?= salesEscape($itemForm['display_order']) ?>"
                    required
                >

                <small class="form-help">

                    Lower numbers appear first.

                </small>

            </div>


            <!-- STATUS -->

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

                <div class="sales-item-preview">

                    <div
                        id="salesPreviewIcon"
                        class="sales-preview-icon"
                    ></div>

                    <div class="sales-preview-content">

                        <h3 id="salesPreviewTitle">

                            Item Title

                        </h3>

                        <p id="salesPreviewDescription">

                            Item description

                        </p>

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
                href="<?= salesEscape($pageUrl) ?>#sales-item-form"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

    </form>

</section>


<!-- ICON SUGGESTIONS -->

<datalist id="salesIconNames">

    <?php foreach ($iconNames as $iconName): ?>

        <option value="<?= salesEscape($iconName) ?>">

    <?php endforeach; ?>

</datalist>


<!-- ==========================================
     JAVASCRIPT
=========================================== -->

<script>

    const salesIcons = {

        Laptop:
            '<rect x="4" y="3" width="16" height="13" rx="2"/><path d="M2 20h20l-2-4H4z"/>',

        Monitor:
            '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4M8 21h8"/>',

        MonitorCheck:
            '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4M8 21h8m-7-11 2 2 4-4"/>',

        Computer:
            '<rect x="2" y="3" width="13" height="12" rx="2"/><path d="M8 15v5M5 20h6"/><rect x="17" y="3" width="5" height="17" rx="1"/>',

        Cpu:
            '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/>',

        HardDrive:
            '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 13h20M6 16h1M10 16h1"/>',

        Keyboard:
            '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M6 9h1M11 9h1M16 9h1M6 13h1M11 13h1M16 13h1M8 16h8"/>',

        Mouse:
            '<rect x="6" y="2" width="12" height="20" rx="6"/><path d="M12 2v7"/>',

        Printer:
            '<path d="M6 8V2h12v6M6 17H3V8h18v9h-3"/><rect x="6" y="14" width="12" height="8"/>',

        Wifi:
            '<path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M8 16a6 6 0 0 1 8 0"/><circle cx="12" cy="20" r="1"/>',

        Server:
            '<rect x="3" y="3" width="18" height="8" rx="2"/><rect x="3" y="13" width="18" height="8" rx="2"/><path d="M7 7h1M7 17h1"/>',

        Tablet:
            '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M11 18h2"/>',

        Smartphone:
            '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/>',

        Headphones:
            '<path d="M3 14v-3a9 9 0 0 1 18 0v3"/><rect x="3" y="12" width="4" height="8" rx="2"/><rect x="17" y="12" width="4" height="8" rx="2"/>',

        Package:
            '<path d="m12 2 10 5-10 5L2 7zM2 7v10l10 5 10-5V7M12 12v10"/>',

        ShieldCheck:
            '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',

        CheckCircle:
            '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        Settings:
            '<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="7"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2"/>',

        Wrench:
            '<path d="M14 6a6 6 0 0 0-8 8l-4 4a2 2 0 0 0 3 3l5-5a6 6 0 0 0 8-8l-4 4-4-4z"/>'

    };


    function renderSalesIcon(element, name) {

        const icon = Object.hasOwn(salesIcons, name)
            ? salesIcons[name]
            : salesIcons.CheckCircle;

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
        '[data-sales-icon]'
    ).forEach(function (element) {

        renderSalesIcon(
            element,
            element.dataset.salesIcon
        );

    });


    // ======================================
    // IMAGE PREVIEW
    // ======================================

    const salesImageInput =
        document.getElementById('sales_image');

    const salesImagePreview =
        document.getElementById('salesImagePreview');

    const salesImagePlaceholder =
        document.getElementById('salesImagePlaceholder');

    const originalSalesImage =
        salesImagePreview.getAttribute('src');

    let salesPreviewUrl = null;


    function showSalesImage(url) {

        if (url) {

            salesImagePreview.src = url;

            salesImagePreview.hidden = false;

            salesImagePlaceholder.hidden = true;

        } else {

            salesImagePreview.removeAttribute('src');

            salesImagePreview.hidden = true;

            salesImagePlaceholder.hidden = false;

        }

    }


    salesImageInput.addEventListener(
        'change',
        function () {

            if (salesPreviewUrl) {

                URL.revokeObjectURL(salesPreviewUrl);

                salesPreviewUrl = null;

            }

            const file = this.files[0];

            if (!file) {

                showSalesImage(originalSalesImage);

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

                showSalesImage(originalSalesImage);

                return;

            }

            salesPreviewUrl =
                URL.createObjectURL(file);

            showSalesImage(salesPreviewUrl);

        }
    );


    // ======================================
    // LIVE ITEM PREVIEW
    // ======================================

    const salesTitle =
        document.getElementById('sales_item_title');

    const salesDescription =
        document.getElementById('sales_item_description');

    const salesIcon =
        document.getElementById('sales_item_icon');

    const salesIconColor =
        document.getElementById('sales_icon_color');

    const salesBackgroundColor =
        document.getElementById('sales_background_color');


    function updateSalesPreview() {

        const previewIcon =
            document.getElementById('salesPreviewIcon');

        renderSalesIcon(
            previewIcon,
            salesIcon.value.trim()
        );

        previewIcon.style.color =
            salesIconColor.value;

        previewIcon.style.backgroundColor =
            salesBackgroundColor.value;


        document.getElementById(
            'salesPreviewTitle'
        ).textContent =
            salesTitle.value.trim()
            || 'Item Title';


        document.getElementById(
            'salesPreviewDescription'
        ).textContent =
            salesDescription.value.trim()
            || 'Item description';


        document.getElementById(
            'salesIconColorValue'
        ).textContent =
            salesIconColor.value;


        document.getElementById(
            'salesBackgroundColorValue'
        ).textContent =
            salesBackgroundColor.value;

    }


    [

        salesTitle,

        salesDescription,

        salesIcon,

        salesIconColor,

        salesBackgroundColor

    ].forEach(function (element) {

        element.addEventListener(
            'input',
            updateSalesPreview
        );

        element.addEventListener(
            'change',
            updateSalesPreview
        );

    });


    updateSalesPreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
