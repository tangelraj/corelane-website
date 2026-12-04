
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Website Settings';

$error = '';
$success = '';


// ======================================
// GET EXISTING WEBSITE SETTINGS
// ======================================

$statement = $db->prepare(
    "SELECT *
     FROM website_settings
     WHERE id = :id
     LIMIT 1"
);

$statement->execute([
    'id' => 1
]);

$settings = $statement->fetch(PDO::FETCH_ASSOC);

if (!$settings) {
    http_response_code(404);
    exit('Website settings record not found.');
}


// ======================================
// SUCCESS MESSAGE
// ======================================

if (!empty($_SESSION['settings_success'])) {

    $success = $_SESSION['settings_success'];

    unset($_SESSION['settings_success']);

}


// ======================================
// UPDATE WEBSITE SETTINGS
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please try again.';

    } else {

        $companyName = trim(
            (string) ($_POST['company_name'] ?? '')
        );

        $tagline = trim(
            (string) ($_POST['tagline'] ?? '')
        );

        $phone = trim(
            (string) ($_POST['phone'] ?? '')
        );

        $email = trim(
            (string) ($_POST['email'] ?? '')
        );

        $address = trim(
            (string) ($_POST['address'] ?? '')
        );

        $whatsappNumber = trim(
            (string) ($_POST['whatsapp_number'] ?? '')
        );

        $headerButtonText = trim(
            (string) ($_POST['header_button_text'] ?? '')
        );

        $headerButtonLink = trim(
            (string) ($_POST['header_button_link'] ?? '')
        );

        $metaTitle = trim(
            (string) ($_POST['meta_title'] ?? '')
        );

        $metaDescription = trim(
            (string) ($_POST['meta_description'] ?? '')
        );

        $isActive = isset($_POST['is_active'])
            ? 1
            : 0;


        // ======================================
        // VALIDATION
        // ======================================

        $fieldLimits = [
            [$companyName, 200],
            [$tagline, 255],
            [$phone, 50],
            [$email, 190],
            [$whatsappNumber, 50],
            [$headerButtonText, 100],
            [$headerButtonLink, 500],
            [$metaTitle, 255]
        ];

        $invalidLength = false;

        foreach ($fieldLimits as [$value, $limit]) {

            if (mb_strlen($value) > $limit) {

                $invalidLength = true;
                break;

            }

        }

        $validButtonLink =
            $headerButtonLink === ''
            || str_starts_with($headerButtonLink, '#')
            || (
                str_starts_with($headerButtonLink, '/')
                && !str_starts_with($headerButtonLink, '//')
                && !str_contains($headerButtonLink, '\\')
            )
            || (
                filter_var(
                    $headerButtonLink,
                    FILTER_VALIDATE_URL
                )
                && in_array(
                    strtolower(
                        parse_url(
                            $headerButtonLink,
                            PHP_URL_SCHEME
                        ) ?? ''
                    ),
                    ['http', 'https'],
                    true
                )
            );

        if ($companyName === '') {

            $error = 'Company name is required.';

        } elseif ($invalidLength) {

            $error = 'One or more fields exceed the allowed length.';

        } elseif (
            $email !== '' &&
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $error = 'Please enter a valid email address.';

        } elseif (!$validButtonLink) {

            $error = 'Please enter a valid header button link.';

        } else {

            $newImages = [];

            try {

                // Upload logo

                $logo = uploadSettingsImage(
                    'logo',
                    $settings['logo']
                );

                if ($logo !== $settings['logo']) {
                    $newImages[] = $logo;
                }


                // Upload favicon

                $favicon = uploadSettingsImage(
                    'favicon',
                    $settings['favicon']
                );

                if ($favicon !== $settings['favicon']) {
                    $newImages[] = $favicon;
                }


                // Update database

                $update = $db->prepare(
                    "UPDATE website_settings
                     SET
                        company_name = :company_name,
                        logo = :logo,
                        favicon = :favicon,
                        tagline = :tagline,
                        phone = :phone,
                        email = :email,
                        address = :address,
                        whatsapp_number = :whatsapp_number,
                        header_button_text = :header_button_text,
                        header_button_link = :header_button_link,
                        meta_title = :meta_title,
                        meta_description = :meta_description,
                        is_active = :is_active
                     WHERE id = :id"
                );

                $update->execute([

                    'company_name' => $companyName,

                    'logo' => $logo,

                    'favicon' => $favicon,

                    'tagline' => $tagline,

                    'phone' => $phone,

                    'email' => $email,

                    'address' => $address,

                    'whatsapp_number' => $whatsappNumber,

                    'header_button_text' => $headerButtonText,

                    'header_button_link' => $headerButtonLink,

                    'meta_title' => $metaTitle,

                    'meta_description' => $metaDescription,

                    'is_active' => $isActive,

                    'id' => 1

                ]);

                $_SESSION['settings_success'] =
                    'Website settings updated successfully.';

                header(
                    'Location: /admin/pages/website-settings.php'
                );

                exit;

            } catch (Throwable $exception) {

                // Remove newly uploaded files if saving fails

                foreach ($newImages as $image) {

                    $path =
                        __DIR__ . '/../../uploads/settings/'
                        . basename($image);

                    if (is_file($path)) {
                        unlink($path);
                    }

                }

                error_log($exception->getMessage());

                $error = $exception instanceof RuntimeException
                    && !($exception instanceof PDOException)
                    ? $exception->getMessage()
                    : 'Unable to update website settings.';

            }

        }


        // Preserve entered form values after an error

        if ($error !== '') {

            $settings = array_replace(
                $settings,
                [
                    'company_name' => $companyName,
                    'tagline' => $tagline,
                    'phone' => $phone,
                    'email' => $email,
                    'address' => $address,
                    'whatsapp_number' => $whatsappNumber,
                    'header_button_text' => $headerButtonText,
                    'header_button_link' => $headerButtonLink,
                    'meta_title' => $metaTitle,
                    'meta_description' => $metaDescription,
                    'is_active' => $isActive
                ]
            );

        }

    }

}


