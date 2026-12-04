
<?php

require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Service Benefits Management';

$pageUrl = '/admin/pages/service-benefits.php';

$error = '';
$success = '';


// ======================================
// DEFAULT FORM VALUES
// ======================================

$formData = [
    'id' => 0,
    'title' => '',
    'description' => '',
    'icon' => 'Laptop',
    'icon_color' => '#ffffff',
    'background_color' => '#68188b',
    'display_order' => 0,
    'is_active' => 1
];


// ======================================
// SUCCESS MESSAGE
// ======================================

if (!empty($_SESSION['benefit_success'])) {

    $success = $_SESSION['benefit_success'];

    unset($_SESSION['benefit_success']);

}


// ======================================
// HELPER FUNCTIONS
// ======================================

function benefitValue($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function validBenefitColor(string $color): bool
{
    return preg_match(
        '/^#[0-9a-fA-F]{6}$/D',
        $color
    ) === 1;
}


function safeBenefitColor(
    $color,
    string $default
): string {

    $color = (string) $color;

    return validBenefitColor($color)
        ? $color
        : $default;

}


// ======================================
// ADD, EDIT, DELETE AND TOGGLE
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please try again.';

    } else {

        $action = $_POST['action'] ?? '';

        $id = (int) ($_POST['id'] ?? 0);


        // ======================================
        // ADD OR UPDATE SERVICE BENEFIT
        // ======================================

        if ($action === 'save') {

            $title = trim(
                (string) ($_POST['title'] ?? '')
            );

            $description = trim(
                (string) ($_POST['description'] ?? '')
            );

            $icon = trim(
                (string) ($_POST['icon'] ?? '')
            );

            $iconColor = trim(
                (string) ($_POST['icon_color'] ?? '')
            );

            $backgroundColor = trim(
                (string) ($_POST['background_color'] ?? '')
            );

            $displayOrder = filter_var(
                $_POST['display_order'] ?? '',
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' => 2147483647
                    ]
                ]
            );

            $isActive = isset($_POST['is_active'])
                ? 1
                : 0;


            // PRESERVE FORM VALUES

            $formData = [
                'id' => $id,
                'title' => $title,
                'description' => $description,
                'icon' => $icon,
                'icon_color' => $iconColor,
                'background_color' => $backgroundColor,
                'display_order' =>
                    $_POST['display_order'] ?? 0,
                'is_active' => $isActive
            ];


            // ======================================
            // VALIDATION
            // ======================================

            if ($title === '') {

                $error = 'Benefit title is required.';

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

            } elseif (!validBenefitColor($iconColor)) {

                $error = 'Select a valid icon color.';

            } elseif (
                !validBenefitColor($backgroundColor)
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


                    // ======================================
                    // UPDATE EXISTING BENEFIT
                    // ======================================

                    if ($id > 0) {

                        $check = $db->prepare(
                            "SELECT id
                             FROM service_benefits
                             WHERE id = :id"
                        );

                        $check->execute([
                            'id' => $id
                        ]);

                        if (!$check->fetchColumn()) {

                            throw new RuntimeException(
                                'Service benefit not found.'
                            );

                        }

                        $statement = $db->prepare(
                            "UPDATE service_benefits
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

                        $_SESSION['benefit_success'] =
                            'Service benefit updated successfully.';

                    } else {

                        // ======================================
                        // INSERT NEW BENEFIT
                        // ======================================

                        $statement = $db->prepare(
                            "INSERT INTO service_benefits (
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

                        $_SESSION['benefit_success'] =
                            'Service benefit added successfully.';

                    }

                    header('Location: ' . $pageUrl);

                    exit;

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error =
                        'Unable to save service benefit.';

                }

            }

        }


        // ======================================
        // DELETE SERVICE BENEFIT
        // ======================================

        elseif ($action === 'delete') {

            if ($id <= 0) {

                $error = 'Invalid service benefit ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "DELETE FROM service_benefits
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if ($statement->rowCount() === 0) {

                        $error = 'Service benefit not found.';

                    } else {

                        $_SESSION['benefit_success'] =
                            'Service benefit deleted successfully.';

                        header('Location: ' . $pageUrl);

                        exit;

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error =
                        'Unable to delete service benefit.';

                }

            }

        }


        // ======================================
        // ACTIVE / INACTIVE TOGGLE
        // ======================================

        elseif ($action === 'toggle') {

            if ($id <= 0) {

                $error = 'Invalid service benefit ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "UPDATE service_benefits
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

                        $error = 'Service benefit not found.';

                    } else {

                        $_SESSION['benefit_success'] =
                            'Service benefit status updated successfully.';

                        header('Location: ' . $pageUrl);

                        exit;

                    }

                } catch (Throwable $exception) {

                    error_log($exception->getMessage());

                    $error =
                        'Unable to update benefit status.';

                }

            }

        } else {

            $error = 'Invalid action.';

        }

    }

}


