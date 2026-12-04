
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Promotion Banner Management';
$pageUrl = '/admin/pages/promotion.php';

$error = '';
$success = '';


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function promoEscape($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function promoPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function validPromoLink(string $link): bool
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
// GET EXISTING PROMOTION SECTION
// ==========================================

$promotion = $db->query(
    "SELECT *
     FROM promotion_section
     WHERE id = 1
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);


if (!$promotion) {

    http_response_code(500);

    exit('Promotion section was not found.');

}


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['promotion_success'])) {

    $success = $_SESSION['promotion_success'];

    unset($_SESSION['promotion_success']);

}


// ==========================================
// HANDLE FORM SUBMISSION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken(promoPost('csrf_token'))) {

        $error = 'Invalid request. Please try again.';

    } else {

        // FIELD LENGTHS

        $fields = [

            'badge_text' => 150,

            'title' => 255,

            'highlighted_title' => 255,

            'button_text' => 100,

            'button_link' => 500,

            'additional_text' => 255

        ];

        $data = [];


        foreach ($fields as $field => $limit) {

            $value = promoPost($field);

            $data[$field] = $value;

            if (
                mb_strlen($value) > $limit
                && $error === ''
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


        $data['description'] =
            promoPost('description');

        $data['is_active'] =
            isset($_POST['is_active']) ? 1 : 0;


        // KEEP EXISTING IMAGE

        $existingImage =
            $promotion['background_image'];


        // PRESERVE FORM VALUES

        $promotion = array_merge(
            $promotion,
            $data
        );


        // ==================================
        // VALIDATION
        // ==================================

        if ($error === '') {

            if ($data['title'] === '') {

                $error = 'Main title is required.';

            } elseif (
                strlen($data['description']) > 65535
            ) {

                $error = 'Description is too long.';

            } elseif (
                !validPromoLink($data['button_link'])
            ) {

                $error = 'Enter a valid button link.';

            } elseif (
                $data['button_text'] !== ''
                && $data['button_link'] === ''
            ) {

                $error = 'Button link is required when button text is provided.';

            }

        }


        // ==================================
        // UPDATE PROMOTION SECTION
        // ==================================

        if ($error === '') {

            $newImage = null;

            try {

                // UPLOAD BACKGROUND IMAGE

                $backgroundImage =
                    uploadSettingsImage(
                        'background_image',
                        $existingImage
                    );


                if (
                    $backgroundImage !== null
                    && $backgroundImage !== $existingImage
                ) {

                    $newImage = $backgroundImage;

                }


                $data['background_image'] =
                    $backgroundImage;


                // UPDATE DATABASE

                $statement = $db->prepare(
                    "UPDATE promotion_section
                     SET
                        badge_text = :badge_text,
                        title = :title,
                        highlighted_title = :highlighted_title,
                        description = :description,
                        background_image = :background_image,
                        button_text = :button_text,
                        button_link = :button_link,
                        additional_text = :additional_text,
                        is_active = :is_active
                     WHERE id = 1"
                );


                $statement->execute($data);


                // SUCCESS MESSAGE

                $_SESSION['promotion_success'] =
                    'Promotion banner updated successfully.';


                header('Location: ' . $pageUrl);

                exit;


            } catch (Throwable $exception) {

                // REMOVE NEW IMAGE IF SAVE FAILS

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
                        : 'Unable to update promotion banner.';

            }

        }

    }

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

        <h1>Promotion Banner Management</h1>

        <p>
            Manage promotional content, background
            image, call-to-action button and visibility.
        </p>

    </div>

    <span
        class="promotion-status <?= (int) $promotion['is_active'] === 1
            ? 'promotion-active'
            : 'promotion-inactive' ?>"
    >

        <?= (int) $promotion['is_active'] === 1
            ? 'Active Section'
            : 'Inactive Section' ?>

    </span>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= promoEscape($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= promoEscape($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     PROMOTION FORM
=========================================== -->

<section class="cms-card">

    <h2>Promotion Banner Content</h2>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= promoEscape($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= promoEscape(csrfToken()) ?>"
        >


        <!-- ==================================
             MAIN CONTENT
        =================================== -->

        <h3 class="promotion-form-heading">

            Main Content

        </h3>

        <div class="form-grid">

            <!-- BADGE TEXT -->

            <div class="form-group full-width">

                <label for="promo_badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="promo_badge_text"
                    name="badge_text"
                    maxlength="150"
                    value="<?= promoEscape($promotion['badge_text']) ?>"
                    placeholder="HAVE A QUESTION?"
                >

            </div>


            <!-- MAIN TITLE -->

            <div class="form-group">

                <label for="promo_title">

                    Main Title *

                </label>

                <input
                    type="text"
                    id="promo_title"
                    name="title"
                    maxlength="255"
                    value="<?= promoEscape($promotion['title']) ?>"
                    placeholder="Let's talk"
                    required
                >

            </div>


            <!-- HIGHLIGHTED TITLE -->

            <div class="form-group">

                <label for="promo_highlighted_title">

                    Highlighted Title

                </label>

                <input
                    type="text"
                    id="promo_highlighted_title"
                    name="highlighted_title"
                    maxlength="255"
                    value="<?= promoEscape($promotion['highlighted_title']) ?>"
                    placeholder="computers."
                >

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group full-width">

                <label for="promo_description">

                    Description

                </label>

                <textarea
                    id="promo_description"
                    name="description"
                    rows="5"
                    placeholder="Enter promotion description"
                ><?= promoEscape($promotion['description']) ?></textarea>

            </div>


            <!-- ADDITIONAL TEXT -->

            <div class="form-group full-width">

                <label for="promo_additional_text">

                    Additional Text

                </label>

                <input
                    type="text"
                    id="promo_additional_text"
                    name="additional_text"
                    maxlength="255"
                    value="<?= promoEscape($promotion['additional_text']) ?>"
                    placeholder="Products · Accessories · Service"
                >

                <small class="form-help">

                    Additional information displayed
                    below the main banner content.

                </small>

            </div>

        </div>


        <!-- ==================================
             BACKGROUND IMAGE
        =================================== -->

        <h3 class="promotion-form-heading">

            Background Image

        </h3>


        <div class="form-group">

            <div class="promotion-image-preview">

                <img
                    id="promoImagePreview"
                    alt="Promotion background preview"
                    <?php if (!empty($promotion['background_image'])): ?>
                        src="<?= promoEscape($promotion['background_image']) ?>"
                    <?php else: ?>
                        hidden
                    <?php endif; ?>
                >

                <div
                    id="promoImagePlaceholder"
                    class="promotion-image-placeholder"
                    <?= !empty($promotion['background_image'])
                        ? 'hidden'
                        : '' ?>
                >

                    <svg
                        width="48"
                        height="48"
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

                    <p>No background image selected</p>

                </div>

            </div>


            <label for="promo_background_image">

                Upload Background Image

            </label>

            <input
                type="file"
                id="promo_background_image"
                name="background_image"
                accept="image/jpeg,image/png,image/webp"
            >

            <small class="form-help">

                Allowed formats: JPG, PNG and WEBP.
                Maximum file size: 2 MB.

            </small>

            <small class="form-help">

                Recommended image size: 1920 × 600 pixels.

            </small>

            <small class="form-help">

                Leave empty to keep the existing image.

            </small>


            <?php if (!empty($promotion['background_image'])): ?>

                <small class="form-help">

                    Current image:

                    <?= promoEscape(
                        $promotion['background_image']
                    ) ?>

                </small>

            <?php endif; ?>

        </div>


        <!-- ==================================
             BUTTON SETTINGS
        =================================== -->

        <h3 class="promotion-form-heading">

            Call-to-Action Button

        </h3>


        <div class="form-grid">

            <div class="form-group">

                <label for="promo_button_text">

                    Button Text

                </label>

                <input
                    type="text"
                    id="promo_button_text"
                    name="button_text"
                    maxlength="100"
                    value="<?= promoEscape($promotion['button_text']) ?>"
                    placeholder="Get in Touch"
                >

            </div>


            <div class="form-group">

                <label for="promo_button_link">

                    Button Link

                </label>

                <input
                    type="text"
                    id="promo_button_link"
                    name="button_link"
                    maxlength="500"
                    value="<?= promoEscape($promotion['button_link']) ?>"
                    placeholder="#contact"
                >

                <small class="form-help">

                    Examples: #contact, #products,
                    #services or https://example.com

                </small>

            </div>

        </div>


        <!-- ==================================
             SECTION VISIBILITY
        =================================== -->

        <h3 class="promotion-form-heading">

            Section Visibility

        </h3>


        <div class="form-group">

            <label class="checkbox-label">

                <input
                    type="checkbox"
                    id="promo_is_active"
                    name="is_active"
                    value="1"
                    <?= (int) $promotion['is_active'] === 1
                        ? 'checked'
                        : '' ?>
                >

                <span>Show Promotion Banner</span>

            </label>

            <small class="form-help">

                Uncheck to hide this section from
                the website after API integration.

            </small>

        </div>


        <!-- ==================================
             LIVE BANNER PREVIEW
        =================================== -->

        <h3 class="promotion-form-heading">

            Live Banner Preview

        </h3>


        <div
            class="promotion-live-preview"
            id="promoLivePreview"
        >

            <img
                class="promotion-preview-background"
                id="promoPreviewBackground"
                alt=""
                <?php if (!empty($promotion['background_image'])): ?>
                    src="<?= promoEscape($promotion['background_image']) ?>"
                <?php else: ?>
                    hidden
                <?php endif; ?>
            >

            <div class="promotion-preview-overlay"></div>

            <div class="promotion-preview-content">

                <span
                    class="promotion-preview-badge"
                    id="promoPreviewBadge"
                >

                    <?= promoEscape($promotion['badge_text']) ?>

                </span>


                <h2>

                    <span id="promoPreviewTitle">

                        <?= promoEscape($promotion['title']) ?>

                    </span>

                    <span
                        id="promoPreviewHighlightedTitle"
                        class="promotion-highlight"
                    >

                        <?= promoEscape($promotion['highlighted_title']) ?>

                    </span>

                </h2>


                <p id="promoPreviewDescription">

                    <?= promoEscape($promotion['description']) ?>

                </p>


                <div
                    class="promotion-preview-button"
                    id="promoPreviewButton"
                >

                    <span id="promoPreviewButtonText">

                        <?= promoEscape($promotion['button_text']) ?>

                    </span>

                    <svg
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >

                        <path d="M5 12h14"/>

                        <path d="m12 5 7 7-7 7"/>

                    </svg>

                </div>


                <div
                    class="promotion-preview-additional"
                    id="promoPreviewAdditional"
                >

                    <?= promoEscape($promotion['additional_text']) ?>

                </div>

            </div>

        </div>


        <div class="promotion-preview-information">

            <span id="promoPreviewLink"></span>

            <span id="promoPreviewStatus"></span>

        </div>

        <small class="form-help">

            This is an approximate banner preview.
            Your React website design is not changed.

        </small>


        <!-- ==================================
             SAVE BUTTONS
        =================================== -->

        <div class="form-actions promotion-save-actions">

            <button
                type="submit"
                class="primary-button"
            >

                Save Promotion Banner

            </button>

            <a
                href="<?= promoEscape($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>


        <p class="last-updated">

            Last updated:

            <?= promoEscape($promotion['updated_at']) ?>

        </p>

    </form>

</section>


<!-- ==========================================
     JAVASCRIPT
=========================================== -->

<script>

    // ======================================
    // BACKGROUND IMAGE PREVIEW
    // ======================================

    const promoImageInput =
        document.getElementById(
            'promo_background_image'
        );

    const promoImagePreview =
        document.getElementById(
            'promoImagePreview'
        );

    const promoImagePlaceholder =
        document.getElementById(
            'promoImagePlaceholder'
        );

    const promoPreviewBackground =
        document.getElementById(
            'promoPreviewBackground'
        );


    const originalPromoImage =
        promoImagePreview.getAttribute('src');

    let promoObjectUrl = null;


    function showPromoImage(url) {

        if (url) {

            promoImagePreview.src = url;

            promoImagePreview.hidden = false;

            promoImagePlaceholder.hidden = true;

            promoPreviewBackground.src = url;

            promoPreviewBackground.hidden = false;

        } else {

            promoImagePreview.removeAttribute('src');

            promoImagePreview.hidden = true;

            promoImagePlaceholder.hidden = false;

            promoPreviewBackground.removeAttribute('src');

            promoPreviewBackground.hidden = true;

        }

    }


    promoImageInput.addEventListener(
        'change',
        function () {

            if (promoObjectUrl) {

                URL.revokeObjectURL(
                    promoObjectUrl
                );

                promoObjectUrl = null;

            }


            const file = this.files[0];


            if (!file) {

                showPromoImage(originalPromoImage);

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
                    'Please select a JPG, PNG or WEBP image up to 2 MB.'
                );

                this.value = '';

                showPromoImage(originalPromoImage);

                return;

            }


            promoObjectUrl =
                URL.createObjectURL(file);

            showPromoImage(promoObjectUrl);

        }
    );


    // ======================================
    // LIVE CONTENT PREVIEW
    // ======================================

    const promoFields = {

        badge: document.getElementById(
            'promo_badge_text'
        ),

        title: document.getElementById(
            'promo_title'
        ),

        highlightedTitle: document.getElementById(
            'promo_highlighted_title'
        ),

        description: document.getElementById(
            'promo_description'
        ),

        additional: document.getElementById(
            'promo_additional_text'
        ),

        buttonText: document.getElementById(
            'promo_button_text'
        ),

        buttonLink: document.getElementById(
            'promo_button_link'
        ),

        isActive: document.getElementById(
            'promo_is_active'
        )

    };


    function updatePromoPreview() {

        const badge =
            document.getElementById(
                'promoPreviewBadge'
            );

        badge.textContent =
            promoFields.badge.value.trim();

        badge.hidden =
            promoFields.badge.value.trim() === '';


        document.getElementById(
            'promoPreviewTitle'
        ).textContent =
            promoFields.title.value.trim()
            || 'Main Title';


        document.getElementById(
            'promoPreviewHighlightedTitle'
        ).textContent =
            promoFields.highlightedTitle.value.trim();


        document.getElementById(
            'promoPreviewDescription'
        ).textContent =
            promoFields.description.value.trim();


        document.getElementById(
            'promoPreviewAdditional'
        ).textContent =
            promoFields.additional.value.trim();


        document.getElementById(
            'promoPreviewButtonText'
        ).textContent =
            promoFields.buttonText.value.trim();


        document.getElementById(
            'promoPreviewButton'
        ).hidden =
            promoFields.buttonText.value.trim() === '';


        document.getElementById(
            'promoPreviewLink'
        ).textContent =
            'Button Link: '
            + (
                promoFields.buttonLink.value.trim()
                || 'Not configured'
            );


        const status =
            document.getElementById(
                'promoPreviewStatus'
            );


        status.textContent =
            promoFields.isActive.checked
                ? 'Section Active'
                : 'Section Inactive';


        status.className =
            promoFields.isActive.checked
                ? 'promo-preview-active'
                : 'promo-preview-inactive';


        document.getElementById(
            'promoLivePreview'
        ).classList.toggle(
            'promotion-preview-disabled',
            !promoFields.isActive.checked
        );

    }


    Object.values(promoFields).forEach(
        function (field) {

            field.addEventListener(
                'input',
                updatePromoPreview
            );

            field.addEventListener(
                'change',
                updatePromoPreview
            );

        }
    );


    updatePromoPreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
