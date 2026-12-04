
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'About Us Management';
$pageUrl = '/admin/pages/about.php';

$error = '';
$success = '';


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function aboutValue($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function aboutPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function aboutRedirect(string $message): void
{
    $_SESSION['about_success'] = $message;

    header('Location: /admin/pages/about.php');

    exit;
}


function validAboutIcon(string $icon): bool
{
    return $icon === ''
        || preg_match(
            '/^[A-Za-z][A-Za-z0-9]{0,99}$/D',
            $icon
        ) === 1;
}


function validAboutColor(string $color): bool
{
    return preg_match(
        '/^#[0-9a-fA-F]{6}$/D',
        $color
    ) === 1;
}


function validAboutLink(string $link): bool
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
// GET EXISTING ABOUT SECTION
// ==========================================

$statement = $db->prepare(
    "SELECT *
     FROM about_section
     WHERE id = :id
     LIMIT 1"
);

$statement->execute(['id' => 1]);

$about = $statement->fetch(PDO::FETCH_ASSOC);

if (!$about) {

    http_response_code(500);

    exit(
        'About section record ID 1 was not found.'
    );

}


// ==========================================
// DEFAULT FEATURE FORM
// ==========================================

$featureForm = [

    'id' => 0,

    'title' => '',

    'description' => '',

    'icon' => 'Monitor',

    'icon_color' => '#7442d7',

    'background_color' => '#f1ecfa',

    'link' => '#products',

    'display_order' => 0,

    'is_active' => 1

];


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['about_success'])) {

    $success = $_SESSION['about_success'];

    unset($_SESSION['about_success']);

}