// ======================================
// GET EXISTING BENEFIT FOR EDITING
// ======================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    isset($_GET['edit'])
) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $statement = $db->prepare(
            "SELECT *
             FROM service_benefits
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

            $error = 'Service benefit not found.';

        }

    }

}


// ======================================
// GET ALL SERVICE BENEFITS
// ======================================

$statement = $db->query(
    "SELECT *
     FROM service_benefits
     ORDER BY display_order ASC, id ASC"
);

$benefits = $statement->fetchAll(
    PDO::FETCH_ASSOC
);


// ======================================
// STATISTICS
// ======================================

$totalBenefits = count($benefits);

$activeBenefits = 0;

foreach ($benefits as $benefit) {

    if ((int) $benefit['is_active'] === 1) {

        $activeBenefits++;

    }

}

$inactiveBenefits =
    $totalBenefits - $activeBenefits;

$isEditing = (int) $formData['id'] > 0;


// ======================================
// COLOR PICKER VALUES
// ======================================

$currentIconColor = safeBenefitColor(
    $formData['icon_color'],
    '#ffffff'
);

$currentBackgroundColor = safeBenefitColor(
    $formData['background_color'],
    '#68188b'
);


// ======================================
// ADMIN HEADER
// ======================================

require __DIR__ . '/../includes/header.php';

?>


<!-- PAGE HEADING -->

<div class="page-heading">

    <div>

        <h1>Service Benefits Management</h1>

        <p>
            Manage service benefit cards,
            icons, colors and display order.
        </p>

    </div>

    <a
        href="<?= benefitValue($pageUrl) ?>#benefit-form"
        class="primary-button"
    >
        + Add Benefit
    </a>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= benefitValue($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= benefitValue($error) ?>

    </div>

<?php endif; ?>


<!-- STATISTICS -->

<div class="navigation-stats">

    <div class="stat-card">

        <div class="stat-icon">&#9638;</div>

        <h3>Total Benefits</h3>

        <strong><?= $totalBenefits ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10003;</div>

        <h3>Active Benefits</h3>

        <strong><?= $activeBenefits ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10005;</div>

        <h3>Inactive Benefits</h3>

        <strong><?= $inactiveBenefits ?></strong>

    </div>

</div>


<!-- ======================================
     EXISTING SERVICE BENEFITS
======================================= -->

<section class="cms-card">

    <h2>Existing Service Benefits</h2>

    <div class="table-wrapper">

        <table class="admin-table benefits-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Benefit Title</th>

                    <th>Icon</th>

                    <th>Colors</th>

                    <th>Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($benefits)): ?>

                    <tr>

                        <td
                            colspan="7"
                            class="empty-table"
                        >

                            No service benefits found.

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($benefits as $item): ?>

                    <?php

                    $itemIconColor = safeBenefitColor(
                        $item['icon_color'],
                        '#ffffff'
                    );

                    $itemBackgroundColor = safeBenefitColor(
                        $item['background_color'],
                        '#68188b'
                    );

                    ?>

                    <tr>

                        <td>

                            <?= (int) $item['id'] ?>

                        </td>


                        <!-- TITLE AND DESCRIPTION -->

                        <td>

                            <strong>

                                <?= benefitValue($item['title']) ?>

                            </strong>

                            <?php if (!empty($item['description'])): ?>

                                <p class="benefit-description">

                                    <?= benefitValue(
                                        mb_strimwidth(
                                            $item['description'],
                                            0,
                                            100,
                                            '...'
                                        )
                                    ) ?>

                                </p>

                            <?php endif; ?>

                        </td>


                        <!-- ICON NAME -->

                        <td>

                            <span class="benefit-icon-name">

                                <?= benefitValue(
                                    $item['icon'] ?? 'None'
                                ) ?>

                            </span>

                        </td>


                        <!-- COLORS -->

                        <td>

                            <div class="benefit-table-colors">

                                <div class="benefit-color-item">

                                    <span
                                        class="benefit-color-swatch"
                                        style="background-color: <?= benefitValue($itemIconColor) ?>;"
                                    ></span>

                                    <small>

                                        <?= benefitValue($itemIconColor) ?>

                                    </small>

                                </div>

                                <div class="benefit-color-item">

                                    <span
                                        class="benefit-color-swatch"
                                        style="background-color: <?= benefitValue($itemBackgroundColor) ?>;"
                                    ></span>

                                    <small>

                                        <?= benefitValue($itemBackgroundColor) ?>

                                    </small>

                                </div>

                            </div>

                        </td>


                        <!-- DISPLAY ORDER -->

                        <td>

                            <?= (int) $item['display_order'] ?>

                        </td>


                        <!-- ACTIVE / INACTIVE -->

                        <td>

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= benefitValue(csrfToken()) ?>"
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


                        <!-- ACTION BUTTONS -->

                        <td>

                            <div class="table-actions">

                                <a
                                    href="<?= benefitValue($pageUrl) ?>?edit=<?= (int) $item['id'] ?>#benefit-form"
                                    class="edit-button"
                                >

                                    Edit

                                </a>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this service benefit?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= benefitValue(csrfToken()) ?>"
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


