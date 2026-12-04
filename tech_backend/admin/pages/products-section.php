
<?php

require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Products Section Management';

$pageUrl = '/admin/pages/products-section.php';

$error = '';

$success = $_SESSION['products_section_success'] ?? '';

unset($_SESSION['products_section_success']);


// ==========================================
// GET EXISTING SECTION
// ==========================================

$statement = $db->prepare(
    "SELECT * FROM products_section
     WHERE id = ?
     LIMIT 1"
);

$statement->execute([1]);

$section = $statement->fetch(PDO::FETCH_ASSOC);

if (!$section) {
    exit('Products section record not found.');
}


// ==========================================
// SAVE SECTION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

            throw new RuntimeException(
                'Invalid security token. Please refresh the page.'
            );

        }

        $fields = [

            'badge_text' => 150,

            'title' => 255,

            'highlighted_title' => 255,

            'description' => 65535,

        ];

        $values = [];

        foreach ($fields as $field => $limit) {

            $value = trim((string) ($_POST[$field] ?? ''));

            $values[$field] = $value;

            $section[$field] = $value;

        }

        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $section['is_active'] = $isActive;


        foreach ($fields as $field => $limit) {

            $length = $field === 'description'
                ? strlen($values[$field])
                : mb_strlen($values[$field]);

            if ($length > $limit) {

                throw new RuntimeException(
                    ucfirst(str_replace('_', ' ', $field))
                    . ' is too long.'
                );

            }

        }


        if ($values['title'] === '') {

            throw new RuntimeException(
                'Section title is required.'
            );

        }


        $update = $db->prepare(
            "UPDATE products_section SET

                badge_text = ?,

                title = ?,

                highlighted_title = ?,

                description = ?,

                is_active = ?

             WHERE id = 1"
        );


        $update->execute([

            $values['badge_text'],

            $values['title'],

            $values['highlighted_title'],

            $values['description'],

            $isActive,

        ]);


        $_SESSION['products_section_success'] =
            'Products section updated successfully.';


        header('Location: ' . $pageUrl);

        exit;


    } catch (RuntimeException $exception) {

        if ($exception instanceof PDOException) {

            error_log($exception->getMessage());

            $error = 'Unable to save the products section.';

        } else {

            $error = $exception->getMessage();

        }

    } catch (Throwable $exception) {

        error_log($exception->getMessage());

        $error = 'Unable to save the products section.';

    }

}


require __DIR__ . '/../includes/header.php';

?>


<div class="page-heading">

    <div>

        <h1>Products Section Management</h1>

        <p>
            Manage the heading, description and visibility
            of your website products section.
        </p>

    </div>

</div>


<?php if ($success): ?>

    <div class="success-message">

        <?= escapeHtml($success) ?>

    </div>

<?php endif; ?>


<?php if ($error): ?>

    <div class="error-message">

        <?= escapeHtml($error) ?>

    </div>

<?php endif; ?>


<form method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= escapeHtml(csrfToken()) ?>"
    >


    <div class="cms-card">

        <h2>Section Content</h2>


        <div class="form-grid">


            <div class="form-group full-width">

                <label for="badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="badge_text"
                    name="badge_text"
                    maxlength="150"
                    value="<?= escapeHtml($section['badge_text']) ?>"
                >

            </div>


            <div class="form-group">

                <label for="title">

                    Main Title *

                </label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="255"
                    required
                    value="<?= escapeHtml($section['title']) ?>"
                >

            </div>


            <div class="form-group">

                <label for="highlighted_title">

                    Highlighted Title

                </label>

                <input
                    type="text"
                    id="highlighted_title"
                    name="highlighted_title"
                    maxlength="255"
                    value="<?= escapeHtml($section['highlighted_title']) ?>"
                >

            </div>


            <div class="form-group full-width">

                <label for="description">

                    Description

                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="5"
                ><?= escapeHtml($section['description']) ?></textarea>

            </div>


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

                    Show Products Section on Website

                </label>

            </div>

        </div>

    </div>


    <!-- LIVE PREVIEW -->

    <div class="cms-card">

        <h2>Live Preview</h2>


        <div class="products-section-preview">

            <span id="previewBadge"></span>

            <h2>

                <span id="previewTitle"></span>

                <br>

                <strong id="previewHighlight"></strong>

            </h2>

            <p id="previewDescription"></p>

        </div>

    </div>


    <div class="form-actions">

        <button
            type="submit"
            class="primary-button"
        >

            Save Products Section

        </button>


        <a
            href="<?= escapeHtml($pageUrl) ?>"
            class="secondary-button"
        >

            Cancel

        </a>

    </div>

</form>


<script>

    const previewFields = {

        badge_text: 'previewBadge',

        title: 'previewTitle',

        highlighted_title: 'previewHighlight',

        description: 'previewDescription'

    };


    function updatePreview() {

        Object.entries(previewFields).forEach(
            ([field, preview]) => {

                document.getElementById(preview).textContent =
                    document.getElementById(field).value;

            }
        );

    }


    Object.keys(previewFields).forEach(field => {

        document.getElementById(field).addEventListener(
            'input',
            updatePreview
        );

    });


    updatePreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
