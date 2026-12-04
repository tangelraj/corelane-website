
<?php

require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Enquiry Types Management';

$pageUrl = '/admin/pages/enquiry-types.php';

$error = '';

$success = $_SESSION['enquiry_types_success'] ?? '';

unset($_SESSION['enquiry_types_success']);

$form = [

    'id' => 0,

    'name' => '',

    'display_order' => 0,

    'is_active' => 1,

];


// ==========================================
// POST ACTIONS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

            throw new RuntimeException(
                'Invalid security token.'
            );

        }

        $action = $_POST['action'] ?? '';

        $id = filter_var(
            $_POST['id'] ?? 0,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]]
        );

        if ($id === false) {

            throw new RuntimeException('Invalid ID.');

        }


        // ==================================
        // ADD / EDIT
        // ==================================

        if ($action === 'save') {

            $form = [

                'id' => $id,

                'name' => trim($_POST['name'] ?? ''),

                'display_order' =>
                    $_POST['display_order'] ?? 0,

                'is_active' =>
                    isset($_POST['is_active']) ? 1 : 0,

            ];

            if (
                $form['name'] === '' ||
                mb_strlen($form['name']) > 150
            ) {

                throw new RuntimeException(
                    'Enter a valid enquiry type.'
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
                    'Enter a valid display order.'
                );

            }


            // Check duplicate name

            $duplicate = $db->prepare(
                "SELECT id
                 FROM enquiry_types
                 WHERE name = ?
                 AND id != ?
                 LIMIT 1"
            );

            $duplicate->execute([

                $form['name'],

                $id,

            ]);

            if ($duplicate->fetchColumn()) {

                throw new RuntimeException(
                    'This enquiry type already exists.'
                );

            }


            if ($id > 0) {

                $statement = $db->prepare(
                    "UPDATE enquiry_types
                     SET name = ?,
                         display_order = ?,
                         is_active = ?
                     WHERE id = ?"
                );

                $statement->execute([

                    $form['name'],

                    $order,

                    $form['is_active'],

                    $id,

                ]);

                $message = 'Enquiry type updated successfully.';

            } else {

                $statement = $db->prepare(
                    "INSERT INTO enquiry_types
                    (
                        name,
                        display_order,
                        is_active
                    )
                    VALUES (?, ?, ?)"
                );

                $statement->execute([

                    $form['name'],

                    $order,

                    $form['is_active'],

                ]);

                $message = 'Enquiry type added successfully.';

            }

        }


        // ==================================
        // DELETE
        // ==================================

        elseif ($action === 'delete' && $id > 0) {

            $statement = $db->prepare(
                "DELETE FROM enquiry_types
                 WHERE id = ?"
            );

            $statement->execute([$id]);

            $message = 'Enquiry type deleted successfully.';

        }


        // ==================================
        // ACTIVE / INACTIVE
        // ==================================

        elseif ($action === 'toggle' && $id > 0) {

            $statement = $db->prepare(
                "UPDATE enquiry_types
                 SET is_active =
                    CASE
                        WHEN is_active = 1 THEN 0
                        ELSE 1
                    END
                 WHERE id = ?"
            );

            $statement->execute([$id]);

            $message = 'Enquiry type visibility updated.';

        } else {

            throw new RuntimeException('Invalid action.');

        }


        $_SESSION['enquiry_types_success'] = $message;

        header('Location: ' . $pageUrl);

        exit;

    } catch (PDOException $exception) {

        error_log($exception->getMessage());

        $error = 'Unable to save enquiry type.';

    } catch (RuntimeException $exception) {

        $error = $exception->getMessage();

    } catch (Throwable $exception) {

        error_log($exception->getMessage());

        $error = 'An unexpected error occurred.';

    }

}


// ==========================================
// GET EDIT RECORD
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
             FROM enquiry_types
             WHERE id = ?
             LIMIT 1"
        );

        $statement->execute([$editId]);

        $record = $statement->fetch(PDO::FETCH_ASSOC);

        if ($record) {

            $form = $record;

        } else {

            $error = 'Enquiry type not found.';

        }

    }

}


// ==========================================
// GET ALL ENQUIRY TYPES
// ==========================================

$items = $db->query(
    "SELECT *
     FROM enquiry_types
     ORDER BY display_order ASC, id ASC"
)->fetchAll(PDO::FETCH_ASSOC);


require __DIR__ . '/../includes/header.php';

?>


<div class="page-heading">

    <div>

        <h1>Enquiry Types</h1>

        <p>
            Manage the options displayed in the
            contact enquiry form.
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
            ? 'Edit Enquiry Type'
            : 'Add Enquiry Type' ?>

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

                <label>Enquiry Type *</label>

                <input
                    type="text"
                    name="name"
                    maxlength="150"
                    required
                    placeholder="Example: Laptop Sales"
                    value="<?= escapeHtml($form['name']) ?>"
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

                    Show in Contact Form

                </label>

            </div>

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= (int) $form['id'] > 0
                    ? 'Update Enquiry Type'
                    : 'Add Enquiry Type' ?>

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


<!-- ENQUIRY TYPES TABLE -->

<div class="cms-card">

    <h2>

        All Enquiry Types (<?= count($items) ?>)

    </h2>


    <div class="table-wrapper">

        <table class="admin-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Enquiry Type</th>

                    <th>Display Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>


            <tbody>

                <?php foreach ($items as $item): ?>

                    <tr>

                        <td>
                            <?= (int) $item['id'] ?>
                        </td>

                        <td>
                            <?= escapeHtml($item['name']) ?>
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


                                <!-- ENABLE / DISABLE -->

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
                                    onsubmit="return confirm('Delete this enquiry type?');"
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

                        <td colspan="5">

                            No enquiry types available.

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
