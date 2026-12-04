
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Computer Solutions Management';
$pageUrl = '/admin/pages/solutions.php';

$error = '';
$success = '';


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function solutionEscape($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function solutionPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function validSolutionLink(string $link): bool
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
     FROM solutions_section
     WHERE id = 1
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);


if (!$section) {

    http_response_code(500);

    exit('Computer Solutions section was not found.');

}


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['solutions_success'])) {

    $success = $_SESSION['solutions_success'];

    unset($_SESSION['solutions_success']);

}


// ==========================================
// SAVE SECTION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken(solutionPost('csrf_token'))) {

        $error = 'Invalid request. Please try again.';

    } else {

        $fields = [

            'badge_text' => 150,

            'title' => 255,

            'highlighted_title' => 255,

            'button_text' => 100,

            'button_link' => 500

        ];

        $data = [];

        foreach ($fields as $field => $limit) {

            $value = solutionPost($field);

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
            solutionPost('description');

        $data['is_active'] =
            isset($_POST['is_active']) ? 1 : 0;


        // PRESERVE EXISTING IMAGES

        $existingImage = $section['image'];

        $existingBackgroundImage =
            $section['background_image'];


        // PRESERVE FORM VALUES

        $section = array_merge($section, $data);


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
                !validSolutionLink($data['button_link'])
            ) {

                $error = 'Enter a valid button link.';

            }

        }


        // ==================================
        // UPDATE DATABASE
        // ==================================

        if ($error === '') {

            $newUploads = [];

            try {

                // UPLOAD MAIN IMAGE

                $image = uploadSettingsImage(
                    'image',
                    $existingImage
                );

                if (
                    $image !== null
                    && $image !== $existingImage
                ) {

                    $newUploads[] = $image;

                }


                // UPLOAD BACKGROUND IMAGE

                $backgroundImage = uploadSettingsImage(
                    'background_image',
                    $existingBackgroundImage
                );

                if (
                    $backgroundImage !== null
                    && $backgroundImage !==
                        $existingBackgroundImage
                ) {

                    $newUploads[] = $backgroundImage;

                }


                $data['image'] = $image;

                $data['background_image'] =
                    $backgroundImage;


                // UPDATE EXISTING RECORD

                $statement = $db->prepare(
                    "UPDATE solutions_section
                     SET
                        badge_text = :badge_text,
                        title = :title,
                        highlighted_title = :highlighted_title,
                        description = :description,
                        image = :image,
                        background_image = :background_image,
                        button_text = :button_text,
                        button_link = :button_link,
                        is_active = :is_active
                     WHERE id = 1"
                );

                $statement->execute($data);


                $_SESSION['solutions_success'] =
                    'Computer Solutions section updated successfully.';


                header('Location: ' . $pageUrl);

                exit;

            } catch (Throwable $exception) {

                // REMOVE NEW UPLOADS IF SAVING FAILS

                foreach ($newUploads as $uploadedImage) {

                    $path =
                        __DIR__
                        . '/../../uploads/settings/'
                        . basename($uploadedImage);

                    if (is_file($path)) {

                        unlink($path);

                    }

                }

                error_log($exception->getMessage());

                $error =
                    $exception instanceof RuntimeException
                    && !($exception instanceof PDOException)
                        ? $exception->getMessage()
                        : 'Unable to update Computer Solutions section.';

            }

        }

    }

}


// ==========================================
// ADMIN HEADER
// ==========================================

require __DIR__ . '/../includes/header.php';

?>


