
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Hero Section Management';

$pageUrl = '/admin/pages/hero.php';

$error = '';
$success = '';


// ======================================
// GET EXISTING HERO SECTION
// ======================================

$statement = $db->prepare(
    "SELECT *
     FROM hero_section
     WHERE id = :id
     LIMIT 1"
);

$statement->execute([
    'id' => 1
]);

$hero = $statement->fetch(PDO::FETCH_ASSOC);

if (!$hero) {

    http_response_code(404);

    exit('Hero section record not found.');

}


// ======================================
// SUCCESS MESSAGE
// ======================================

if (!empty($_SESSION['hero_success'])) {

    $success = $_SESSION['hero_success'];

    unset($_SESSION['hero_success']);

}


// ======================================
// EDITABLE FIELDS AND LENGTH LIMITS
// ======================================

$fields = [

    'badge_text' => 150,

    'title' => 255,

    'highlighted_title' => 255,

    'description' => 0,

    'primary_button_text' => 100,

    'primary_button_link' => 500,

    'secondary_button_text' => 100,

    'secondary_button_link' => 500,

    'warranty_title' => 255,

    'warranty_description' => 255,

    'warranty_icon' => 100

];


// ======================================
// VALIDATE BUTTON LINKS
// ======================================

function validHeroLink(string $link): bool
{
    if ($link === '') {
        return true;
    }

    if (preg_match('/[\x00-\x20\x7F]/', $link)) {
        return false;
    }

    if (str_starts_with($link, '#')) {
        return true;
    }

    if (
        str_starts_with($link, '/') &&
        !str_starts_with($link, '//') &&
        !str_contains($link, '\\')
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


// ======================================
// UPDATE HERO SECTION
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please try again.';

    } else {

        $data = [];

        foreach ($fields as $field => $limit) {

            $value = trim(
                (string) ($_POST[$field] ?? '')
            );

            $data[$field] = $value;

            if (
                $limit > 0 &&
                mb_strlen($value) > $limit
            ) {

                $error =
                    ucwords(str_replace('_', ' ', $field))
                    . ' must not exceed '
                    . $limit
                    . ' characters.';

                break;

            }

        }

        $data['is_active'] =
            isset($_POST['is_active']) ? 1 : 0;


        // VALIDATION

        if ($error === '') {

            if ($data['title'] === '') {

                $error = 'Main heading is required.';

            } elseif (
                strlen($data['description']) > 65535
            ) {

                $error = 'Hero description is too long.';

            } elseif (
                !validHeroLink(
                    $data['primary_button_link']
                )
            ) {

                $error = 'Invalid primary button link.';

            } elseif (
                !validHeroLink(
                    $data['secondary_button_link']
                )
            ) {

                $error = 'Invalid secondary button link.';

            }

        }


        // SAVE HERO SECTION

        if ($error === '') {

            $newImage = null;

            try {

                // Upload background image

                $backgroundImage = uploadSettingsImage(
                    'background_image',
                    $hero['background_image']
                );

                if (
                    $backgroundImage !==
                    $hero['background_image']
                ) {

                    $newImage = $backgroundImage;

                }

                $data['background_image'] =
                    $backgroundImage;

                $data['id'] = 1;


                // UPDATE DATABASE

                $update = $db->prepare(
                    "UPDATE hero_section
                     SET
                        badge_text = :badge_text,
                        title = :title,
                        highlighted_title = :highlighted_title,
                        description = :description,
                        background_image = :background_image,
                        primary_button_text = :primary_button_text,
                        primary_button_link = :primary_button_link,
                        secondary_button_text = :secondary_button_text,
                        secondary_button_link = :secondary_button_link,
                        warranty_title = :warranty_title,
                        warranty_description = :warranty_description,
                        warranty_icon = :warranty_icon,
                        is_active = :is_active
                     WHERE id = :id"
                );

                $update->execute($data);


                $_SESSION['hero_success'] =
                    'Hero section updated successfully.';

                header('Location: ' . $pageUrl);

                exit;

            } catch (Throwable $exception) {

                // Remove newly uploaded image
                // if database saving fails.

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
                    : 'Unable to update hero section.';

            }

        }


        // Preserve submitted values on error

        if ($error !== '') {

            foreach ($fields as $field => $limit) {

                $hero[$field] = trim(
                    (string) ($_POST[$field] ?? '')
                );

            }

            $hero['is_active'] = $data['is_active'];

        }

    }

}


