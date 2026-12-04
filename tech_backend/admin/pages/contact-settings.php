
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Contact Settings Management';
$pageUrl = '/admin/pages/contact-settings.php';

$error = '';
$success = '';


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function contactEscape($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function contactPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function validContactMapUrl(string $url): bool
{
    if ($url === '') {
        return true;
    }

    if (
        preg_match('/[\x00-\x20\x7F]/', $url)
        || str_contains($url, '\\')
    ) {
        return false;
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    return strtolower(
        parse_url($url, PHP_URL_SCHEME) ?? ''
    ) === 'https';
}


// ==========================================
// GET EXISTING CONTACT SECTION
// ==========================================

$contact = $db->query(
    "SELECT *
     FROM contact_section
     WHERE id = 1
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);


if (!$contact) {

    http_response_code(500);

    exit('Contact section was not found.');

}


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['contact_settings_success'])) {

    $success = $_SESSION['contact_settings_success'];

    unset($_SESSION['contact_settings_success']);

}


// ==========================================
// HANDLE FORM SUBMISSION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken(contactPost('csrf_token'))) {

        $error = 'Invalid request. Please try again.';

    } else {

        // VARCHAR FIELD LENGTHS

        $fields = [

            'badge_text' => 150,

            'title' => 255,

            'highlighted_title' => 255,

            'phone' => 50,

            'email' => 190,

            'working_hours' => 255,

            'whatsapp_number' => 50,

            'form_title' => 200,

            'button_text' => 100,

            'success_message' => 500

        ];

        $data = [];


        foreach ($fields as $field => $limit) {

            $value = contactPost($field);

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


        // TEXT FIELDS

        $textFields = [

            'description',

            'address',

            'map_url',

            'form_description'

        ];


        foreach ($textFields as $field) {

            $data[$field] = contactPost($field);

            if (
                strlen($data[$field]) > 65535
                && $error === ''
            ) {

                $error =
                    ucwords(
                        str_replace('_', ' ', $field)
                    )
                    . ' is too long.';

            }

        }


        // SECTION VISIBILITY

        $data['is_active'] =
            isset($_POST['is_active']) ? 1 : 0;


        // PRESERVE EXISTING IMAGE

        $existingImage = $contact['image'];


        // PRESERVE SUBMITTED VALUES

        $contact = array_merge(
            $contact,
            $data
        );


        // ==================================
        // VALIDATION
        // ==================================

        if ($error === '') {

            if (
                $data['email'] !== ''
                && !filter_var(
                    $data['email'],
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                $error = 'Enter a valid email address.';

            } elseif (
                $data['phone'] !== ''
                && !preg_match(
                    '/^[0-9+().\s-]+$/D',
                    $data['phone']
                )
            ) {

                $error = 'Enter a valid phone number.';

            } elseif (
                $data['whatsapp_number'] !== ''
                && !preg_match(
                    '/^\+?[1-9][0-9]{6,14}$/D',
                    $data['whatsapp_number']
                )
            ) {

                $error =
                    'Enter a WhatsApp number with country code and without spaces.';

            } elseif (
                !validContactMapUrl($data['map_url'])
            ) {

                $error =
                    'Enter a valid HTTPS map URL.';

            }

        }


        // ==================================
        // UPDATE CONTACT SECTION
        // ==================================

        if ($error === '') {

            $newImage = null;

            try {

                // UPLOAD IMAGE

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


                // UPDATE DATABASE

                $statement = $db->prepare(
                    "UPDATE contact_section
                     SET
                        badge_text = :badge_text,
                        title = :title,
                        highlighted_title = :highlighted_title,
                        description = :description,
                        image = :image,
                        phone = :phone,
                        email = :email,
                        address = :address,
                        working_hours = :working_hours,
                        whatsapp_number = :whatsapp_number,
                        map_url = :map_url,
                        form_title = :form_title,
                        form_description = :form_description,
                        button_text = :button_text,
                        success_message = :success_message,
                        is_active = :is_active
                     WHERE id = 1"
                );


                $statement->execute($data);


                $_SESSION['contact_settings_success'] =
                    'Contact settings updated successfully.';


                header('Location: ' . $pageUrl);

                exit;


            } catch (Throwable $exception) {

                // REMOVE NEW IMAGE IF SAVING FAILS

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
                        : 'Unable to update contact settings.';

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

        <h1>Contact Settings Management</h1>

        <p>
            Manage contact section content,
            business information, map and enquiry form.
        </p>

    </div>

    <span
        class="navigation-status <?= (int) $contact['is_active'] === 1
            ? 'active-status'
            : 'inactive-status' ?>"
    >

        <?= (int) $contact['is_active'] === 1
            ? 'Active Section'
            : 'Inactive Section' ?>

    </span>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= contactEscape($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= contactEscape($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     CONTACT SETTINGS FORM
=========================================== -->

<form
    method="POST"
    enctype="multipart/form-data"
    action="<?= contactEscape($pageUrl) ?>"
>

    <input
        type="hidden"
        name="csrf_token"
        value="<?= contactEscape(csrfToken()) ?>"
    >


    <!-- ======================================
         SECTION CONTENT
    ======================================= -->

    <section class="cms-card contact-settings-card">

        <h2>Contact Section Content</h2>

        <p class="contact-card-description">

            Manage the heading and description
            displayed in the contact section.

        </p>


        <div class="form-grid">

            <div class="form-group full-width">

                <label for="contact_badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="contact_badge_text"
                    name="badge_text"
                    maxlength="150"
                    value="<?= contactEscape($contact['badge_text']) ?>"
                    placeholder="CONTACT US"
                >

            </div>


            <div class="form-group">

                <label for="contact_title">

                    Main Title

                </label>

                <input
                    type="text"
                    id="contact_title"
                    name="title"
                    maxlength="255"
                    value="<?= contactEscape($contact['title']) ?>"
                    placeholder="Get in"
                >

            </div>


            <div class="form-group">

                <label for="contact_highlighted_title">

                    Highlighted Title

                </label>

                <input
                    type="text"
                    id="contact_highlighted_title"
                    name="highlighted_title"
                    maxlength="255"
                    value="<?= contactEscape($contact['highlighted_title']) ?>"
                    placeholder="touch with us."
                >

            </div>


            <div class="form-group full-width">

                <label for="contact_description">

                    Description

                </label>

                <textarea
                    id="contact_description"
                    name="description"
                    rows="5"
                    placeholder="Enter contact section description"
                ><?= contactEscape($contact['description']) ?></textarea>

            </div>

        </div>

    </section>


    <!-- ======================================
         SECTION IMAGE
    ======================================= -->

    <section class="cms-card contact-settings-card">

        <h2>Contact Section Image</h2>

        <p class="contact-card-description">

            Upload or replace the contact section image.

        </p>


        <div class="form-group">

            <div class="contact-image-preview">

                <img
                    id="contactImagePreview"
                    alt="Contact section image preview"
                    <?php if (!empty($contact['image'])): ?>
                        src="<?= contactEscape($contact['image']) ?>"
                    <?php else: ?>
                        hidden
                    <?php endif; ?>
                >


                <div
                    id="contactImagePlaceholder"
                    class="contact-image-placeholder"
                    <?= !empty($contact['image'])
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

                    <p>No contact image selected</p>

                </div>

            </div>


            <label for="contact_image">

                Upload Contact Image

            </label>

            <input
                type="file"
                id="contact_image"
                name="image"
                accept="image/jpeg,image/png,image/webp"
            >

            <small class="form-help">

                JPG, PNG or WEBP. Maximum 2 MB.

            </small>

            <small class="form-help">

                Leave empty to keep the existing image.

            </small>


            <?php if (!empty($contact['image'])): ?>

                <small class="form-help">

                    Current image:
                    <?= contactEscape($contact['image']) ?>

                </small>

            <?php endif; ?>

        </div>

    </section>


    <!-- ======================================
         BUSINESS CONTACT INFORMATION
    ======================================= -->

    <section class="cms-card contact-settings-card">

        <h2>Business Contact Information</h2>

        <p class="contact-card-description">

            Manage the contact details displayed
            to website visitors.

        </p>


        <div class="form-grid">

            <!-- PHONE -->

            <div class="form-group">

                <label for="contact_phone">

                    Phone Number

                </label>

                <input
                    type="tel"
                    id="contact_phone"
                    name="phone"
                    maxlength="50"
                    value="<?= contactEscape($contact['phone']) ?>"
                    placeholder="+91 XXXXX XXXXX"
                >

                <small class="form-help">

                    Include the country code.

                </small>

            </div>


            <!-- EMAIL -->

            <div class="form-group">

                <label for="contact_email">

                    Email Address

                </label>

                <input
                    type="email"
                    id="contact_email"
                    name="email"
                    maxlength="190"
                    value="<?= contactEscape($contact['email']) ?>"
                    placeholder="info@example.com"
                >

            </div>


            <!-- WHATSAPP -->

            <div class="form-group">

                <label for="contact_whatsapp">

                    WhatsApp Number

                </label>

                <input
                    type="tel"
                    id="contact_whatsapp"
                    name="whatsapp_number"
                    maxlength="50"
                    value="<?= contactEscape($contact['whatsapp_number']) ?>"
                    placeholder="91XXXXXXXXXX"
                >

                <small class="form-help">

                    Country code and number without spaces.

                </small>

            </div>


            <!-- WORKING HOURS -->

            <div class="form-group">

                <label for="contact_working_hours">

                    Working Hours

                </label>

                <input
                    type="text"
                    id="contact_working_hours"
                    name="working_hours"
                    maxlength="255"
                    value="<?= contactEscape($contact['working_hours']) ?>"
                    placeholder="Monday - Saturday, 9 AM - 7 PM"
                >

            </div>


            <!-- ADDRESS -->

            <div class="form-group full-width">

                <label for="contact_address">

                    Business Address

                </label>

                <textarea
                    id="contact_address"
                    name="address"
                    rows="4"
                    placeholder="Enter complete business address"
                ><?= contactEscape($contact['address']) ?></textarea>

            </div>

        </div>

    </section>


    <!-- ======================================
         GOOGLE MAP SETTINGS
    ======================================= -->

    <section class="cms-card contact-settings-card">

        <h2>Google Maps Settings</h2>

        <p class="contact-card-description">

            Configure the business location link.

        </p>


        <div class="form-group">

            <label for="contact_map_url">

                Google Maps URL

            </label>

            <textarea
                id="contact_map_url"
                name="map_url"
                rows="4"
                placeholder="https://www.google.com/maps/..."
            ><?= contactEscape($contact['map_url']) ?></textarea>

            <small class="form-help">

                Paste the Google Maps share URL
                or embed URL. Do not paste the full iframe code.

            </small>

        </div>


        <div class="contact-map-actions">

            <a
                href="https://www.google.com/maps"
                target="_blank"
                rel="noopener noreferrer"
                class="secondary-button"
            >

                Open Google Maps

            </a>


            <?php if (
                !empty($contact['map_url'])
                && validContactMapUrl($contact['map_url'])
            ): ?>

                <a
                    href="<?= contactEscape($contact['map_url']) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="primary-button"
                >

                    Open Saved Map

                </a>

            <?php endif; ?>

        </div>


        <div class="contact-map-help">

            <strong>How to get a Google Maps URL:</strong>

            <ol>

                <li>Open Google Maps.</li>

                <li>Search for your business location.</li>

                <li>Click Share.</li>

                <li>Copy the location link.</li>

                <li>Paste the link into the field above.</li>

            </ol>

        </div>

    </section>


    <!-- ======================================
         CONTACT FORM SETTINGS
    ======================================= -->

    <section class="cms-card contact-settings-card">

        <h2>Contact Form Settings</h2>

        <p class="contact-card-description">

            Manage the text displayed in the
            customer enquiry form.

        </p>


        <div class="form-grid">

            <!-- FORM TITLE -->

            <div class="form-group full-width">

                <label for="contact_form_title">

                    Form Title

                </label>

                <input
                    type="text"
                    id="contact_form_title"
                    name="form_title"
                    maxlength="200"
                    value="<?= contactEscape($contact['form_title']) ?>"
                    placeholder="Send us a message"
                >

            </div>


            <!-- FORM DESCRIPTION -->

            <div class="form-group full-width">

                <label for="contact_form_description">

                    Form Description

                </label>

                <textarea
                    id="contact_form_description"
                    name="form_description"
                    rows="4"
                    placeholder="Fill in the form below and we will get back to you."
                ><?= contactEscape($contact['form_description']) ?></textarea>

            </div>


            <!-- BUTTON TEXT -->

            <div class="form-group">

                <label for="contact_button_text">

                    Submit Button Text

                </label>

                <input
                    type="text"
                    id="contact_button_text"
                    name="button_text"
                    maxlength="100"
                    value="<?= contactEscape($contact['button_text']) ?>"
                    placeholder="Send Message"
                >

            </div>


            <!-- SUCCESS MESSAGE -->

            <div class="form-group full-width">

                <label for="contact_success_message">

                    Success Message

                </label>

                <textarea
                    id="contact_success_message"
                    name="success_message"
                    maxlength="500"
                    rows="3"
                    placeholder="Thank you! Your enquiry has been submitted successfully."
                ><?= contactEscape($contact['success_message']) ?></textarea>

                <small class="form-help">

                    Displayed after a successful
                    customer enquiry submission.

                </small>

            </div>

        </div>

    </section>


    <!-- ======================================
         LIVE PREVIEW
    ======================================= -->

    <section class="cms-card contact-settings-card">

        <h2>Live Contact Preview</h2>

        <p class="contact-card-description">

            Preview your contact information
            and enquiry form text.

        </p>


        <div class="contact-live-preview">

            <div class="contact-preview-information">

                <span
                    id="contactPreviewBadge"
                    class="contact-preview-badge"
                ></span>

                <h2>

                    <span id="contactPreviewTitle"></span>

                    <span
                        id="contactPreviewHighlighted"
                        class="contact-preview-highlight"
                    ></span>

                </h2>

                <p id="contactPreviewDescription"></p>


                <div class="contact-preview-details">

                    <div class="contact-preview-detail">

                        <div class="contact-preview-icon">

                            &#9742;

                        </div>

                        <div>

                            <strong>Phone</strong>

                            <p id="contactPreviewPhone"></p>

                        </div>

                    </div>


                    <div class="contact-preview-detail">

                        <div class="contact-preview-icon">

                            &#9993;

                        </div>

                        <div>

                            <strong>Email</strong>

                            <p id="contactPreviewEmail"></p>

                        </div>

                    </div>


                    <div class="contact-preview-detail">

                        <div class="contact-preview-icon">

                            &#9873;

                        </div>

                        <div>

                            <strong>Address</strong>

                            <p id="contactPreviewAddress"></p>

                        </div>

                    </div>


                    <div class="contact-preview-detail">

                        <div class="contact-preview-icon">

                            &#9719;

                        </div>

                        <div>

                            <strong>Working Hours</strong>

                            <p id="contactPreviewHours"></p>

                        </div>

                    </div>


                    <div class="contact-preview-detail">

                        <div class="contact-preview-icon">

                            &#9742;

                        </div>

                        <div>

                            <strong>WhatsApp</strong>

                            <p id="contactPreviewWhatsapp"></p>

                        </div>

                    </div>

                </div>

            </div>


            <!-- FORM PREVIEW -->

            <div class="contact-preview-form">

                <h3 id="contactPreviewFormTitle"></h3>

                <p id="contactPreviewFormDescription"></p>


                <div class="contact-demo-input">

                    Your Name

                </div>

                <div class="contact-demo-input">

                    Email Address

                </div>

                <div class="contact-demo-input">

                    Phone Number

                </div>

                <div class="contact-demo-input contact-demo-textarea">

                    Your Message

                </div>

                <div
                    id="contactPreviewButton"
                    class="contact-demo-button"
                ></div>


                <div
                    id="contactPreviewSuccess"
                    class="contact-demo-success"
                ></div>

            </div>

        </div>

        <small class="form-help">

            This is a visual preview only.
            It does not submit customer enquiries.

        </small>

    </section>


    <!-- ======================================
         SECTION VISIBILITY
    ======================================= -->

    <section class="cms-card contact-settings-card">

        <h2>Section Visibility</h2>

        <div class="form-group">

            <label class="checkbox-label">

                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    <?= (int) $contact['is_active'] === 1
                        ? 'checked'
                        : '' ?>
                >

                <span>Show Contact Section</span>

            </label>

            <small class="form-help">

                Uncheck to hide the contact section
                after frontend API integration.

            </small>

        </div>


        <!-- SAVE BUTTONS -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                Save Contact Settings

            </button>

            <a
                href="<?= contactEscape($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>


        <p class="last-updated">

            Last updated:
            <?= contactEscape($contact['updated_at']) ?>

        </p>

    </section>

</form>


<!-- ==========================================
     JAVASCRIPT
=========================================== -->

<script>

    // ======================================
    // IMAGE PREVIEW
    // ======================================

    const contactImageInput =
        document.getElementById('contact_image');

    const contactImagePreview =
        document.getElementById('contactImagePreview');

    const contactImagePlaceholder =
        document.getElementById('contactImagePlaceholder');

    const originalContactImage =
        contactImagePreview.getAttribute('src');

    let contactObjectUrl = null;


    function showContactImage(url) {

        if (url) {

            contactImagePreview.src = url;

            contactImagePreview.hidden = false;

            contactImagePlaceholder.hidden = true;

        } else {

            contactImagePreview.removeAttribute('src');

            contactImagePreview.hidden = true;

            contactImagePlaceholder.hidden = false;

        }

    }


    contactImageInput.addEventListener(
        'change',
        function () {

            if (contactObjectUrl) {

                URL.revokeObjectURL(contactObjectUrl);

                contactObjectUrl = null;

            }

            const file = this.files[0];

            if (!file) {

                showContactImage(originalContactImage);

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

                showContactImage(originalContactImage);

                return;

            }

            contactObjectUrl =
                URL.createObjectURL(file);

            showContactImage(contactObjectUrl);

        }
    );


    // ======================================
    // LIVE CONTACT PREVIEW
    // ======================================

    const contactPreviewFields = [

        [
            'contact_badge_text',
            'contactPreviewBadge',
            ''
        ],

        [
            'contact_title',
            'contactPreviewTitle',
            'Contact'
        ],

        [
            'contact_highlighted_title',
            'contactPreviewHighlighted',
            ''
        ],

        [
            'contact_description',
            'contactPreviewDescription',
            ''
        ],

        [
            'contact_phone',
            'contactPreviewPhone',
            'Not configured'
        ],

        [
            'contact_email',
            'contactPreviewEmail',
            'Not configured'
        ],

        [
            'contact_address',
            'contactPreviewAddress',
            'Not configured'
        ],

        [
            'contact_working_hours',
            'contactPreviewHours',
            'Not configured'
        ],

        [
            'contact_whatsapp',
            'contactPreviewWhatsapp',
            'Not configured'
        ],

        [
            'contact_form_title',
            'contactPreviewFormTitle',
            'Send us a message'
        ],

        [
            'contact_form_description',
            'contactPreviewFormDescription',
            ''
        ],

        [
            'contact_button_text',
            'contactPreviewButton',
            'Send Message'
        ],

        [
            'contact_success_message',
            'contactPreviewSuccess',
            ''
        ]

    ];


    function updateContactPreview() {

        contactPreviewFields.forEach(
            function (field) {

                const input =
                    document.getElementById(field[0]);

                const preview =
                    document.getElementById(field[1]);

                const fallback = field[2];

                const value = input.value.trim();

                preview.textContent =
                    value || fallback;

                preview.hidden =
                    value === '' && fallback === '';

            }
        );

    }


    contactPreviewFields.forEach(
        function (field) {

            document.getElementById(
                field[0]
            ).addEventListener(
                'input',
                updateContactPreview
            );

        }
    );


    updateContactPreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