<div class="page-heading">

    <div>

        <h1>Computer Solutions Management</h1>

        <p>
            Manage Computer Solutions section content,
            images, buttons and visibility.
        </p>

    </div>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= solutionEscape($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= solutionEscape($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     SECTION STATUS
=========================================== -->

<div class="solutions-status-card">

    <div>

        <h3>Computer Solutions Section</h3>

        <p>Current website visibility</p>

    </div>

    <span class="navigation-status <?= (int) $section['is_active'] === 1
        ? 'active-status'
        : 'inactive-status' ?>">

        <?= (int) $section['is_active'] === 1
            ? 'Active'
            : 'Inactive' ?>

    </span>

</div>


<!-- ==========================================
     MAIN FORM
=========================================== -->

<section class="cms-card">

    <h2>Computer Solutions Content</h2>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= solutionEscape($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= solutionEscape(csrfToken()) ?>"
        >


        <!-- ==================================
             MAIN CONTENT
        =================================== -->

        <h3 class="solutions-form-heading">

            Main Content

        </h3>

        <div class="form-grid">

            <div class="form-group full-width">

                <label for="solutions_badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="solutions_badge_text"
                    name="badge_text"
                    maxlength="150"
                    value="<?= solutionEscape($section['badge_text']) ?>"
                    placeholder="Optional badge text"
                >

            </div>


            <div class="form-group">

                <label for="solutions_title">

                    Main Title *

                </label>

                <input
                    type="text"
                    id="solutions_title"
                    name="title"
                    maxlength="255"
                    value="<?= solutionEscape($section['title']) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="solutions_highlighted_title">

                    Highlighted Title

                </label>

                <input
                    type="text"
                    id="solutions_highlighted_title"
                    name="highlighted_title"
                    maxlength="255"
                    value="<?= solutionEscape($section['highlighted_title']) ?>"
                    placeholder="Optional highlighted title"
                >

            </div>


            <div class="form-group full-width">

                <label for="solutions_description">

                    Description

                </label>

                <textarea
                    id="solutions_description"
                    name="description"
                    rows="6"
                    placeholder="Enter section description"
                ><?= solutionEscape($section['description']) ?></textarea>

            </div>

        </div>


        <!-- ==================================
             IMAGE SETTINGS
        =================================== -->

        <h3 class="solutions-form-heading">

            Image Settings

        </h3>

        <div class="form-grid">

            <?php

            $imageFields = [

                'image' => 'Main Image',

                'background_image' => 'Background Image'

            ];

            ?>

            <?php foreach ($imageFields as $field => $label): ?>

                <div class="form-group">

                    <label for="solutions_<?= solutionEscape($field) ?>">

                        <?= solutionEscape($label) ?>

                    </label>


                    <div
                        class="solutions-image-preview"
                        data-image-container="<?= solutionEscape($field) ?>"
                    >

                        <img
                            data-preview-image
                            alt="<?= solutionEscape($label) ?> preview"
                            <?php if (!empty($section[$field])): ?>
                                src="<?= solutionEscape($section[$field]) ?>"
                            <?php else: ?>
                                hidden
                            <?php endif; ?>
                        >


                        <div
                            class="solutions-image-placeholder"
                            data-image-placeholder
                            <?= !empty($section[$field])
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

                            <p>No image selected</p>

                        </div>

                    </div>


                    <input
                        type="file"
                        id="solutions_<?= solutionEscape($field) ?>"
                        name="<?= solutionEscape($field) ?>"
                        accept="image/jpeg,image/png,image/webp"
                        data-solution-upload="<?= solutionEscape($field) ?>"
                    >


                    <small class="form-help">

                        JPG, PNG or WEBP. Maximum 2 MB.

                    </small>


                    <small class="form-help">

                        Leave empty to keep the existing image.

                    </small>


                    <?php if (!empty($section[$field])): ?>

                        <small class="form-help">

                            Current image:
                            <?= solutionEscape($section[$field]) ?>

                        </small>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>


        <!-- ==================================
             BUTTON SETTINGS
        =================================== -->

        <h3 class="solutions-form-heading">

            Button Settings

        </h3>

        <div class="form-grid">

            <div class="form-group">

                <label for="solutions_button_text">

                    Button Text

                </label>

                <input
                    type="text"
                    id="solutions_button_text"
                    name="button_text"
                    maxlength="100"
                    value="<?= solutionEscape($section['button_text']) ?>"
                    placeholder="Example: Get in Touch"
                >

            </div>


            <div class="form-group">

                <label for="solutions_button_link">

                    Button Link

                </label>

                <input
                    type="text"
                    id="solutions_button_link"
                    name="button_link"
                    maxlength="500"
                    value="<?= solutionEscape($section['button_link']) ?>"
                    placeholder="#contact"
                >

                <small class="form-help">

                    Example: #contact, #products or a website URL.

                </small>

            </div>

        </div>


        <!-- ==================================
             LIVE CONTENT PREVIEW
        =================================== -->

        <h3 class="solutions-form-heading">

            Live Content Preview

        </h3>

        <div class="solutions-content-preview">

            <span
                id="solutionPreviewBadge"
                class="solutions-preview-badge"
                hidden
            ></span>


            <h2>

                <span id="solutionPreviewTitle"></span>

                <span
                    id="solutionPreviewHighlightedTitle"
                    class="solutions-preview-highlight"
                ></span>

            </h2>


            <p
                id="solutionPreviewDescription"
                hidden
            ></p>


            <span
                id="solutionPreviewButton"
                class="solutions-preview-button"
                hidden
            ></span>

        </div>


        <!-- ==================================
             SECTION VISIBILITY
        =================================== -->

        <h3 class="solutions-form-heading">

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

                <span>Show Computer Solutions Section</span>

            </label>

            <small class="form-help">

                Uncheck to mark this section as inactive.

            </small>

        </div>


        <!-- ==================================
             SAVE BUTTONS
        =================================== -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                Save Computer Solutions Section

            </button>


            <a
                href="<?= solutionEscape($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>


        <p class="last-updated">

            Last updated:
            <?= solutionEscape($section['updated_at']) ?>

        </p>

    </form>

</section>


<!-- ==========================================
     JAVASCRIPT
=========================================== -->

<script>

    // ======================================
    // IMAGE UPLOAD PREVIEW
    // ======================================

    document.querySelectorAll(
        '[data-solution-upload]'
    ).forEach(function (input) {

        const field = input.dataset.solutionUpload;

        const container = document.querySelector(
            '[data-image-container="' + field + '"]'
        );

        const preview = container.querySelector(
            '[data-preview-image]'
        );

        const placeholder = container.querySelector(
            '[data-image-placeholder]'
        );

        const originalImage =
            preview.getAttribute('src');

        let previewUrl = null;


        function showImage(url) {

            if (url) {

                preview.src = url;

                preview.hidden = false;

                placeholder.hidden = true;

            } else {

                preview.removeAttribute('src');

                preview.hidden = true;

                placeholder.hidden = false;

            }

        }


        input.addEventListener(
            'change',
            function () {

                if (previewUrl) {

                    URL.revokeObjectURL(previewUrl);

                    previewUrl = null;

                }

                const file = this.files[0];

                if (!file) {

                    showImage(originalImage);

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

                    showImage(originalImage);

                    return;

                }

                previewUrl =
                    URL.createObjectURL(file);

                showImage(previewUrl);

            }
        );

    });


    // ======================================
    // LIVE CONTENT PREVIEW
    // ======================================

    const solutionBadge =
        document.getElementById('solutions_badge_text');

    const solutionTitle =
        document.getElementById('solutions_title');

    const solutionHighlightedTitle =
        document.getElementById(
            'solutions_highlighted_title'
        );

    const solutionDescription =
        document.getElementById(
            'solutions_description'
        );

    const solutionButton =
        document.getElementById(
            'solutions_button_text'
        );


    function updateSolutionPreview() {

        const badge =
            document.getElementById(
                'solutionPreviewBadge'
            );

        badge.textContent =
            solutionBadge.value.trim();

        badge.hidden =
            badge.textContent === '';


        document.getElementById(
            'solutionPreviewTitle'
        ).textContent =
            solutionTitle.value.trim()
            || 'Main Title';


        document.getElementById(
            'solutionPreviewHighlightedTitle'
        ).textContent =
            solutionHighlightedTitle.value.trim();


        const description =
            document.getElementById(
                'solutionPreviewDescription'
            );

        description.textContent =
            solutionDescription.value.trim();

        description.hidden =
            description.textContent === '';


        const button =
            document.getElementById(
                'solutionPreviewButton'
            );

        button.textContent =
            solutionButton.value.trim();

        button.hidden =
            button.textContent === '';

    }


    [

        solutionBadge,

        solutionTitle,

        solutionHighlightedTitle,

        solutionDescription,

        solutionButton

    ].forEach(function (element) {

        element.addEventListener(
            'input',
            updateSolutionPreview
        );

    });


    updateSolutionPreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