// ======================================
// ESCAPE FORM VALUES
// ======================================

function heroValue(array $hero, string $field): string
{
    return escapeHtml(
        (string) ($hero[$field] ?? '')
    );
}


// ======================================
// ADMIN HEADER
// ======================================

require __DIR__ . '/../includes/header.php';

?>


<!-- PAGE HEADING -->

<div class="page-heading">

    <div>

        <h1>Hero Section Management</h1>

        <p>
            Manage homepage headings, background image,
            buttons and warranty information.
        </p>

    </div>

    <a
        href="/admin/dashboard.php"
        class="secondary-button"
    >
        &larr; Back to Dashboard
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


<!-- HERO FORM -->

<form
    method="POST"
    enctype="multipart/form-data"
    action="<?= escapeHtml($pageUrl) ?>"
>

    <input
        type="hidden"
        name="csrf_token"
        value="<?= escapeHtml(csrfToken()) ?>"
    >


    <!-- ======================================
         HERO CONTENT
    ======================================= -->

    <section class="cms-card">

        <h2>Hero Content</h2>

        <div class="form-grid">

            <div class="form-group full-width">

                <label for="badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="badge_text"
                    name="badge_text"
                    value="<?= heroValue($hero, 'badge_text') ?>"
                    maxlength="150"
                >

                <small class="form-help">

                    Small text displayed above the heading.

                </small>

            </div>


            <div class="form-group">

                <label for="title">

                    Main Heading *

                </label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    value="<?= heroValue($hero, 'title') ?>"
                    maxlength="255"
                    required
                >

            </div>


            <div class="form-group">

                <label for="highlighted_title">

                    Highlighted Heading

                </label>

                <input
                    type="text"
                    id="highlighted_title"
                    name="highlighted_title"
                    value="<?= heroValue($hero, 'highlighted_title') ?>"
                    maxlength="255"
                >

                <small class="form-help">

                    Heading displayed in the accent color.

                </small>

            </div>


            <div class="form-group full-width">

                <label for="description">

                    Hero Description

                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="5"
                ><?= heroValue($hero, 'description') ?></textarea>

            </div>

        </div>

    </section>


    <!-- ======================================
         BACKGROUND IMAGE
    ======================================= -->

    <section class="cms-card">

        <h2>Hero Background Image</h2>

        <div class="hero-image-preview">

            <?php if (!empty($hero['background_image'])): ?>

                <img
                    src="<?= heroValue($hero, 'background_image') ?>"
                    alt="Hero background"
                    id="heroImagePreview"
                >

            <?php else: ?>

                <img
                    id="heroImagePreview"
                    alt="Hero background preview"
                    hidden
                >

            <?php endif; ?>

        </div>

        <div class="form-group">

            <label for="background_image">

                Upload New Background Image

            </label>

            <input
                type="file"
                id="background_image"
                name="background_image"
                accept="image/jpeg,image/png,image/webp"
            >

            <small class="form-help">

                Current image:

                <?= heroValue($hero, 'background_image') ?>

            </small>

            <small class="form-help">

                Allowed formats: JPG, PNG and WEBP.
                Maximum file size: 2 MB.

            </small>

            <small class="form-help">

                Leave this field empty to keep
                the existing background image.

            </small>

        </div>

    </section>


    <!-- ======================================
         PRIMARY BUTTON
    ======================================= -->

    <section class="cms-card">

        <h2>Primary Button Settings</h2>

        <div class="form-grid">

            <div class="form-group">

                <label for="primary_button_text">

                    Primary Button Text

                </label>

                <input
                    type="text"
                    id="primary_button_text"
                    name="primary_button_text"
                    value="<?= heroValue($hero, 'primary_button_text') ?>"
                    maxlength="100"
                >

            </div>


            <div class="form-group">

                <label for="primary_button_link">

                    Primary Button Link

                </label>

                <input
                    type="text"
                    id="primary_button_link"
                    name="primary_button_link"
                    value="<?= heroValue($hero, 'primary_button_link') ?>"
                    maxlength="500"
                    placeholder="#products"
                >

            </div>

        </div>

    </section>


    <!-- ======================================
         SECONDARY BUTTON
    ======================================= -->

    <section class="cms-card">

        <h2>Secondary Button Settings</h2>

        <div class="form-grid">

            <div class="form-group">

                <label for="secondary_button_text">

                    Secondary Button Text

                </label>

                <input
                    type="text"
                    id="secondary_button_text"
                    name="secondary_button_text"
                    value="<?= heroValue($hero, 'secondary_button_text') ?>"
                    maxlength="100"
                >

            </div>


            <div class="form-group">

                <label for="secondary_button_link">

                    Secondary Button Link

                </label>

                <input
                    type="text"
                    id="secondary_button_link"
                    name="secondary_button_link"
                    value="<?= heroValue($hero, 'secondary_button_link') ?>"
                    maxlength="500"
                    placeholder="#contact"
                >

            </div>

        </div>

    </section>


    <!-- ======================================
         WARRANTY CARD
    ======================================= -->

    <section class="cms-card">

        <h2>Warranty Card Settings</h2>

        <div class="form-grid">

            <div class="form-group">

                <label for="warranty_title">

                    Warranty Title

                </label>

                <input
                    type="text"
                    id="warranty_title"
                    name="warranty_title"
                    value="<?= heroValue($hero, 'warranty_title') ?>"
                    maxlength="255"
                >

            </div>


            <div class="form-group">

                <label for="warranty_icon">

                    Warranty Icon

                </label>

                <input
                    type="text"
                    id="warranty_icon"
                    name="warranty_icon"
                    value="<?= heroValue($hero, 'warranty_icon') ?>"
                    maxlength="100"
                    list="warrantyIcons"
                >

                <datalist id="warrantyIcons">

                    <option value="ShieldCheck">

                    <option value="Shield">

                    <option value="BadgeCheck">

                    <option value="CheckCircle">

                    <option value="Award">

                    <option value="Clock">

                </datalist>

                <small class="form-help">

                    Use an icon name supported by
                    your React frontend.

                </small>

            </div>


            <div class="form-group full-width">

                <label for="warranty_description">

                    Warranty Description

                </label>

                <textarea
                    id="warranty_description"
                    name="warranty_description"
                    rows="3"
                    maxlength="255"
                ><?= heroValue($hero, 'warranty_description') ?></textarea>

            </div>

        </div>

    </section>


    <!-- ======================================
         HERO STATUS
    ======================================= -->

    <section class="cms-card">

        <h2>Hero Section Status</h2>

        <label class="checkbox-label">

            <input
                type="checkbox"
                name="is_active"
                value="1"
                <?= (int) $hero['is_active'] === 1
                    ? 'checked'
                    : '' ?>
            >

            <span>Hero Section Active</span>

        </label>

        <small class="form-help">

            Keep this enabled to display the hero section
            when the frontend is connected to the API.

        </small>

    </section>


    <!-- ======================================
         SAVE BUTTONS
    ======================================= -->

    <section class="cms-card">

        <div class="save-actions">

            <button
                type="submit"
                class="primary-button"
            >

                Save Changes

            </button>

            <a
                href="<?= escapeHtml($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

        <?php if (!empty($hero['updated_at'])): ?>

            <p class="last-updated">

                Last updated:

                <?= heroValue($hero, 'updated_at') ?>

            </p>

        <?php endif; ?>

    </section>

</form>


<!-- ======================================
     IMAGE PREVIEW JAVASCRIPT
======================================= -->

<script>

    const heroImageInput =
        document.getElementById('background_image');

    const heroImagePreview =
        document.getElementById('heroImagePreview');

    const originalImage =
        heroImagePreview.getAttribute('src');

    let previewUrl = null;

    heroImageInput.addEventListener('change', function () {

        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

            previewUrl = null;

        }

        const file = this.files[0];

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (
            !file ||
            !allowedTypes.includes(file.type) ||
            file.size > 2 * 1024 * 1024
        ) {

            if (file) {

                alert(
                    'Select a JPG, PNG or WEBP image under 2 MB.'
                );

            }

            this.value = '';

            if (originalImage) {

                heroImagePreview.src = originalImage;

                heroImagePreview.hidden = false;

            } else {

                heroImagePreview.removeAttribute('src');

                heroImagePreview.hidden = true;

            }

            return;

        }

        previewUrl = URL.createObjectURL(file);

        heroImagePreview.src = previewUrl;

        heroImagePreview.hidden = false;

    });

</script>

<?php

require __DIR__ . '/../includes/footer.php';

?>