// ==========================================
// HANDLE POST REQUESTS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken(
        $_POST['csrf_token'] ?? ''
    )) {

        $error = 'Invalid request. Please try again.';

    } else {

        $action = aboutPost('action');

        $id = (int) aboutPost('id');


        // ==================================
        // SAVE MAIN ABOUT SECTION
        // ==================================

        if ($action === 'save_section') {

            $fields = [

                'badge_text' => 150,

                'title' => 255,

                'highlighted_title' => 255,

                'first_badge_title' => 150,

                'first_badge_description' => 255,

                'first_badge_icon' => 100,

                'second_badge_title' => 150,

                'second_badge_description' => 255,

                'second_badge_icon' => 100

            ];

            $data = [];

            foreach ($fields as $field => $limit) {

                $value = aboutPost($field);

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
                aboutPost('description');

            $data['is_active'] =
                isset($_POST['is_active']) ? 1 : 0;


            // PRESERVE EXISTING IMAGE

            $existingImage = $about['image'];


            // PRESERVE SUBMITTED FORM VALUES

            $about = array_merge(
                $about,
                $data
            );


            // VALIDATION

            if ($error === '') {

                if ($data['title'] === '') {

                    $error = 'About title is required.';

                } elseif (
                    strlen($data['description']) > 65535
                ) {

                    $error = 'Description is too long.';

                } elseif (
                    !validAboutIcon(
                        $data['first_badge_icon']
                    )
                ) {

                    $error = 'Invalid first badge icon.';

                } elseif (
                    !validAboutIcon(
                        $data['second_badge_icon']
                    )
                ) {

                    $error = 'Invalid second badge icon.';

                }

            }


            // SAVE ABOUT SECTION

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

                    $data['id'] = 1;

                    $statement = $db->prepare(
                        "UPDATE about_section
                         SET
                            badge_text = :badge_text,
                            title = :title,
                            highlighted_title = :highlighted_title,
                            description = :description,
                            image = :image,
                            first_badge_title = :first_badge_title,
                            first_badge_description = :first_badge_description,
                            first_badge_icon = :first_badge_icon,
                            second_badge_title = :second_badge_title,
                            second_badge_description = :second_badge_description,
                            second_badge_icon = :second_badge_icon,
                            is_active = :is_active
                         WHERE id = :id"
                    );

                    $statement->execute($data);

                    aboutRedirect(
                        'About section updated successfully.'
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

                    error_log(
                        $exception->getMessage()
                    );

                    $error =
                        $exception instanceof RuntimeException
                        && !($exception instanceof PDOException)
                            ? $exception->getMessage()
                            : 'Unable to save About section.';

                }

            }

        }


        // ==================================
        // ADD / EDIT ABOUT FEATURE
        // ==================================

        elseif ($action === 'save_feature') {

            $title = aboutPost('title');

            $description =
                aboutPost('description');

            $icon =
                aboutPost('icon');

            $iconColor =
                aboutPost('icon_color');

            $backgroundColor =
                aboutPost('background_color');

            $link =
                aboutPost('link');

            $displayOrder = filter_var(
                aboutPost('display_order'),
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

            $featureForm = [

                'id' => $id,

                'title' => $title,

                'description' => $description,

                'icon' => $icon,

                'icon_color' => $iconColor,

                'background_color' => $backgroundColor,

                'link' => $link,

                'display_order' =>
                    aboutPost('display_order'),

                'is_active' => $isActive

            ];


            // VALIDATION

            if ($title === '') {

                $error = 'Feature title is required.';

            } elseif (mb_strlen($title) > 200) {

                $error = 'Feature title is too long.';

            } elseif (
                strlen($description) > 65535
            ) {

                $error = 'Feature description is too long.';

            } elseif (!validAboutIcon($icon)) {

                $error = 'Enter a valid icon name.';

            } elseif (!validAboutColor($iconColor)) {

                $error = 'Enter a valid icon color.';

            } elseif (
                !validAboutColor($backgroundColor)
            ) {

                $error = 'Enter a valid background color.';

            } elseif (
                mb_strlen($link) > 500
                || !validAboutLink($link)
            ) {

                $error = 'Enter a valid feature link.';

            } elseif ($displayOrder === false) {

                $error = 'Enter a valid display order.';

            }


            // SAVE FEATURE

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


                    // UPDATE EXISTING FEATURE

                    if ($id > 0) {

                        $statement = $db->prepare(
                            "SELECT id
                             FROM about_features
                             WHERE id = :id"
                        );

                        $statement->execute([
                            'id' => $id
                        ]);

                        if (!$statement->fetchColumn()) {

                            throw new RuntimeException(
                                'Feature not found.'
                            );

                        }

                        $statement = $db->prepare(
                            "UPDATE about_features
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

                        aboutRedirect(
                            'About feature updated successfully.'
                        );

                    } else {

                        // ADD NEW FEATURE

                        $statement = $db->prepare(
                            "INSERT INTO about_features (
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

                        aboutRedirect(
                            'About feature added successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log(
                        $exception->getMessage()
                    );

                    $error =
                        $exception instanceof RuntimeException
                        && !($exception instanceof PDOException)
                            ? $exception->getMessage()
                            : 'Unable to save feature.';

                }

            }

        }


        // ==================================
        // DELETE FEATURE
        // ==================================

        elseif ($action === 'delete_feature') {

            if ($id <= 0) {

                $error = 'Invalid feature ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "DELETE FROM about_features
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if ($statement->rowCount() === 0) {

                        $error = 'Feature not found.';

                    } else {

                        aboutRedirect(
                            'About feature deleted successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log(
                        $exception->getMessage()
                    );

                    $error = 'Unable to delete feature.';

                }

            }

        }


        // ==================================
        // ACTIVE / INACTIVE FEATURE
        // ==================================

        elseif ($action === 'toggle_feature') {

            if ($id <= 0) {

                $error = 'Invalid feature ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "UPDATE about_features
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

                        $error = 'Feature not found.';

                    } else {

                        aboutRedirect(
                            'Feature status updated successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log(
                        $exception->getMessage()
                    );

                    $error =
                        'Unable to update feature status.';

                }

            }

        } else {

            $error = 'Invalid action.';

        }

    }

}


// ==========================================
// GET FEATURE FOR EDITING
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && isset($_GET['edit'])
) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $statement = $db->prepare(
            "SELECT *
             FROM about_features
             WHERE id = :id
             LIMIT 1"
        );

        $statement->execute([
            'id' => $editId
        ]);

        $feature = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if ($feature) {

            $featureForm = $feature;

        } else {

            $error = 'Feature not found.';

        }

    }

}


// ==========================================
// GET ALL ABOUT FEATURES
// ==========================================

$features = $db->query(
    "SELECT *
     FROM about_features
     ORDER BY display_order ASC, id ASC"
)->fetchAll(PDO::FETCH_ASSOC);


