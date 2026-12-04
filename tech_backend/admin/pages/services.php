
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Services Management';

$pageUrl = '/admin/pages/services.php';

$error = '';
$success = '';


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function serviceValue($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function validServiceColor(string $color): bool
{
    return preg_match(
        '/^#[0-9a-fA-F]{6}$/D',
        $color
    ) === 1;
}


function safeServiceColor(
    $color,
    string $default
): string {

    $color = (string) $color;

    return validServiceColor($color)
        ? $color
        : $default;

}


function validServiceLink(string $link): bool
{
    if ($link === '') {
        return true;
    }

    if (
        preg_match('/[\x00-\x20\x7F]/', $link) ||
        str_contains($link, '\\')
    ) {
        return false;
    }

    if (str_starts_with($link, '#')) {
        return true;
    }

    if (
        str_starts_with($link, '/') &&
        !str_starts_with($link, '//')
    ) {
        return true;
    }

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


function servicePost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function serviceRedirect(string $message): void
{
    $_SESSION['services_success'] = $message;

    header('Location: /admin/pages/services.php');

    exit;
}


// ==========================================
// GET SERVICES SECTION SETTINGS
// ==========================================

$statement = $db->prepare(
    "SELECT *
     FROM services_section
     WHERE id = :id
     LIMIT 1"
);

$statement->execute([
    'id' => 1
]);

$section = $statement->fetch(PDO::FETCH_ASSOC);

if (!$section) {

    http_response_code(404);

    exit('Services section record not found.');

}


// ==========================================
// DEFAULT SERVICE FORM
// ==========================================

$formData = [

    'id' => 0,

    'title' => '',

    'description' => '',

    'icon' => 'Wrench',

    'icon_color' => '#df8437',

    'background_color' => '#fbefe3',

    'display_order' => 0,

    'is_active' => 1

];


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['services_success'])) {

    $success = $_SESSION['services_success'];

    unset($_SESSION['services_success']);

}