// ======================================
// ADMIN HEADER
// ======================================

require __DIR__ . '/../includes/header.php';

?>

<div class="page-heading">

    <div>

        <h1>Website Settings</h1>

        <p>
            Manage your company information,
            website branding and SEO settings.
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


<form
    method="POST"
    enctype="multipart/form-data"
>

    <input
        type="hidden"
        name="csrf_token"
        value="<?= escapeHtml(csrfToken()) ?>"
    >


    <!-- ======================================
         GENERAL INFORMATION
    ======================================= -->

    <section class="cms-card">

        <h2>General Information</h2>

        <div class="form-grid">

            <div class="form-group">

                <label>Company Name *</label>

                <input
                    type="text"
                    name="company_name"
                    value="<?= escapeHtml($settings['company_name']) ?>"
                    maxlength="200"
                    required
                >

            </div>

            <div class="form-group">

                <label>Tagline</label>

                <input
                    type="text"
                    name="tagline"
                    value="<?= escapeHtml($settings['tagline']) ?>"
                    maxlength="255"
                >

            </div>

            <div class="form-group">

                <label>Phone Number</label>

                <input
                    type="tel"
                    name="phone"
                    value="<?= escapeHtml($settings['phone']) ?>"
                    maxlength="50"
                    placeholder="+91 98765 43210"
                >

            </div>

            <div class="form-group">

                <label>Email Address</label>

                <input
                    type="email"
                    name="email"
                    value="<?= escapeHtml($settings['email']) ?>"
                    maxlength="190"
                >

            </div>

            <div class="form-group">

                <label>WhatsApp Number</label>

                <input
                    type="tel"
                    name="whatsapp_number"
                    value="<?= escapeHtml($settings['whatsapp_number']) ?>"
                    maxlength="50"
                    placeholder="919876543210"
                >

                <small class="form-help">
                    Enter the number with country code.
                </small>

            </div>

            <div class="form-group full-width">

                <label>Company Address</label>

                <textarea
                    name="address"
                    rows="4"
                ><?= escapeHtml($settings['address']) ?></textarea>

            </div>

        </div>

    </section>


    <!-- ======================================
         WEBSITE BRANDING
    ======================================= -->

    <section class="cms-card">

        <h2>Website Branding</h2>

        <div class="form-grid">

            <!-- COMPANY LOGO -->

            <div class="form-group">

                <label>Company Logo</label>

                <div class="upload-preview">

                    <?php if (!empty($settings['logo'])): ?>

                        <img
                            src="<?= escapeHtml($settings['logo']) ?>"
                            alt="Current company logo"
                            id="logoPreview"
                            class="image-preview"
                        >

                    <?php else: ?>

                        <img
                            id="logoPreview"
                            class="image-preview"
                            alt="Logo preview"
                            hidden
                        >

                    <?php endif; ?>

                </div>

                <input
                    type="file"
                    name="logo"
                    id="logoInput"
                    accept="image/png,image/jpeg,image/webp"
                >

                <small class="form-help">

                    Current image:
                    <?= escapeHtml($settings['logo'] ?? 'Not uploaded') ?>

                </small>

                <small class="form-help">

                    JPG, PNG or WEBP. Maximum 2 MB.

                </small>

            </div>


            <!-- FAVICON -->

            <div class="form-group">

                <label>Website Favicon</label>

                <div class="upload-preview">

                    <?php if (!empty($settings['favicon'])): ?>

                        <img
                            src="<?= escapeHtml($settings['favicon']) ?>"
                            alt="Current favicon"
                            id="faviconPreview"
                            class="image-preview"
                        >

                    <?php else: ?>

                        <img
                            id="faviconPreview"
                            class="image-preview"
                            alt="Favicon preview"
                            hidden
                        >

                    <?php endif; ?>

                </div>

                <input
                    type="file"
                    name="favicon"
                    id="faviconInput"
                    accept="image/png,image/jpeg,image/webp"
                >

                <small class="form-help">

                    Current image:
                    <?= escapeHtml($settings['favicon'] ?? 'Not uploaded') ?>

                </small>

                <small class="form-help">

                    Recommended size: 32 × 32 pixels.
                    PNG preferred.

                </small>

            </div>

        </div>

    </section>


    <!-- ======================================
         HEADER BUTTON
    ======================================= -->

    <section class="cms-card">

        <h2>Header Button Settings</h2>

        <div class="form-grid">

            <div class="form-group">

                <label>Button Text</label>

                <input
                    type="text"
                    name="header_button_text"
                    value="<?= escapeHtml($settings['header_button_text']) ?>"
                    maxlength="100"
                >

            </div>

            <div class="form-group">

                <label>Button Link</label>

                <input
                    type="text"
                    name="header_button_link"
                    value="<?= escapeHtml($settings['header_button_link']) ?>"
                    maxlength="500"
                    placeholder="#contact"
                >

                <small class="form-help">

                    Example: #contact or #services

                </small>

            </div>

        </div>

    </section>


    <!-- ======================================
         SEO SETTINGS
    ======================================= -->

    <section class="cms-card">

        <h2>SEO Settings</h2>

        <div class="form-grid">

            <div class="form-group full-width">

                <label>Meta Title</label>

                <input
                    type="text"
                    name="meta_title"
                    value="<?= escapeHtml($settings['meta_title']) ?>"
                    maxlength="255"
                >

                <small class="form-help">

                    Website title used by search engines.

                </small>

            </div>

            <div class="form-group full-width">

                <label>Meta Description</label>

                <textarea
                    name="meta_description"
                    rows="4"
                ><?= escapeHtml($settings['meta_description']) ?></textarea>

                <small class="form-help">

                    Short description of your business
                    for search engine results.

                </small>

            </div>

        </div>

    </section>


    <!-- ======================================
         WEBSITE STATUS
    ======================================= -->

    <section class="cms-card">

        <h2>Website Status</h2>

        <label class="checkbox-label">

            <input
                type="checkbox"
                name="is_active"
                value="1"
                <?= (int) $settings['is_active'] === 1
                    ? 'checked'
                    : '' ?>
            >

            <span>Website Settings Active</span>

        </label>

        <small class="form-help">

            Keep this enabled for normal website operation.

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
                href="/admin/pages/website-settings.php"
                class="secondary-button"
            >
                Cancel
            </a>

        </div>

        <?php if (!empty($settings['updated_at'])): ?>

            <p class="last-updated">

                Last updated:
                <?= escapeHtml($settings['updated_at']) ?>

            </p>

        <?php endif; ?>

    </section>

</form>


<!-- IMAGE PREVIEW JAVASCRIPT -->

<script>

    function setupImagePreview(inputId, previewId) {

        const input = document.getElementById(inputId);

        const preview = document.getElementById(previewId);

        let objectUrl = null;

        input.addEventListener('change', function () {

            const file = this.files[0];

            if (!file) {
                return;
            }

            if (file.size > 2 * 1024 * 1024) {

                alert('Image size must not exceed 2 MB.');

                this.value = '';

                return;

            }

            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
            }

            objectUrl = URL.createObjectURL(file);

            preview.src = objectUrl;

            preview.hidden = false;

        });

    }

    setupImagePreview(
        'logoInput',
        'logoPreview'
    );

    setupImagePreview(
        'faviconInput',
        'faviconPreview'
    );

</script>

<?php

require __DIR__ . '/../includes/footer.php';

?>