<!-- ======================================
     ADD / EDIT SERVICE BENEFIT
======================================= -->

<section
    class="cms-card"
    id="benefit-form"
>

    <h2>

        <?= $isEditing
            ? 'Edit Service Benefit'
            : 'Add New Service Benefit' ?>

    </h2>

    <form
        method="POST"
        action="<?= benefitValue($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= benefitValue(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save"
        >

        <input
            type="hidden"
            name="id"
            value="<?= (int) $formData['id'] ?>"
        >


        <div class="form-grid">

            <!-- BENEFIT TITLE -->

            <div class="form-group">

                <label for="title">

                    Benefit Title *

                </label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    value="<?= benefitValue($formData['title']) ?>"
                    maxlength="200"
                    placeholder="Example: Laptop Services"
                    required
                >

            </div>


            <!-- ICON NAME -->

            <div class="form-group">

                <label for="icon">

                    Icon Name

                </label>

                <input
                    type="text"
                    id="icon"
                    name="icon"
                    value="<?= benefitValue($formData['icon']) ?>"
                    maxlength="100"
                    list="benefitIcons"
                    placeholder="Laptop"
                >

                <datalist id="benefitIcons">

                    <option value="Laptop">

                    <option value="Wifi">

                    <option value="Wrench">

                    <option value="Monitor">

                    <option value="Computer">

                    <option value="Cpu">

                    <option value="ShieldCheck">

                    <option value="Headphones">

                    <option value="Settings">

                    <option value="Server">

                    <option value="HardDrive">

                    <option value="Network">

                    <option value="Printer">

                    <option value="Truck">

                    <option value="Clock">

                    <option value="CheckCircle">

                </datalist>

                <small class="form-help">

                    Select or enter a supported React icon name.

                </small>

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group full-width">

                <label for="description">

                    Description

                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="Enter service benefit description"
                ><?= benefitValue($formData['description']) ?></textarea>

                <small class="form-help">

                    Optional. Leave empty if not required.

                </small>

            </div>


            <!-- ICON COLOR -->

            <div class="form-group">

                <label for="icon_color">

                    Icon Color

                </label>

                <div class="benefit-color-control">

                    <input
                        type="color"
                        id="icon_color"
                        name="icon_color"
                        value="<?= benefitValue($currentIconColor) ?>"
                    >

                    <span
                        class="benefit-color-value"
                        id="iconColorValue"
                    >

                        <?= benefitValue($currentIconColor) ?>

                    </span>

                </div>

                <small class="form-help">

                    Color of the service benefit icon.

                </small>

            </div>


            <!-- BACKGROUND COLOR -->

            <div class="form-group">

                <label for="background_color">

                    Background Color

                </label>

                <div class="benefit-color-control">

                    <input
                        type="color"
                        id="background_color"
                        name="background_color"
                        value="<?= benefitValue($currentBackgroundColor) ?>"
                    >

                    <span
                        class="benefit-color-value"
                        id="backgroundColorValue"
                    >

                        <?= benefitValue($currentBackgroundColor) ?>

                    </span>

                </div>

                <small class="form-help">

                    Background color behind the icon.

                </small>

            </div>


            <!-- LIVE PREVIEW -->

            <div class="form-group full-width">

                <label>

                    Live Benefit Preview

                </label>

                <div class="benefit-live-preview">

                    <div
                        class="benefit-preview-icon"
                        id="benefitPreviewIcon"
                        style="
                            color: <?= benefitValue($currentIconColor) ?>;
                            background-color: <?= benefitValue($currentBackgroundColor) ?>;
                        "
                    >

                        <svg
                            id="benefitPreviewSvg"
                            xmlns="http://www.w3.org/2000/svg"
                            width="28"
                            height="28"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        ></svg>

                    </div>

                    <div class="benefit-preview-content">

                        <strong id="benefitPreviewTitle">

                            <?= benefitValue(
                                $formData['title'] ?: 'Service Benefit'
                            ) ?>

                        </strong>

                        <p id="benefitPreviewDescription">

                            <?= benefitValue($formData['description']) ?>

                        </p>

                    </div>

                </div>

                <small class="form-help">

                    Preview updates when you change the
                    title, icon or colors.

                </small>

            </div>


            <!-- DISPLAY ORDER -->

            <div class="form-group">

                <label for="display_order">

                    Display Order

                </label>

                <input
                    type="number"
                    id="display_order"
                    name="display_order"
                    value="<?= benefitValue($formData['display_order']) ?>"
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

                    <span>Active Service Benefit</span>

                </label>

            </div>

        </div>


        <!-- SAVE BUTTONS -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= $isEditing
                    ? 'Update Benefit'
                    : 'Save Benefit' ?>

            </button>

            <a
                href="<?= benefitValue($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

    </form>