// ==========================================
// HANDLE POST REQUESTS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please try again.';

    } else {

        $action = servicePost('action');

        $id = (int) servicePost('id');


        // ==================================
        // SAVE SERVICES SECTION SETTINGS
        // ==================================

        if ($action === 'save_section') {

            $fields = [

                'badge_text' => 150,

                'title' => 255,

                'highlighted_title' => 255,

                'description' => 0,

                'button_text' => 100,

                'button_link' => 500

            ];

            $data = [];

            foreach ($fields as $field => $limit) {

                $value = servicePost($field);

                $data[$field] = $value;

                if (
                    $limit > 0 &&
                    mb_strlen($value) > $limit
                ) {

                    $error =
                        ucwords(
                            str_replace('_', ' ', $field)
                        )
                        . ' must not exceed '
                        . $limit
                        . ' characters.';

                }

            }

            $data['is_active'] =
                isset($_POST['is_active']) ? 1 : 0;


            // VALIDATION

            if ($error === '') {

                if ($data['title'] === '') {

                    $error = 'Section heading is required.';

                } elseif (
                    strlen($data['description']) > 65535
                ) {

                    $error = 'Section description is too long.';

                } elseif (
                    !validServiceLink($data['button_link'])
                ) {

                    $error = 'Invalid section button link.';

                }

            }


            // SAVE SECTION

            if ($error === '') {

                $newImage = null;

                try {

                    $backgroundImage = uploadSettingsImage(
                        'background_image',
                        $section['background_image']
                    );

                    if (
                        $backgroundImage !==
                        $section['background_image']
                    ) {

                        $newImage = $backgroundImage;

                    }

                    $data['background_image'] =
                        $backgroundImage;

                    $data['id'] = 1;

                    $update = $db->prepare(
                        "UPDATE services_section
                         SET
                            badge_text = :badge_text,
                            title = :title,
                            highlighted_title = :highlighted_title,
                            description = :description,
                            background_image = :background_image,
                            button_text = :button_text,
                            button_link = :button_link,
                            is_active = :is_active
                         WHERE id = :id"
                    );

                    $update->execute($data);

                    serviceRedirect(
                        'Services section updated successfully.'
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
                        : 'Unable to update services section.';

                }

            }


            // PRESERVE FORM VALUES

            if ($error !== '') {

                foreach ($fields as $field => $limit) {

                    $section[$field] =
                        servicePost($field);

                }

                $section['is_active'] =
                    $data['is_active'];

            }

        }


        // ==================================
        // ADD OR UPDATE SERVICE
        // ==================================

        elseif ($action === 'save_service') {

            $title = servicePost('title');

            $description = servicePost('description');

            $icon = servicePost('icon');

            $iconColor = servicePost('icon_color');

            $backgroundColor =
                servicePost('background_color');

            $displayOrder = filter_var(
                servicePost('display_order'),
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


            // PRESERVE SUBMITTED VALUES

            $formData = [

                'id' => $id,

                'title' => $title,

                'description' => $description,

                'icon' => $icon,

                'icon_color' => $iconColor,

                'background_color' => $backgroundColor,

                'display_order' =>
                    servicePost('display_order'),

                'is_active' => $isActive

            ];


            // VALIDATION

            if ($title === '') {

                $error = 'Service title is required.';

            } elseif (mb_strlen($title) > 200) {

                $error = 'Title must not exceed 200 characters.';

            } elseif (strlen($description) > 65535) {

                $error = 'Description is too long.';

            } elseif (
                mb_strlen($icon) > 100 ||
                (
                    $icon !== '' &&
                    !preg_match(
                        '/^[A-Za-z][A-Za-z0-9]*$/D',
                        $icon
                    )
                )
            ) {

                $error = 'Enter a valid icon name.';

            } elseif (!validServiceColor($iconColor)) {

                $error = 'Select a valid icon color.';

            } elseif (
                !validServiceColor($backgroundColor)
            ) {

                $error = 'Select a valid background color.';

            } elseif ($displayOrder === false) {

                $error = 'Enter a valid display order.';

            } else {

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


                    // UPDATE EXISTING SERVICE

                    if ($id > 0) {

                        $check = $db->prepare(
                            "SELECT id
                             FROM services
                             WHERE id = :id"
                        );

                        $check->execute([
                            'id' => $id
                        ]);

                        if (!$check->fetchColumn()) {

                            throw new RuntimeException(
                                'Service not found.'
                            );

                        }

                        $statement = $db->prepare(
                            "UPDATE services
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

                        serviceRedirect(
                            'Service updated successfully.'
                        );

                    } else {

                        // INSERT NEW SERVICE

                        $statement = $db->prepare(
                            "INSERT INTO services (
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

                        serviceRedirect(
                            'Service added successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error = 'Unable to save service.';

                }

            }

        }


        // ==================================
        // DELETE SERVICE
        // ==================================

        elseif ($action === 'delete') {

            if ($id <= 0) {

                $error = 'Invalid service ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "DELETE FROM services
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if ($statement->rowCount() === 0) {

                        $error = 'Service not found.';

                    } else {

                        serviceRedirect(
                            'Service deleted successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error = 'Unable to delete service.';

                }

            }

        }


        // ==================================
        // TOGGLE SERVICE STATUS
        // ==================================

        elseif ($action === 'toggle') {

            if ($id <= 0) {

                $error = 'Invalid service ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "UPDATE services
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

                        $error = 'Service not found.';

                    } else {

                        serviceRedirect(
                            'Service status updated successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error = 'Unable to update service status.';

                }

            }

        } else {

            $error = 'Invalid action.';

        }

    }

}


// ==========================================
// GET SERVICE FOR EDITING
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    isset($_GET['edit'])
) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $statement = $db->prepare(
            "SELECT *
             FROM services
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

            $error = 'Service not found.';

        }

    }

}


// ==========================================
// GET ALL SERVICES
// ==========================================

$statement = $db->query(
    "SELECT *
     FROM services
     ORDER BY display_order ASC, id ASC"
);

$services = $statement->fetchAll(
    PDO::FETCH_ASSOC
);


// ==========================================
// STATISTICS
// ==========================================

$totalServices = count($services);

$activeServices = 0;

foreach ($services as $service) {

    if ((int) $service['is_active'] === 1) {

        $activeServices++;

    }

}

$inactiveServices =
    $totalServices - $activeServices;

$isEditing = (int) $formData['id'] > 0;

$currentIconColor = safeServiceColor(
    $formData['icon_color'],
    '#df8437'
);

$currentBackgroundColor = safeServiceColor(
    $formData['background_color'],
    '#fbefe3'
);


// ==========================================
// ADMIN HEADER
// ==========================================

require __DIR__ . '/../includes/header.php';

?>


<!-- PAGE HEADING -->

<div class="page-heading">

    <div>

        <h1>Services Management</h1>

        <p>
            Manage services section settings
            and individual service cards.
        </p>

    </div>

    <a
        href="<?= serviceValue($pageUrl) ?>#service-form"
        class="primary-button"
    >

        + Add Service

    </a>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= serviceValue($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= serviceValue($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     SERVICES SECTION SETTINGS
=========================================== -->

<section class="cms-card" id="section-settings">

    <h2>Services Section Settings</h2>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= serviceValue($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= serviceValue(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save_section"
        >


        <div class="form-grid">

            <!-- BADGE TEXT -->

            <div class="form-group full-width">

                <label for="section_badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="section_badge_text"
                    name="badge_text"
                    value="<?= serviceValue($section['badge_text']) ?>"
                    maxlength="150"
                >

            </div>


            <!-- MAIN HEADING -->

            <div class="form-group">

                <label for="section_title">

                    Main Heading *

                </label>

                <input
                    type="text"
                    id="section_title"
                    name="title"
                    value="<?= serviceValue($section['title']) ?>"
                    maxlength="255"
                    required
                >

            </div>


            <!-- HIGHLIGHTED HEADING -->

            <div class="form-group">

                <label for="section_highlighted_title">

                    Highlighted Heading

                </label>

                <input
                    type="text"
                    id="section_highlighted_title"
                    name="highlighted_title"
                    value="<?= serviceValue($section['highlighted_title']) ?>"
                    maxlength="255"
                >

            </div>


            <!-- SECTION DESCRIPTION -->

            <div class="form-group full-width">

                <label for="section_description">

                    Section Description

                </label>

                <textarea
                    id="section_description"
                    name="description"
                    rows="5"
                ><?= serviceValue($section['description']) ?></textarea>

            </div>


            <!-- BACKGROUND IMAGE -->

            <div class="form-group full-width">

                <label for="section_background_image">

                    Background Image

                </label>

                <div class="services-image-preview">

                    <img
                        id="servicesImagePreview"
                        alt="Services background"
                        <?php if (!empty($section['background_image'])): ?>
                            src="<?= serviceValue($section['background_image']) ?>"
                        <?php else: ?>
                            hidden
                        <?php endif; ?>
                    >

                    <div
                        id="servicesImagePlaceholder"
                        class="services-image-placeholder"
                        <?= !empty($section['background_image'])
                            ? 'hidden'
                            : '' ?>
                    >

                        <span>&#128247;</span>

                        <p>No background image uploaded</p>

                    </div>

                </div>

                <input
                    type="file"
                    id="section_background_image"
                    name="background_image"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small class="form-help">

                    JPG, PNG or WEBP. Maximum 2 MB.

                </small>

                <small class="form-help">

                    Leave empty to retain the existing image.

                </small>

                <?php if (!empty($section['background_image'])): ?>

                    <small class="form-help">

                        Current image:

                        <?= serviceValue($section['background_image']) ?>

                    </small>

                <?php endif; ?>

            </div>


            <!-- BUTTON TEXT -->

            <div class="form-group">

                <label for="section_button_text">

                    Button Text

                </label>

                <input
                    type="text"
                    id="section_button_text"
                    name="button_text"
                    value="<?= serviceValue($section['button_text']) ?>"
                    maxlength="100"
                >

            </div>


            <!-- BUTTON LINK -->

            <div class="form-group">

                <label for="section_button_link">

                    Button Link

                </label>

                <input
                    type="text"
                    id="section_button_link"
                    name="button_link"
                    value="<?= serviceValue($section['button_link']) ?>"
                    maxlength="500"
                    placeholder="#contact"
                >

            </div>


            <!-- SECTION STATUS -->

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

                    <span>Services Section Active</span>

                </label>

            </div>

        </div>


        <!-- SAVE SECTION -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                Save Section Settings

            </button>

            <a
                href="<?= serviceValue($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

        <?php if (!empty($section['updated_at'])): ?>

            <p class="last-updated">

                Last updated:

                <?= serviceValue($section['updated_at']) ?>

            </p>

        <?php endif; ?>

    </form>

</section>


<!-- ==========================================
     SERVICE STATISTICS
=========================================== -->

<div class="navigation-stats">

    <div class="stat-card">

        <div class="stat-icon">&#9638;</div>

        <h3>Total Services</h3>

        <strong><?= $totalServices ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10003;</div>

        <h3>Active Services</h3>

        <strong><?= $activeServices ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10005;</div>

        <h3>Inactive Services</h3>

        <strong><?= $inactiveServices ?></strong>

    </div>

</div>


<!-- ==========================================
     EXISTING SERVICES TABLE
=========================================== -->

<section class="cms-card">

    <h2>Existing Services</h2>

    <div class="table-wrapper">

        <table class="admin-table services-admin-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Service</th>

                    <th>Icon</th>

                    <th>Colors</th>

                    <th>Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($services)): ?>

                    <tr>

                        <td
                            colspan="7"
                            class="empty-table"
                        >

                            No services found.

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($services as $item): ?>

                    <?php

                    $itemIconColor = safeServiceColor(
                        $item['icon_color'],
                        '#df8437'
                    );

                    $itemBackgroundColor = safeServiceColor(
                        $item['background_color'],
                        '#fbefe3'
                    );

                    ?>

                    <tr>

                        <td>

                            <?= (int) $item['id'] ?>

                        </td>


                        <!-- SERVICE CONTENT -->

                        <td>

                            <strong>

                                <?= serviceValue($item['title']) ?>

                            </strong>

                            <?php if (!empty($item['description'])): ?>

                                <p class="benefit-description">

                                    <?= serviceValue(
                                        mb_strimwidth(
                                            $item['description'],
                                            0,
                                            120,
                                            '...'
                                        )
                                    ) ?>

                                </p>

                            <?php endif; ?>

                        </td>


                        <!-- ICON -->

                        <td>

                            <div
                                class="service-table-icon"
                                style="
                                    color: <?= serviceValue($itemIconColor) ?>;
                                    background-color: <?= serviceValue($itemBackgroundColor) ?>;
                                "
                            >

                                <svg
                                    class="service-render-icon"
                                    data-icon="<?= serviceValue($item['icon']) ?>"
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="23"
                                    height="23"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                ></svg>

                            </div>

                            <small class="service-icon-label">

                                <?= serviceValue($item['icon']) ?>

                            </small>

                        </td>


                        <!-- COLORS -->

                        <td>

                            <div class="benefit-table-colors">

                                <div class="benefit-color-item">

                                    <span
                                        class="benefit-color-swatch"
                                        style="background-color: <?= serviceValue($itemIconColor) ?>;"
                                    ></span>

                                    <small>

                                        <?= serviceValue($itemIconColor) ?>

                                    </small>

                                </div>

                                <div class="benefit-color-item">

                                    <span
                                        class="benefit-color-swatch"
                                        style="background-color: <?= serviceValue($itemBackgroundColor) ?>;"
                                    ></span>

                                    <small>

                                        <?= serviceValue($itemBackgroundColor) ?>

                                    </small>

                                </div>

                            </div>

                        </td>


                        <!-- ORDER -->

                        <td>

                            <?= (int) $item['display_order'] ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <form
                                method="POST"
                                action="<?= serviceValue($pageUrl) ?>"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= serviceValue(csrfToken()) ?>"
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
                                    href="<?= serviceValue($pageUrl) ?>?edit=<?= (int) $item['id'] ?>#service-form"
                                    class="edit-button"
                                >

                                    Edit

                                </a>

                                <form
                                    method="POST"
                                    action="<?= serviceValue($pageUrl) ?>"
                                    onsubmit="return confirm('Are you sure you want to delete this service?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= serviceValue(csrfToken()) ?>"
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


<!-- ==========================================
     ADD / EDIT SERVICE FORM
=========================================== -->

<section class="cms-card" id="service-form">

    <h2>

        <?= $isEditing
            ? 'Edit Service'
            : 'Add New Service' ?>

    </h2>

    <form
        method="POST"
        action="<?= serviceValue($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= serviceValue(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save_service"
        >

        <input
            type="hidden"
            name="id"
            value="<?= (int) $formData['id'] ?>"
        >


        <div class="form-grid">

            <!-- SERVICE TITLE -->

            <div class="form-group">

                <label for="service_title">

                    Service Title *

                </label>

                <input
                    type="text"
                    id="service_title"
                    name="title"
                    value="<?= serviceValue($formData['title']) ?>"
                    maxlength="200"
                    placeholder="Example: Laptop service"
                    required
                >

            </div>


            <!-- ICON NAME -->

            <div class="form-group">

                <label for="service_icon">

                    Icon Name

                </label>

                <input
                    type="text"
                    id="service_icon"
                    name="icon"
                    value="<?= serviceValue($formData['icon']) ?>"
                    maxlength="100"
                    list="serviceIconOptions"
                >

                <datalist id="serviceIconOptions">

                    <option value="Wrench">

                    <option value="Monitor">

                    <option value="Gauge">

                    <option value="HardDrive">

                    <option value="Laptop">

                    <option value="Wifi">

                    <option value="Cpu">

                    <option value="ShieldCheck">

                    <option value="Server">

                    <option value="Settings">

                    <option value="Printer">

                    <option value="Network">

                    <option value="Headphones">

                    <option value="CheckCircle">

                </datalist>

                <small class="form-help">

                    Enter a supported React icon name.

                </small>

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group full-width">

                <label for="service_description">

                    Service Description

                </label>

                <textarea
                    id="service_description"
                    name="description"
                    rows="4"
                    placeholder="Enter service description"
                ><?= serviceValue($formData['description']) ?></textarea>

            </div>


            <!-- ICON COLOR -->

            <div class="form-group">

                <label for="service_icon_color">

                    Icon Color

                </label>

                <div class="benefit-color-control">

                    <input
                        type="color"
                        id="service_icon_color"
                        name="icon_color"
                        value="<?= serviceValue($currentIconColor) ?>"
                    >

                    <span
                        class="benefit-color-value"
                        id="serviceIconColorValue"
                    >

                        <?= serviceValue($currentIconColor) ?>

                    </span>

                </div>

            </div>


            <!-- BACKGROUND COLOR -->

            <div class="form-group">

                <label for="service_background_color">

                    Background Color

                </label>

                <div class="benefit-color-control">

                    <input
                        type="color"
                        id="service_background_color"
                        name="background_color"
                        value="<?= serviceValue($currentBackgroundColor) ?>"
                    >

                    <span
                        class="benefit-color-value"
                        id="serviceBackgroundColorValue"
                    >

                        <?= serviceValue($currentBackgroundColor) ?>

                    </span>

                </div>

            </div>


            <!-- LIVE PREVIEW -->

            <div class="form-group full-width">

                <label>Live Service Card Preview</label>

                <div class="service-live-preview">

                    <div
                        class="service-preview-icon"
                        id="servicePreviewIcon"
                        style="
                            color: <?= serviceValue($currentIconColor) ?>;
                            background-color: <?= serviceValue($currentBackgroundColor) ?>;
                        "
                    >

                        <svg
                            id="servicePreviewSvg"
                            xmlns="http://www.w3.org/2000/svg"
                            width="30"
                            height="30"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        ></svg>

                    </div>

                    <div class="service-preview-content">

                        <h3 id="servicePreviewTitle">

                            <?= serviceValue(
                                $formData['title'] ?: 'Service Title'
                            ) ?>

                        </h3>

                        <p id="servicePreviewDescription">

                            <?= serviceValue($formData['description']) ?>

                        </p>

                    </div>

                </div>

            </div>


            <!-- DISPLAY ORDER -->

            <div class="form-group">

                <label for="service_display_order">

                    Display Order

                </label>

                <input
                    type="number"
                    id="service_display_order"
                    name="display_order"
                    value="<?= serviceValue($formData['display_order']) ?>"
                    min="0"
                    max="2147483647"
                    required
                >

                <small class="form-help">

                    Lower numbers appear first.

                </small>

            </div>


            <!-- STATUS -->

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

                    <span>Active Service</span>

                </label>

            </div>

        </div>


        <!-- FORM ACTIONS -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= $isEditing
                    ? 'Update Service'
                    : 'Save Service' ?>

            </button>

            <a
                href="<?= serviceValue($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

    </form>

</section>


<!-- ==========================================
     JAVASCRIPT
=========================================== -->

<script>

    // ======================================
    // BUILT-IN ICON PREVIEWS
    // ======================================

    const serviceIcons = {

        Wrench: `
            <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-3 3-3-3z"/>
        `,

        Monitor: `
            <rect x="2" y="3" width="20" height="14" rx="2"/>
            <path d="M12 17v4M8 21h8"/>
        `,

        Gauge: `
            <path d="M4.9 19a10 10 0 1 1 14.2 0"/>
            <path d="m12 14 4-4"/>
            <circle cx="12" cy="14" r="1"/>
        `,

        HardDrive: `
            <path d="m5 4-3 10v5a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-5L19 4z"/>
            <path d="M2 14h20M6 17.5h.01M10 17.5h.01"/>
        `,

        Laptop: `
            <rect x="4" y="3" width="16" height="13" rx="2"/>
            <path d="M2 20h20l-2-4H4z"/>
        `,

        Wifi: `
            <path d="M2 8a16 16 0 0 1 20 0"/>
            <path d="M5 12a11 11 0 0 1 14 0"/>
            <path d="M8.5 16a5 5 0 0 1 7 0"/>
            <circle cx="12" cy="20" r="1"/>
        `,

        Cpu: `
            <rect x="6" y="6" width="12" height="12" rx="2"/>
            <rect x="9" y="9" width="6" height="6"/>
            <path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>
        `,

        ShieldCheck: `
            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
            <path d="m9 12 2 2 4-4"/>
        `,

        Server: `
            <rect x="3" y="3" width="18" height="7" rx="2"/>
            <rect x="3" y="14" width="18" height="7" rx="2"/>
            <path d="M7 6.5h.01M7 17.5h.01"/>
        `,

        Settings: `
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v4M12 18v4M2 12h4M18 12h4M5 5l3 3M16 16l3 3M5 19l3-3M16 8l3-3"/>
        `,

        Printer: `
            <path d="M6 9V3h12v6"/>
            <rect x="3" y="9" width="18" height="9" rx="2"/>
            <path d="M6 14h12v8H6zM17 12h.01"/>
        `,

        Network: `
            <rect x="9" y="2" width="6" height="6" rx="1"/>
            <rect x="2" y="16" width="6" height="6" rx="1"/>
            <rect x="16" y="16" width="6" height="6" rx="1"/>
            <path d="M12 8v4M5 16v-4h14v4"/>
        `,

        Headphones: `
            <path d="M3 14v-3a9 9 0 0 1 18 0v3"/>
            <rect x="3" y="13" width="5" height="8" rx="2"/>
            <rect x="16" y="13" width="5" height="8" rx="2"/>
        `,

        CheckCircle: `
            <circle cx="12" cy="12" r="9"/>
            <path d="m8 12 3 3 5-6"/>
        `

    };


    function getServiceIcon(iconName) {

        return Object.prototype.hasOwnProperty.call(
            serviceIcons,
            iconName
        )
            ? serviceIcons[iconName]
            : serviceIcons.CheckCircle;

    }


    // RENDER TABLE ICONS

    document.querySelectorAll(
        '.service-render-icon'
    ).forEach(function (element) {

        element.innerHTML = getServiceIcon(
            element.dataset.icon
        );

    });


    // ======================================
    // SERVICE CARD LIVE PREVIEW
    // ======================================

    const serviceTitleInput =
        document.getElementById('service_title');

    const serviceDescriptionInput =
        document.getElementById('service_description');

    const serviceIconInput =
        document.getElementById('service_icon');

    const serviceIconColorInput =
        document.getElementById('service_icon_color');

    const serviceBackgroundColorInput =
        document.getElementById('service_background_color');

    const servicePreviewIcon =
        document.getElementById('servicePreviewIcon');

    const servicePreviewSvg =
        document.getElementById('servicePreviewSvg');

    const servicePreviewTitle =
        document.getElementById('servicePreviewTitle');

    const servicePreviewDescription =
        document.getElementById('servicePreviewDescription');


    function updateServicePreview() {

        servicePreviewTitle.textContent =
            serviceTitleInput.value.trim()
            || 'Service Title';

        servicePreviewDescription.textContent =
            serviceDescriptionInput.value.trim();

        servicePreviewIcon.style.color =
            serviceIconColorInput.value;

        servicePreviewIcon.style.backgroundColor =
            serviceBackgroundColorInput.value;

        document.getElementById(
            'serviceIconColorValue'
        ).textContent =
            serviceIconColorInput.value;

        document.getElementById(
            'serviceBackgroundColorValue'
        ).textContent =
            serviceBackgroundColorInput.value;

        servicePreviewSvg.innerHTML =
            getServiceIcon(
                serviceIconInput.value.trim()
            );

    }


    [
        serviceTitleInput,
        serviceDescriptionInput,
        serviceIconInput,
        serviceIconColorInput,
        serviceBackgroundColorInput

    ].forEach(function (element) {

        element.addEventListener(
            'input',
            updateServicePreview
        );

    });


    updateServicePreview();


    // ======================================
    // BACKGROUND IMAGE LIVE PREVIEW
    // ======================================

    const servicesImageInput =
        document.getElementById(
            'section_background_image'
        );

    const servicesImagePreview =
        document.getElementById(
            'servicesImagePreview'
        );

    const servicesImagePlaceholder =
        document.getElementById(
            'servicesImagePlaceholder'
        );

    const originalServicesImage =
        servicesImagePreview.getAttribute('src');

    let servicesPreviewUrl = null;


    function restoreServicesImage() {

        if (originalServicesImage) {

            servicesImagePreview.src =
                originalServicesImage;

            servicesImagePreview.hidden = false;

            servicesImagePlaceholder.hidden = true;

        } else {

            servicesImagePreview.removeAttribute('src');

            servicesImagePreview.hidden = true;

            servicesImagePlaceholder.hidden = false;

        }

    }


    servicesImageInput.addEventListener(
        'change',
        function () {

            if (servicesPreviewUrl) {

                URL.revokeObjectURL(
                    servicesPreviewUrl
                );

                servicesPreviewUrl = null;

            }

            const file = this.files[0];

            if (!file) {

                restoreServicesImage();

                return;

            }

            const allowedTypes = [

                'image/jpeg',

                'image/png',

                'image/webp'

            ];

            if (
                !allowedTypes.includes(file.type) ||
                file.size > 2 * 1024 * 1024
            ) {

                alert(
                    'Select a JPG, PNG or WEBP image under 2 MB.'
                );

                this.value = '';

                restoreServicesImage();

                return;

            }

            servicesPreviewUrl =
                URL.createObjectURL(file);

            servicesImagePreview.src =
                servicesPreviewUrl;

            servicesImagePreview.hidden = false;

            servicesImagePlaceholder.hidden = true;

        }
    );

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
