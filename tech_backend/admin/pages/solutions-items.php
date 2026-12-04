
<?php

require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Solutions Categories Management';

$pageUrl = '/admin/pages/solutions-items.php';

$error = '';

$success = $_SESSION['solutions_items_success'] ?? '';

unset($_SESSION['solutions_items_success']);


// ==========================================
// DEFAULT FORM
// ==========================================

$form = [

    'id' => 0,

    'title' => '',

    'icon' => 'Monitor',

    'icon_color' => '',

    'background_color' => '',

    'link' => '#products',

    'display_order' => 0,

    'is_active' => 1,

];


// ==========================================
// VALIDATE LINK
// ==========================================

function validSolutionsItemLink($link) {

    if ($link === '') {
        return true;
    }

    if (preg_match('/[\x00-\x20\x7f\\\\]/', $link)) {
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

    return filter_var($link, FILTER_VALIDATE_URL)
        && in_array(
            strtolower(parse_url($link, PHP_URL_SCHEME) ?? ''),
            ['http', 'https'],
            true
        );

}


// ==========================================
// POST ACTIONS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

            throw new RuntimeException(
                'Invalid security token. Refresh the page.'
            );

        }

        $action = $_POST['action'] ?? '';

        $id = filter_var(
            $_POST['id'] ?? 0,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]]
        );

        if ($id === false) {

            throw new RuntimeException('Invalid item ID.');

        }


        // ==================================
        // ADD OR EDIT ITEM
        // ==================================

        if ($action === 'save') {

            $form = [

                'id' => $id,

                'title' => trim($_POST['title'] ?? ''),

                'icon' => trim($_POST['icon'] ?? ''),

                'icon_color' =>
                    trim($_POST['icon_color'] ?? ''),

                'background_color' =>
                    trim($_POST['background_color'] ?? ''),

                'link' => trim($_POST['link'] ?? ''),

                'display_order' =>
                    $_POST['display_order'] ?? 0,

                'is_active' =>
                    isset($_POST['is_active']) ? 1 : 0,

            ];


            if (
                $form['title'] === '' ||
                mb_strlen($form['title']) > 200
            ) {

                throw new RuntimeException(
                    'Enter a valid title of up to 200 characters.'
                );

            }


            if (
                $form['icon'] !== '' &&
                !preg_match(
                    '/^[A-Za-z][A-Za-z0-9]{0,99}$/',
                    $form['icon']
                )
            ) {

                throw new RuntimeException(
                    'Enter a valid icon name.'
                );

            }


            foreach (
                ['icon_color', 'background_color']
                as $field
            ) {

                if (
                    $form[$field] !== '' &&
                    !preg_match(
                        '/^#[0-9a-f]{6}$/i',
                        $form[$field]
                    )
                ) {

                    throw new RuntimeException(
                        'Use a valid HEX color such as #68188b.'
                    );

                }

            }


            if (
                mb_strlen($form['link']) > 500 ||
                !validSolutionsItemLink($form['link'])
            ) {

                throw new RuntimeException(
                    'Enter a valid link.'
                );

            }


            $order = filter_var(

                $form['display_order'],

                FILTER_VALIDATE_INT,

                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' => 2147483647
                    ]
                ]

            );


            if ($order === false) {

                throw new RuntimeException(
                    'Display order must be a positive number or zero.'
                );

            }


            $values = [

                $form['title'],

                $form['icon'] ?: null,

                $form['icon_color'] ?: null,

                $form['background_color'] ?: null,

                $form['link'] ?: null,

                $order,

                $form['is_active'],

            ];


            if ($id > 0) {

                $statement = $db->prepare(
                    "UPDATE solutions_items SET

                        title = ?,

                        icon = ?,

                        icon_color = ?,

                        background_color = ?,

                        link = ?,

                        display_order = ?,

                        is_active = ?

                     WHERE id = ?"
                );

                $values[] = $id;

                $statement->execute($values);

                $message = 'Category updated successfully.';

            } else {

                $statement = $db->prepare(
                    "INSERT INTO solutions_items
                    (
                        title,
                        icon,
                        icon_color,
                        background_color,
                        link,
                        display_order,
                        is_active
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $statement->execute($values);

                $message = 'Category added successfully.';

            }

        }


        // ==================================
        // DELETE ITEM
        // ==================================

        elseif ($action === 'delete' && $id > 0) {

            $statement = $db->prepare(
                "DELETE FROM solutions_items
                 WHERE id = ?"
            );

            $statement->execute([$id]);

            $message = 'Category deleted successfully.';

        }


        // ==================================
        // ACTIVE / INACTIVE
        // ==================================

        elseif ($action === 'toggle' && $id > 0) {

            $statement = $db->prepare(
                "UPDATE solutions_items

                 SET is_active =
                    CASE
                        WHEN is_active = 1 THEN 0
                        ELSE 1
                    END

                 WHERE id = ?"
            );

            $statement->execute([$id]);

            $message = 'Category visibility updated.';

        } else {

            throw new RuntimeException('Invalid action.');

        }


        $_SESSION['solutions_items_success'] = $message;

        header('Location: ' . $pageUrl);

        exit;


    } catch (PDOException $exception) {

        error_log($exception->getMessage());

        $error = 'Unable to save category changes.';

    } catch (RuntimeException $exception) {

        $error = $exception->getMessage();

    } catch (Throwable $exception) {

        error_log($exception->getMessage());

        $error = 'An unexpected error occurred.';

    }

}