$totalFeatures = count($features);

$activeFeatures = 0;

foreach ($features as $feature) {

    if ((int) $feature['is_active'] === 1) {

        $activeFeatures++;

    }

}

$inactiveFeatures =
    $totalFeatures - $activeFeatures;

$isEditing =
    (int) $featureForm['id'] > 0;


// ==========================================
// AVAILABLE ICON NAMES
// ==========================================

$iconNames = [

    'Monitor',

    'Laptop',

    'Settings',

    'ShieldCheck',

    'Shield',

    'Mic',

    'Headphones',

    'Wrench',

    'Cpu',

    'Wifi',

    'HardDrive',

    'CheckCircle',

    'BadgeCheck',

    'Award',

    'Users',

    'Package',

    'Clock',

    'Printer',

    'Mouse',

    'Keyboard'

];


// ==========================================
// ADMIN HEADER
// ==========================================

require __DIR__ . '/../includes/header.php';

?>


<!-- PAGE HEADING -->

<div class="page-heading">

    <div>

        <h1>About Us Management</h1>

        <p>
            Manage company information, images,
            badges and About Us features.
        </p>

    </div>

    <a
        href="#about-feature-form"
        class="primary-button"
    >

        + Add Feature

    </a>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= aboutValue($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= aboutValue($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     STATISTICS
=========================================== -->

<div class="about-admin-stats">

    <div class="stat-card">

        <div class="stat-icon">&#9638;</div>

        <h3>Total Features</h3>

        <strong><?= $totalFeatures ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10003;</div>

        <h3>Active Features</h3>

        <strong><?= $activeFeatures ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10005;</div>

        <h3>Inactive Features</h3>

        <strong><?= $inactiveFeatures ?></strong>

    </div>

</div>


<!-- ==========================================
     MAIN ABOUT SECTION FORM
=========================================== -->

<section class="cms-card">

    <h2>About Section Content</h2>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= aboutValue($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= aboutValue(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save_section"
        >


        <h3 class="about-form-heading">

            Main Content

        </h3>

        <div class="form-grid">

            <!-- BADGE TEXT -->

            <div class="form-group full-width">

                <label for="about_badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="about_badge_text"
                    name="badge_text"
                    maxlength="150"
                    value="<?= aboutValue($about['badge_text']) ?>"
                >

            </div>


            <!-- TITLE -->

            <div class="form-group">

                <label for="about_title">

                    Main Title *

                </label>

                <input
                    type="text"
                    id="about_title"
                    name="title"
                    maxlength="255"
                    value="<?= aboutValue($about['title']) ?>"
                    required
                >

            </div>


            <!-- HIGHLIGHTED TITLE -->

            <div class="form-group">

                <label for="about_highlighted_title">

                    Highlighted Title

                </label>

                <input
                    type="text"
                    id="about_highlighted_title"
                    name="highlighted_title"
                    maxlength="255"
                    value="<?= aboutValue($about['highlighted_title']) ?>"
                >

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group full-width">

                <label for="about_description">

                    About Description

                </label>

                <textarea
                    id="about_description"
                    name="description"
                    rows="7"
                ><?= aboutValue($about['description']) ?></textarea>

            </div>


            <!-- IMAGE -->

            <div class="form-group full-width">

                <label for="about_image">

                    About Section Image

                </label>

                <div class="about-image-preview">

                    <img
                        id="aboutImagePreview"
                        alt="About section preview"
                        <?php if (!empty($about['image'])): ?>
                            src="<?= aboutValue($about['image']) ?>"
                        <?php else: ?>
                            hidden
                        <?php endif; ?>
                    >

                    <div
                        id="aboutImagePlaceholder"
                        class="about-image-placeholder"
                        <?= !empty($about['image'])
                            ? 'hidden'
                            : '' ?>
                    >

                        <span>&#128247;</span>

                        <p>No About image selected</p>

                    </div>

                </div>

                <input
                    type="file"
                    id="about_image"
                    name="image"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small class="form-help">

                    JPG, PNG or WEBP.
                    Maximum file size: 2 MB.

                </small>

                <small class="form-help">

                    Leave empty to keep the existing image.

                </small>

                <?php if (!empty($about['image'])): ?>

                    <small class="form-help">

                        Current image:

                        <?= aboutValue($about['image']) ?>

                    </small>

                <?php endif; ?>

            </div>

        </div>


        <!-- ==================================
             FIRST BADGE
        =================================== -->

        <h3 class="about-form-heading">

            First Badge Settings

        </h3>

        <div class="form-grid">

            <div class="form-group">

                <label for="first_badge_title">

                    First Badge Title

                </label>

                <input
                    type="text"
                    id="first_badge_title"
                    name="first_badge_title"
                    maxlength="150"
                    value="<?= aboutValue($about['first_badge_title']) ?>"
                >

            </div>

            <div class="form-group">

                <label for="first_badge_icon">

                    First Badge Icon

                </label>

                <input
                    type="text"
                    id="first_badge_icon"
                    name="first_badge_icon"
                    list="aboutIconNames"
                    maxlength="100"
                    value="<?= aboutValue($about['first_badge_icon']) ?>"
                >

            </div>

            <div class="form-group full-width">

                <label for="first_badge_description">

                    First Badge Description

                </label>

                <textarea
                    id="first_badge_description"
                    name="first_badge_description"
                    rows="3"
                    maxlength="255"
                ><?= aboutValue($about['first_badge_description']) ?></textarea>

            </div>

        </div>


        <!-- ==================================
             SECOND BADGE
        =================================== -->

        <h3 class="about-form-heading">

            Second Badge Settings

        </h3>

        <div class="form-grid">

            <div class="form-group">

                <label for="second_badge_title">

                    Second Badge Title

                </label>

                <input
                    type="text"
                    id="second_badge_title"
                    name="second_badge_title"
                    maxlength="150"
                    value="<?= aboutValue($about['second_badge_title']) ?>"
                >

            </div>

            <div class="form-group">

                <label for="second_badge_icon">

                    Second Badge Icon

                </label>

                <input
                    type="text"
                    id="second_badge_icon"
                    name="second_badge_icon"
                    list="aboutIconNames"
                    maxlength="100"
                    value="<?= aboutValue($about['second_badge_icon']) ?>"
                >

            </div>

            <div class="form-group full-width">

                <label for="second_badge_description">

                    Second Badge Description

                </label>

                <textarea
                    id="second_badge_description"
                    name="second_badge_description"
                    rows="3"
                    maxlength="255"
                ><?= aboutValue($about['second_badge_description']) ?></textarea>

            </div>

        </div>


        <!-- ==================================
             SECTION STATUS
        =================================== -->

        <h3 class="about-form-heading">

            Section Visibility

        </h3>

        <div class="form-group">

            <label class="checkbox-label">

                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    <?= (int) $about['is_active'] === 1
                        ? 'checked'
                        : '' ?>
                >

                <span>Show About Us Section</span>

            </label>

        </div>


        <!-- SAVE SECTION -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                Save About Section

            </button>

            <a
                href="<?= aboutValue($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

        <p class="last-updated">

            Last updated:

            <?= aboutValue($about['updated_at']) ?>

        </p>

    </form>

</section>


<!-- ==========================================
     EXISTING ABOUT FEATURES
=========================================== -->

<section class="cms-card">

    <div class="about-section-heading">

        <h2>Existing About Features</h2>

        <span class="category-total-label">

            <?= $totalFeatures ?> Features

        </span>

    </div>

    <div class="table-wrapper">

        <table class="admin-table about-features-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Icon</th>

                    <th>Feature</th>

                    <th>Colors</th>

                    <th>Link</th>

                    <th>Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($features)): ?>

                    <tr>

                        <td colspan="8">

                            <div class="category-empty-state">

                                <h3>No features found</h3>

                                <p>Add a new feature below.</p>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($features as $item): ?>

                    <?php

                    $itemIconColor = validAboutColor(
                        (string) $item['icon_color']
                    )
                        ? $item['icon_color']
                        : '#7442d7';

                    $itemBackgroundColor = validAboutColor(
                        (string) $item['background_color']
                    )
                        ? $item['background_color']
                        : '#f1ecfa';

                    ?>

                    <tr>

                        <td>

                            <?= (int) $item['id'] ?>

                        </td>


                        <!-- ICON -->

                        <td>

                            <div
                                class="about-table-icon"
                                style="
                                    color: <?= aboutValue($itemIconColor) ?>;
                                    background-color: <?= aboutValue($itemBackgroundColor) ?>;
                                "
                                data-about-icon="<?= aboutValue($item['icon']) ?>"
                            ></div>

                            <small class="about-icon-name">

                                <?= aboutValue($item['icon']) ?>

                            </small>

                        </td>


                        <!-- FEATURE CONTENT -->

                        <td>

                            <strong>

                                <?= aboutValue($item['title']) ?>

                            </strong>

                            <p class="about-feature-description">

                                <?= aboutValue(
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

                            <div class="about-table-colors">

                                <div class="about-color-item">

                                    <span
                                        class="about-color-swatch"
                                        style="background: <?= aboutValue($itemIconColor) ?>"
                                    ></span>

                                    <?= aboutValue($itemIconColor) ?>

                                </div>

                                <div class="about-color-item">

                                    <span
                                        class="about-color-swatch"
                                        style="background: <?= aboutValue($itemBackgroundColor) ?>"
                                    ></span>

                                    <?= aboutValue($itemBackgroundColor) ?>

                                </div>

                            </div>

                        </td>


                        <!-- LINK -->

                        <td>

                            <span class="category-slug">

                                <?= aboutValue($item['link'] ?: 'None') ?>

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
                                action="<?= aboutValue($pageUrl) ?>"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= aboutValue(csrfToken()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="toggle_feature"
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
                                    href="<?= aboutValue($pageUrl) ?>?edit=<?= (int) $item['id'] ?>#about-feature-form"
                                    class="edit-button"
                                >

                                    Edit

                                </a>

                                <form
                                    method="POST"
                                    action="<?= aboutValue($pageUrl) ?>"
                                    onsubmit="return confirm('Are you sure you want to delete this feature?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= aboutValue(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete_feature"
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
     ADD / EDIT ABOUT FEATURE
=========================================== -->

<section class="cms-card" id="about-feature-form">

    <h2>

        <?= $isEditing
            ? 'Edit About Feature'
            : 'Add New About Feature' ?>

    </h2>

    <form
        method="POST"
        action="<?= aboutValue($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= aboutValue(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save_feature"
        >

        <input
            type="hidden"
            name="id"
            value="<?= (int) $featureForm['id'] ?>"
        >

        <div class="form-grid">

            <!-- FEATURE TITLE -->

            <div class="form-group">

                <label for="about_feature_title">

                    Feature Title *

                </label>

                <input
                    type="text"
                    id="about_feature_title"
                    name="title"
                    maxlength="200"
                    value="<?= aboutValue($featureForm['title']) ?>"
                    placeholder="Example: Computer Sales"
                    required
                >

            </div>


            <!-- ICON NAME -->

            <div class="form-group">

                <label for="about_feature_icon">

                    Icon Name

                </label>

                <input
                    type="text"
                    id="about_feature_icon"
                    name="icon"
                    list="aboutIconNames"
                    maxlength="100"
                    value="<?= aboutValue($featureForm['icon']) ?>"
                    placeholder="Monitor"
                >

                <small class="form-help">

                    Enter a supported Lucide icon name.

                </small>

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group full-width">

                <label for="about_feature_description">

                    Feature Description

                </label>

                <textarea
                    id="about_feature_description"
                    name="description"
                    rows="5"
                    placeholder="Enter feature description"
                ><?= aboutValue($featureForm['description']) ?></textarea>

            </div>


            <!-- ICON COLOR -->

            <div class="form-group">

                <label for="about_icon_color">

                    Icon Color

                </label>

                <div class="about-color-control">

                    <input
                        type="color"
                        id="about_icon_color"
                        name="icon_color"
                        value="<?= aboutValue(
                            validAboutColor(
                                (string) $featureForm['icon_color']
                            )
                                ? $featureForm['icon_color']
                                : '#7442d7'
                        ) ?>"
                    >

                    <span id="aboutIconColorValue"></span>

                </div>

            </div>


            <!-- BACKGROUND COLOR -->

            <div class="form-group">

                <label for="about_background_color">

                    Icon Background Color

                </label>

                <div class="about-color-control">

                    <input
                        type="color"
                        id="about_background_color"
                        name="background_color"
                        value="<?= aboutValue(
                            validAboutColor(
                                (string) $featureForm['background_color']
                            )
                                ? $featureForm['background_color']
                                : '#f1ecfa'
                        ) ?>"
                    >

                    <span id="aboutBackgroundColorValue"></span>

                </div>

            </div>


            <!-- FEATURE LINK -->

            <div class="form-group">

                <label for="about_feature_link">

                    Feature Link

                </label>

                <input
                    type="text"
                    id="about_feature_link"
                    name="link"
                    maxlength="500"
                    value="<?= aboutValue($featureForm['link']) ?>"
                    placeholder="#products"
                >

                <small class="form-help">

                    Examples: #products, #services, #contact

                </small>

            </div>


            <!-- DISPLAY ORDER -->

            <div class="form-group">

                <label for="about_feature_order">

                    Display Order

                </label>

                <input
                    type="number"
                    id="about_feature_order"
                    name="display_order"
                    min="0"
                    max="2147483647"
                    value="<?= aboutValue($featureForm['display_order']) ?>"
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
                        <?= (int) $featureForm['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    <span>Active Feature</span>

                </label>

            </div>


            <!-- LIVE FEATURE PREVIEW -->

            <div class="form-group full-width">

                <label>Live Feature Preview</label>

                <div class="about-feature-preview">

                    <div
                        class="about-preview-icon"
                        id="aboutFeaturePreviewIcon"
                    ></div>

                    <div class="about-preview-content">

                        <h3 id="aboutFeaturePreviewTitle">

                            Feature Title

                        </h3>

                        <p id="aboutFeaturePreviewDescription">

                            Feature description

                        </p>

                        <small id="aboutFeaturePreviewLink"></small>

                    </div>

                </div>

            </div>

        </div>


        <!-- FORM ACTIONS -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= $isEditing
                    ? 'Update Feature'
                    : 'Save Feature' ?>

            </button>

            <a
                href="<?= aboutValue($pageUrl) ?>#about-feature-form"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

    </form>

</section>


<!-- ICON SUGGESTIONS -->

<datalist id="aboutIconNames">

    <?php foreach ($iconNames as $iconName): ?>

        <option value="<?= aboutValue($iconName) ?>">

    <?php endforeach; ?>

</datalist>


<!-- ==========================================
     JAVASCRIPT
=========================================== -->

<script>

    // ======================================
    // LOCAL SVG ICON PREVIEWS
    // ======================================

    const aboutIcons = {

        Monitor:
            '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4M8 21h8"/>',

        Laptop:
            '<rect x="4" y="3" width="16" height="13" rx="2"/><path d="M2 20h20l-2-4H4z"/>',

        Settings:
            '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="7"/>',

        ShieldCheck:
            '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',

        Shield:
            '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>',

        Mic:
            '<rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3M8 22h8"/>',

        Headphones:
            '<path d="M3 14v-3a9 9 0 0 1 18 0v3"/><rect x="3" y="12" width="4" height="8" rx="2"/><rect x="17" y="12" width="4" height="8" rx="2"/>',

        Wrench:
            '<path d="M14 6a6 6 0 0 0-8 8l-4 4a2 2 0 0 0 3 3l5-5a6 6 0 0 0 8-8l-4 4-4-4z"/>',

        Cpu:
            '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/>',

        Wifi:
            '<path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M8 16a6 6 0 0 1 8 0"/><circle cx="12" cy="20" r="1"/>',

        HardDrive:
            '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 13h20M6 16h1M10 16h1"/>',

        CheckCircle:
            '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        BadgeCheck:
            '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        Award:
            '<circle cx="12" cy="8" r="6"/><path d="m8 13-2 9 6-3 6 3-2-9"/>',

        Users:
            '<circle cx="9" cy="7" r="4"/><path d="M2 21v-3a7 7 0 0 1 14 0v3M17 3a4 4 0 0 1 0 8M22 21v-3a6 6 0 0 0-4-6"/>',

        Package:
            '<path d="m12 2 10 5-10 5L2 7zM2 7v10l10 5 10-5V7M12 12v10"/>',

        Clock:
            '<circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/>',

        Printer:
            '<path d="M6 8V2h12v6M6 17H3V8h18v9h-3"/><rect x="6" y="14" width="12" height="8"/>',

        Mouse:
            '<rect x="6" y="2" width="12" height="20" rx="6"/><path d="M12 2v7"/>',

        Keyboard:
            '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M6 9h1M11 9h1M16 9h1M6 13h1M11 13h1M16 13h1M8 16h8"/>'

    };


    function renderAboutIcon(element, name) {

        const icon = Object.hasOwn(aboutIcons, name)
            ? aboutIcons[name]
            : aboutIcons.CheckCircle;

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
        '[data-about-icon]'
    ).forEach(function (element) {

        renderAboutIcon(
            element,
            element.dataset.aboutIcon
        );

    });


    // ======================================
    // ABOUT IMAGE PREVIEW
    // ======================================

    const aboutImageInput =
        document.getElementById('about_image');

    const aboutImagePreview =
        document.getElementById('aboutImagePreview');

    const aboutImagePlaceholder =
        document.getElementById(
            'aboutImagePlaceholder'
        );

    const originalAboutImage =
        aboutImagePreview.getAttribute('src');

    let aboutPreviewUrl = null;


    function showAboutImage(url) {

        if (url) {

            aboutImagePreview.src = url;

            aboutImagePreview.hidden = false;

            aboutImagePlaceholder.hidden = true;

        } else {

            aboutImagePreview.removeAttribute('src');

            aboutImagePreview.hidden = true;

            aboutImagePlaceholder.hidden = false;

        }

    }


    aboutImageInput.addEventListener(
        'change',
        function () {

            if (aboutPreviewUrl) {

                URL.revokeObjectURL(aboutPreviewUrl);

                aboutPreviewUrl = null;

            }

            const file = this.files[0];

            if (!file) {

                showAboutImage(originalAboutImage);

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
                    'Select a JPG, PNG or WEBP image under 2 MB.'
                );

                this.value = '';

                showAboutImage(originalAboutImage);

                return;

            }

            aboutPreviewUrl =
                URL.createObjectURL(file);

            showAboutImage(aboutPreviewUrl);

        }
    );


    // ======================================
    // LIVE FEATURE PREVIEW
    // ======================================

    const aboutFeatureTitle =
        document.getElementById(
            'about_feature_title'
        );

    const aboutFeatureDescription =
        document.getElementById(
            'about_feature_description'
        );

    const aboutFeatureIcon =
        document.getElementById(
            'about_feature_icon'
        );

    const aboutIconColor =
        document.getElementById(
            'about_icon_color'
        );

    const aboutBackgroundColor =
        document.getElementById(
            'about_background_color'
        );

    const aboutFeatureLink =
        document.getElementById(
            'about_feature_link'
        );


    function updateAboutFeaturePreview() {

        const previewIcon =
            document.getElementById(
                'aboutFeaturePreviewIcon'
            );

        renderAboutIcon(
            previewIcon,
            aboutFeatureIcon.value.trim()
        );

        previewIcon.style.color =
            aboutIconColor.value;

        previewIcon.style.backgroundColor =
            aboutBackgroundColor.value;


        document.getElementById(
            'aboutFeaturePreviewTitle'
        ).textContent =
            aboutFeatureTitle.value.trim()
            || 'Feature Title';


        document.getElementById(
            'aboutFeaturePreviewDescription'
        ).textContent =
            aboutFeatureDescription.value.trim()
            || 'Feature description';


        document.getElementById(
            'aboutFeaturePreviewLink'
        ).textContent =
            aboutFeatureLink.value.trim()
                ? 'Link: ' + aboutFeatureLink.value.trim()
                : '';


        document.getElementById(
            'aboutIconColorValue'
        ).textContent =
            aboutIconColor.value;


        document.getElementById(
            'aboutBackgroundColorValue'
        ).textContent =
            aboutBackgroundColor.value;

    }


    [

        aboutFeatureTitle,

        aboutFeatureDescription,

        aboutFeatureIcon,

        aboutIconColor,

        aboutBackgroundColor,

        aboutFeatureLink

    ].forEach(function (element) {

        element.addEventListener(
            'input',
            updateAboutFeaturePreview
        );

        element.addEventListener(
            'change',
            updateAboutFeaturePreview
        );

    });


    updateAboutFeaturePreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
