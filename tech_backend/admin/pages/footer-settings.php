
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Footer Settings';
$pageUrl = '/admin/pages/footer-settings.php';

$error = '';
$success = $_SESSION['footer_settings_success'] ?? '';

unset($_SESSION['footer_settings_success']);


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function footerEscape($value): string
{
    return escapeHtml((string) ($value ?? ''));
}

function footerPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


// ==========================================
// GET EXISTING FOOTER SETTINGS
// ==========================================

$footer = $db->query(
    "SELECT *
     FROM footer_settings
     WHERE id = 1
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);

if (!$footer) {

    http_response_code(500);

    exit('Footer settings record was not found.');

}


// ==========================================
// FIELD CONFIGURATION
// ==========================================

$fields = [

    'company_name' => ['Company Name', 200],

    'description' => ['Company Description', 0],

    'phone' => ['Phone Number', 50],

    'phone_link' => ['Phone Link', 500],

    'email' => ['Email Address', 190],

    'email_link' => ['Email Link', 500],

    'address' => ['Company Address', 0],

    'copyright_text' => ['Copyright Text', 255],

    'background_color' => ['Background Color', 30]

];


// ==========================================
// SAVE FOOTER SETTINGS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken(footerPost('csrf_token'))) {

        $error = 'Invalid request. Please try again.';

    } else {

        $newImage = null;

        try {

            $data = [];

            foreach ($fields as $field => $config) {

                $data[$field] = footerPost($field);

            }

            $data['is_active'] =
                isset($_POST['is_active']) ? 1 : 0;

            $existingLogo = $footer['logo'];

            $footer = array_merge($footer, $data);


            // VALIDATE FIELD LENGTHS

            foreach ($fields as $field => $config) {

                $limit = $config[1];

                if (
                    $limit > 0
                    && mb_strlen($data[$field]) > $limit
                ) {

                    throw new RuntimeException(
                        $config[0] . ' is too long.'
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


            // COMPANY NAME

            if ($data['company_name'] === '') {

                throw new RuntimeException(
                    'Company name is required.'
                );

            }


            // EMAIL VALIDATION

            if (
                $data['email'] !== ''
                && !filter_var(
                    $data['email'],
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                throw new RuntimeException(
                    'Enter a valid email address.'
                );

            }


            // PHONE LINK VALIDATION

            if (
                $data['phone_link'] !== ''
                && !preg_match(
                    '/^tel:\+?[0-9][0-9().-]*$/D',
                    $data['phone_link']
                )
            ) {

                throw new RuntimeException(
                    'Phone link must use tel: followed by a valid number.'
                );

            }


            // EMAIL LINK VALIDATION

            if ($data['email_link'] !== '') {

                if (
                    !str_starts_with(
                        $data['email_link'],
                        'mailto:'
                    )
                    || !filter_var(
                        substr($data['email_link'], 7),
                        FILTER_VALIDATE_EMAIL
                    )
                ) {

                    throw new RuntimeException(
                        'Email link must use mailto: followed by a valid email.'
                    );

                }

            }


            // BACKGROUND COLOR VALIDATION

            if (
                !preg_match(
                    '/^#[0-9a-fA-F]{6}$/D',
                    $data['background_color']
                )
            ) {

                throw new RuntimeException(
                    'Select a valid background color.'
                );

            }


            // UPLOAD FOOTER LOGO

            $logo = uploadSettingsImage(
                'logo',
                $existingLogo
            );

            if (
                $logo !== null
                && $logo !== $existingLogo
            ) {

                $newImage = $logo;

            }

            if (
                isset($_POST['remove_logo'])
                && $newImage === null
            ) {

                $logo = null;

            }

            $data['logo'] = $logo;


            // UPDATE DATABASE

            $statement = $db->prepare(
                "UPDATE footer_settings
                 SET
                    company_name = :company_name,
                    logo = :logo,
                    description = :description,
                    phone = :phone,
                    phone_link = :phone_link,
                    email = :email,
                    email_link = :email_link,
                    address = :address,
                    copyright_text = :copyright_text,
                    background_color = :background_color,
                    is_active = :is_active
                 WHERE id = 1"
            );

            $statement->execute($data);

            $_SESSION['footer_settings_success'] =
                'Footer settings updated successfully.';

            header('Location: ' . $pageUrl);

            exit;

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

                : 'Unable to update footer settings.';

        }

    }

}


$backgroundColor = preg_match(
    '/^#[0-9a-fA-F]{6}$/D',
    (string) $footer['background_color']
)
    ? $footer['background_color']
    : '#18081f';


require __DIR__ . '/../includes/header.php';

?>


<div class="page-heading">

    <div>

        <h1>Footer Settings</h1>

        <p>
            Manage company information,
            contact details and footer appearance.
        </p>

    </div>

    <a
        href="/admin/pages/footer-links.php"
        class="primary-button"
    >
        Manage Footer Links
    </a>

</div>


<?php if ($success !== ''): ?>

    <div class="success-message">
        <?= footerEscape($success) ?>
    </div>

<?php endif; ?>


<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">
        <?= footerEscape($error) ?>
    </div>

<?php endif; ?>


<section class="cms-card">

    <div class="footer-admin-heading">

        <div>

            <h2>Company Information</h2>

            <p>
                Update the information displayed
                at the bottom of your website.
            </p>

        </div>

        <span class="navigation-status <?= (int) $footer['is_active'] === 1
            ? 'active-status'
            : 'inactive-status' ?>">

            <?= (int) $footer['is_active'] === 1
                ? 'Active'
                : 'Inactive' ?>

        </span>

    </div>


    <form
        method="POST"
        enctype="multipart/form-data"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= footerEscape(csrfToken()) ?>"
        >


        <div class="form-grid">

            <!-- COMPANY NAME -->

            <div class="form-group">

                <label for="company_name">
                    Company Name *
                </label>

                <input
                    type="text"
                    id="company_name"
                    name="company_name"
                    maxlength="200"
                    value="<?= footerEscape($footer['company_name']) ?>"
                    required
                >

            </div>


            <!-- LOGO -->

            <div class="form-group">

                <label for="logo">
                    Footer Logo
                </label>

                <div class="footer-logo-preview">

                    <img
                        id="footerLogoPreview"
                        alt="Footer logo"
                        <?php if (!empty($footer['logo'])): ?>
                            src="<?= footerEscape($footer['logo']) ?>"
                        <?php else: ?>
                            hidden
                        <?php endif; ?>
                    >

                    <span
                        id="footerLogoPlaceholder"
                        <?= !empty($footer['logo'])
                            ? 'hidden'
                            : '' ?>
                    >
                        No Logo Selected
                    </span>

                </div>

                <input
                    type="file"
                    id="logo"
                    name="logo"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small class="form-help">
                    JPG, PNG or WEBP. Maximum 2 MB.
                </small>

                <?php if (!empty($footer['logo'])): ?>

                    <label class="checkbox-label">

                        <input
                            type="checkbox"
                            name="remove_logo"
                            id="remove_logo"
                            value="1"
                        >

                        Remove existing logo

                    </label>

                <?php endif; ?>

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group full-width">

                <label for="description">
                    Company Description
                </label>

                <textarea
                    name="description"
                    id="description"
                    rows="5"
                ><?= footerEscape($footer['description']) ?></textarea>

            </div>

        </div>


        <h3 class="footer-form-heading">
            Contact Information
        </h3>


        <div class="form-grid">

            <!-- PHONE -->

            <div class="form-group">

                <label for="phone">
                    Phone Number
                </label>

                <input
                    type="text"
                    name="phone"
                    id="phone"
                    maxlength="50"
                    value="<?= footerEscape($footer['phone']) ?>"
                    placeholder="+91 98765 43210"
                >

            </div>


            <!-- PHONE LINK -->

            <div class="form-group">

                <label for="phone_link">
                    Click-to-Call Link
                </label>

                <input
                    type="text"
                    name="phone_link"
                    id="phone_link"
                    maxlength="500"
                    value="<?= footerEscape($footer['phone_link']) ?>"
                    placeholder="tel:+919876543210"
                >

                <small class="form-help">
                    Opens the phone dialer when clicked.
                </small>

                <button
                    type="button"
                    class="secondary-button footer-generate-button"
                    id="generatePhoneLink"
                >
                    Generate Phone Link
                </button>

            </div>


            <!-- EMAIL -->

            <div class="form-group">

                <label for="email">
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    id="email"
                    maxlength="190"
                    value="<?= footerEscape($footer['email']) ?>"
                >

            </div>


            <!-- EMAIL LINK -->

            <div class="form-group">

                <label for="email_link">
                    Click-to-Email Link
                </label>

                <input
                    type="text"
                    name="email_link"
                    id="email_link"
                    maxlength="500"
                    value="<?= footerEscape($footer['email_link']) ?>"
                    placeholder="mailto:info@example.com"
                >

                <small class="form-help">
                    Opens the customer's email application.
                </small>

                <button
                    type="button"
                    class="secondary-button footer-generate-button"
                    id="generateEmailLink"
                >
                    Generate Email Link
                </button>

            </div>


            <!-- ADDRESS -->

            <div class="form-group full-width">

                <label for="address">
                    Company Address
                </label>

                <textarea
                    name="address"
                    id="address"
                    rows="4"
                ><?= footerEscape($footer['address']) ?></textarea>

            </div>

        </div>


        <h3 class="footer-form-heading">
            Footer Appearance
        </h3>


        <div class="form-grid">

            <!-- COPYRIGHT -->

            <div class="form-group">

                <label for="copyright_text">
                    Copyright Text
                </label>

                <input
                    type="text"
                    name="copyright_text"
                    id="copyright_text"
                    maxlength="255"
                    value="<?= footerEscape($footer['copyright_text']) ?>"
                >

            </div>


            <!-- BACKGROUND COLOR -->

            <div class="form-group">

                <label for="background_color">
                    Background Color
                </label>

                <div class="footer-color-control">

                    <input
                        type="color"
                        name="background_color"
                        id="background_color"
                        value="<?= footerEscape($backgroundColor) ?>"
                    >

                    <span id="footerColorValue">
                        <?= footerEscape($backgroundColor) ?>
                    </span>

                </div>

            </div>


            <!-- VISIBILITY -->

            <div class="form-group full-width">

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= (int) $footer['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    Show Footer on Website

                </label>

            </div>

        </div>


        <!-- LIVE PREVIEW -->

        <h3 class="footer-form-heading">
            Live Footer Preview
        </h3>

        <div
            class="footer-live-preview"
            id="footerLivePreview"
        >

            <div class="footer-preview-grid">

                <div>

                    <img
                        id="footerLiveLogo"
                        class="footer-live-logo"
                        alt="Company logo"
                        hidden
                    >

                    <h2 id="footerLiveName"></h2>

                    <p id="footerLiveDescription"></p>

                </div>

                <div>

                    <h3>Contact Us</h3>

                    <p id="footerLivePhone"></p>

                    <p id="footerLiveEmail"></p>

                    <p id="footerLiveAddress"></p>

                </div>

            </div>

            <div
                class="footer-preview-copyright"
                id="footerLiveCopyright"
            ></div>

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >
                Save Footer Settings
            </button>

            <a
                href="<?= footerEscape($pageUrl) ?>"
                class="secondary-button"
            >
                Cancel
            </a>

        </div>


        <p class="last-updated">

            Last updated:
            <?= footerEscape($footer['updated_at']) ?>

        </p>

    </form>

</section>


<script>

    const footerField = (id) =>
        document.getElementById(id);


    // GENERATE PHONE LINK

    footerField('generatePhoneLink')
        .addEventListener('click', function () {

            const phone = footerField('phone')
                .value.trim()
                .replace(/[\s().-]/g, '');

            if (!/^\+?[0-9]+$/.test(phone)) {

                alert('Enter a valid phone number first.');

                return;

            }

            footerField('phone_link').value =
                'tel:' + phone;

        });


    // GENERATE EMAIL LINK

    footerField('generateEmailLink')
        .addEventListener('click', function () {

            const email = footerField('email')
                .value.trim();

            if (
                !email
                || !footerField('email').checkValidity()
            ) {

                alert('Enter a valid email address first.');

                return;

            }

            footerField('email_link').value =
                'mailto:' + email;

        });


    // LIVE CONTENT PREVIEW

    function updateFooterPreview() {

        const fields = {

            company_name: 'footerLiveName',

            description: 'footerLiveDescription',

            phone: 'footerLivePhone',

            email: 'footerLiveEmail',

            address: 'footerLiveAddress',

            copyright_text: 'footerLiveCopyright'

        };

        Object.entries(fields).forEach(
            ([inputId, previewId]) => {

                footerField(previewId).textContent =
                    footerField(inputId).value;

            }
        );

        const color =
            footerField('background_color').value;

        footerField('footerLivePreview')
            .style.backgroundColor = color;

        footerField('footerColorValue')
            .textContent = color;

    }

    [

        'company_name',

        'description',

        'phone',

        'email',

        'address',

        'copyright_text',

        'background_color'

    ].forEach(id => {

        footerField(id).addEventListener(
            'input',
            updateFooterPreview
        );

    });


    // LOGO PREVIEW

    const logoPreview =
        footerField('footerLogoPreview');

    const originalLogo =
        logoPreview.getAttribute('src');

    const removeLogo =
        footerField('remove_logo');

    let footerObjectUrl = null;


    function showFooterLogo(url) {

        const liveLogo =
            footerField('footerLiveLogo');

        if (url) {

            logoPreview.src = url;

            liveLogo.src = url;

            logoPreview.hidden = false;

            liveLogo.hidden = false;

            footerField(
                'footerLogoPlaceholder'
            ).hidden = true;

        } else {

            logoPreview.removeAttribute('src');

            liveLogo.removeAttribute('src');

            logoPreview.hidden = true;

            liveLogo.hidden = true;

            footerField(
                'footerLogoPlaceholder'
            ).hidden = false;

        }

    }


    footerField('logo').addEventListener(
        'change',
        function () {

            if (footerObjectUrl) {

                URL.revokeObjectURL(footerObjectUrl);

                footerObjectUrl = null;

            }

            const file = this.files[0];

            if (!file) {

                showFooterLogo(
                    removeLogo && removeLogo.checked
                        ? null
                        : originalLogo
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

                showFooterLogo(
                    removeLogo && removeLogo.checked
                        ? null
                        : originalLogo
                );

                return;

            }

            if (removeLogo) {

                removeLogo.checked = false;

            }

            footerObjectUrl =
                URL.createObjectURL(file);

            showFooterLogo(footerObjectUrl);

        }
    );


    if (removeLogo) {

        removeLogo.addEventListener(
            'change',
            function () {

                if (this.checked) {

                    footerField('logo').value = '';

                    if (footerObjectUrl) {

                        URL.revokeObjectURL(
                            footerObjectUrl
                        );

                        footerObjectUrl = null;

                    }

                    showFooterLogo(null);

                } else {

                    showFooterLogo(originalLogo);

                }

            }
        );

    }


    showFooterLogo(originalLogo);

    updateFooterPreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