</section>


<!-- ======================================
     LIVE PREVIEW JAVASCRIPT
======================================= -->

<script>

    const titleInput =
        document.getElementById('title');

    const descriptionInput =
        document.getElementById('description');

    const iconInput =
        document.getElementById('icon');

    const iconColorInput =
        document.getElementById('icon_color');

    const backgroundColorInput =
        document.getElementById('background_color');

    const previewIcon =
        document.getElementById('benefitPreviewIcon');

    const previewSvg =
        document.getElementById('benefitPreviewSvg');

    const previewTitle =
        document.getElementById('benefitPreviewTitle');

    const previewDescription =
        document.getElementById('benefitPreviewDescription');

    const iconColorValue =
        document.getElementById('iconColorValue');

    const backgroundColorValue =
        document.getElementById('backgroundColorValue');


    // Built-in SVG icon previews

    const benefitIcons = {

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

        Wrench: `
            <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-3 3-3-3z"/>
        `,

        Monitor: `
            <rect x="2" y="3" width="20" height="14" rx="2"/>
            <path d="M12 17v4M8 21h8"/>
        `,

        ShieldCheck: `
            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
            <path d="m9 12 2 2 4-4"/>
        `,

        Cpu: `
            <rect x="6" y="6" width="12" height="12" rx="2"/>
            <rect x="9" y="9" width="6" height="6"/>
            <path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>
        `,

        Headphones: `
            <path d="M3 14v-3a9 9 0 0 1 18 0v3"/>
            <rect x="3" y="13" width="5" height="8" rx="2"/>
            <rect x="16" y="13" width="5" height="8" rx="2"/>
        `,

        Server: `
            <rect x="3" y="3" width="18" height="7" rx="2"/>
            <rect x="3" y="14" width="18" height="7" rx="2"/>
            <path d="M7 6.5h.01M7 17.5h.01"/>
        `,

        Network: `
            <rect x="9" y="2" width="6" height="6" rx="1"/>
            <rect x="2" y="16" width="6" height="6" rx="1"/>
            <rect x="16" y="16" width="6" height="6" rx="1"/>
            <path d="M12 8v4M5 16v-4h14v4"/>
        `,

        Clock: `
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l3 2"/>
        `,

        CheckCircle: `
            <circle cx="12" cy="12" r="9"/>
            <path d="m8 12 3 3 5-6"/>
        `

    };


    function updateBenefitPreview() {

        previewTitle.textContent =
            titleInput.value.trim() || 'Service Benefit';

        previewDescription.textContent =
            descriptionInput.value.trim();

        previewIcon.style.color =
            iconColorInput.value;

        previewIcon.style.backgroundColor =
            backgroundColorInput.value;

        iconColorValue.textContent =
            iconColorInput.value;

        backgroundColorValue.textContent =
            backgroundColorInput.value;

        const iconName = iconInput.value.trim();

        previewSvg.innerHTML =
            Object.prototype.hasOwnProperty.call(
                benefitIcons,
                iconName
            )
            ? benefitIcons[iconName]
            : benefitIcons.CheckCircle;

    }


    [
        titleInput,
        descriptionInput,
        iconInput,
        iconColorInput,
        backgroundColorInput

    ].forEach(function (input) {

        input.addEventListener(
            'input',
            updateBenefitPreview
        );

    });


    updateBenefitPreview();

</script>

<?php

require __DIR__ . '/../includes/footer.php';

?>