// ==========================================
// GET ITEM FOR EDITING
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    isset($_GET['edit'])
) {

    $editId = filter_var(

        $_GET['edit'],

        FILTER_VALIDATE_INT,

        ['options' => ['min_range' => 1]]

    );


    if ($editId !== false) {

        $statement = $db->prepare(
            "SELECT *
             FROM solutions_items
             WHERE id = ?
             LIMIT 1"
        );

        $statement->execute([$editId]);

        $item = $statement->fetch(PDO::FETCH_ASSOC);

        if ($item) {

            $form = $item;

        } else {

            $error = 'Category not found.';

        }

    }

}


// ==========================================
// GET ALL ITEMS
// ==========================================

$items = $db->query(
    "SELECT *
     FROM solutions_items
     ORDER BY display_order ASC, id ASC"
)->fetchAll(PDO::FETCH_ASSOC);


require __DIR__ . '/../includes/header.php';

?>


<div class="page-heading">

    <div>

        <h1>Solutions Categories</h1>

        <p>
            Manage the category icons displayed
            in the Computer Solutions section.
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


<!-- ADD / EDIT FORM -->

<div class="cms-card">

    <h2>

        <?= (int) $form['id'] > 0
            ? 'Edit Category'
            : 'Add Category' ?>

    </h2>


    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapeHtml(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="save"
        >

        <input
            type="hidden"
            name="id"
            value="<?= (int) $form['id'] ?>"
        >


        <div class="form-grid">


            <div class="form-group">

                <label>Category Title *</label>

                <input
                    type="text"
                    name="title"
                    maxlength="200"
                    required
                    value="<?= escapeHtml($form['title']) ?>"
                >

            </div>


            <div class="form-group">

                <label>Icon Name</label>

                <input
                    type="text"
                    name="icon"
                    list="solutionsIcons"
                    maxlength="100"
                    value="<?= escapeHtml($form['icon']) ?>"
                >

                <datalist id="solutionsIcons">

                    <?php foreach ([
                        'Monitor',
                        'Cpu',
                        'Printer',
                        'Keyboard',
                        'Router',
                        'Cable',
                        'Laptop',
                        'Mouse',
                        'Wifi',
                        'HardDrive',
                        'Settings',
                        'Wrench',
                        'Headphones',
                        'Smartphone',
                        'Network',
                        'Package',
                        'ShieldCheck'
                    ] as $icon): ?>

                        <option
                            value="<?= escapeHtml($icon) ?>"
                        >

                    <?php endforeach; ?>

                </datalist>

            </div>


            <div class="form-group">

                <label>Icon Color</label>

                <input
                    type="text"
                    name="icon_color"
                    placeholder="#ffffff"
                    maxlength="7"
                    value="<?= escapeHtml($form['icon_color']) ?>"
                >

                <small class="form-help">
                    Leave empty to use the original CSS color.
                </small>

            </div>


            <div class="form-group">

                <label>Background Color</label>

                <input
                    type="text"
                    name="background_color"
                    placeholder="#68188b"
                    maxlength="7"
                    value="<?= escapeHtml($form['background_color']) ?>"
                >

                <small class="form-help">
                    Leave empty to preserve the original design.
                </small>

            </div>


            <div class="form-group">

                <label>Category Link</label>

                <input
                    type="text"
                    name="link"
                    maxlength="500"
                    value="<?= escapeHtml($form['link']) ?>"
                >

            </div>


            <div class="form-group">

                <label>Display Order</label>

                <input
                    type="number"
                    name="display_order"
                    min="0"
                    max="2147483647"
                    required
                    value="<?= (int) $form['display_order'] ?>"
                >

            </div>


            <div class="form-group full-width">

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= (int) $form['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    Show on Website

                </label>

            </div>

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= (int) $form['id'] > 0
                    ? 'Update Category'
                    : 'Add Category' ?>

            </button>


            <a
                href="<?= escapeHtml($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

    </form>

</div>


<!-- CATEGORY TABLE -->

<div class="cms-card">

    <h2>

        Solutions Categories (<?= count($items) ?>)

    </h2>


    <div class="table-wrapper">

        <table class="admin-table">

            <thead>

                <tr>

                    <th>Title</th>

                    <th>Icon</th>

                    <th>Icon Color</th>

                    <th>Background</th>

                    <th>Link</th>

                    <th>Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>


            <tbody>

                <?php foreach ($items as $item): ?>

                    <tr>

                        <td>
                            <?= escapeHtml($item['title']) ?>
                        </td>

                        <td>
                            <?= escapeHtml($item['icon']) ?>
                        </td>

                        <td>
                            <?= escapeHtml(
                                $item['icon_color'] ?: 'Default'
                            ) ?>
                        </td>

                        <td>
                            <?= escapeHtml(
                                $item['background_color'] ?: 'Default'
                            ) ?>
                        </td>

                        <td>
                            <?= escapeHtml($item['link']) ?>
                        </td>

                        <td>
                            <?= (int) $item['display_order'] ?>
                        </td>

                        <td>

                            <?= (int) $item['is_active'] === 1
                                ? 'Active'
                                : 'Inactive' ?>

                        </td>


                        <td>

                            <div class="table-actions">


                                <!-- EDIT -->

                                <a
                                    href="?edit=<?= (int) $item['id'] ?>"
                                    class="secondary-button"
                                >

                                    Edit

                                </a>


                                <!-- TOGGLE -->

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= escapeHtml(csrfToken()) ?>"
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
                                        class="secondary-button"
                                    >

                                        <?= (int) $item['is_active'] === 1
                                            ? 'Disable'
                                            : 'Enable' ?>

                                    </button>

                                </form>


                                <!-- DELETE -->

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Delete this category?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= escapeHtml(csrfToken()) ?>"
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


                <?php if (!$items): ?>

                    <tr>

                        <td colspan="8">

                            No categories available.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php

require __DIR__ . '/../includes/footer.php';

?>
