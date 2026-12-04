
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Product Categories Management';

$pageUrl = '/admin/pages/product-categories.php';

$error = '';
$success = '';


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function categoryValue($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function categoryPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function generateCategorySlug(string $name): string
{
    $slug = strtolower(trim($name));

    $slug = preg_replace(
        '/[^a-z0-9]+/',
        '-',
        $slug
    );

    return trim($slug, '-');
}


function categoryRedirect(string $message): void
{
    $_SESSION['category_success'] = $message;

    header(
        'Location: /admin/pages/product-categories.php'
    );

    exit;
}


// ==========================================
// DEFAULT FORM VALUES
// ==========================================

$formData = [

    'id' => 0,

    'name' => '',

    'slug' => '',

    'description' => '',

    'image' => null,

    'display_order' => 0,

    'is_active' => 1

];


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['category_success'])) {

    $success = $_SESSION['category_success'];

    unset($_SESSION['category_success']);

}


// ==========================================
// HANDLE POST REQUESTS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken(
        $_POST['csrf_token'] ?? ''
    )) {

        $error = 'Invalid request. Please try again.';

    } else {

        $action = categoryPost('action');

        $id = (int) categoryPost('id');


        // ==================================
        // ADD OR UPDATE CATEGORY
        // ==================================

        if ($action === 'save') {

            $name = categoryPost('name');

            $slug = categoryPost('slug');

            $description = categoryPost(
                'description'
            );

            $displayOrder = filter_var(
                categoryPost('display_order'),
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' => 2147483647
                    ]
                ]
            );

            $isActive =
                isset($_POST['is_active']) ? 1 : 0;


            // AUTOMATIC SLUG GENERATION

            if ($slug === '') {

                $slug = generateCategorySlug($name);

            } else {

                $slug = generateCategorySlug($slug);

            }


            // GET EXISTING CATEGORY IMAGE

            $existingImage = null;

            if ($id > 0) {

                $statement = $db->prepare(
                    "SELECT image
                     FROM product_categories
                     WHERE id = :id"
                );

                $statement->execute([
                    'id' => $id
                ]);

                $existingCategory =
                    $statement->fetch(PDO::FETCH_ASSOC);

                if (!$existingCategory) {

                    $error = 'Category not found.';

                } else {

                    $existingImage =
                        $existingCategory['image'];

                }

            }


            // PRESERVE FORM VALUES

            $formData = [

                'id' => $id,

                'name' => $name,

                'slug' => $slug,

                'description' => $description,

                'image' => $existingImage,

                'display_order' =>
                    categoryPost('display_order'),

                'is_active' => $isActive

            ];


            // VALIDATION

            if ($error === '') {

                if ($name === '') {

                    $error = 'Category name is required.';

                } elseif (mb_strlen($name) > 150) {

                    $error =
                        'Category name must not exceed 150 characters.';

                } elseif ($slug === '') {

                    $error =
                        'Enter a valid slug using English letters or numbers.';

                } elseif (strlen($slug) > 180) {

                    $error =
                        'Slug must not exceed 180 characters.';

                } elseif (
                    strlen($description) > 65535
                ) {

                    $error = 'Description is too long.';

                } elseif ($displayOrder === false) {

                    $error =
                        'Enter a valid display order.';

                }

            }


            // CHECK DUPLICATE SLUG

            if ($error === '') {

                $statement = $db->prepare(
                    "SELECT id
                     FROM product_categories
                     WHERE slug = :slug
                     AND id != :id
                     LIMIT 1"
                );

                $statement->execute([

                    'slug' => $slug,

                    'id' => $id

                ]);

                if ($statement->fetchColumn()) {

                    $error =
                        'This category slug already exists. Choose a different slug.';

                }

            }


            // SAVE CATEGORY

            if ($error === '') {

                $newImage = null;

                try {

                    $image = uploadSettingsImage(
                        'image',
                        $existingImage
                    );

                    if ($image !== $existingImage) {

                        $newImage = $image;

                    }

                    $data = [

                        'name' => $name,

                        'slug' => $slug,

                        'description' =>
                            $description !== ''
                                ? $description
                                : null,

                        'image' => $image,

                        'display_order' => $displayOrder,

                        'is_active' => $isActive

                    ];


                    // UPDATE CATEGORY

                    if ($id > 0) {

                        $statement = $db->prepare(
                            "UPDATE product_categories
                             SET
                                name = :name,
                                slug = :slug,
                                description = :description,
                                image = :image,
                                display_order = :display_order,
                                is_active = :is_active
                             WHERE id = :id"
                        );

                        $data['id'] = $id;

                        $statement->execute($data);

                        categoryRedirect(
                            'Product category updated successfully.'
                        );

                    } else {

                        // INSERT NEW CATEGORY

                        $statement = $db->prepare(
                            "INSERT INTO product_categories (
                                name,
                                slug,
                                description,
                                image,
                                display_order,
                                is_active
                             ) VALUES (
                                :name,
                                :slug,
                                :description,
                                :image,
                                :display_order,
                                :is_active
                             )"
                        );

                        $statement->execute($data);

                        categoryRedirect(
                            'Product category added successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    // REMOVE NEW UPLOAD IF SAVE FAILED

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

                    if (
                        $exception instanceof PDOException
                        && (int) (
                            $exception->errorInfo[1] ?? 0
                        ) === 1062
                    ) {

                        $error =
                            'This category slug already exists.';

                    } else {

                        $error =
                            $exception instanceof RuntimeException
                            && !($exception instanceof PDOException)
                            ? $exception->getMessage()
                            : 'Unable to save category.';

                    }

                }

            }

        }


        // ==================================
        // DELETE CATEGORY
        // ==================================

        elseif ($action === 'delete') {

            if ($id <= 0) {

                $error = 'Invalid category ID.';

            } else {

                try {

                    $db->beginTransaction();

                    // LOCK CATEGORY DURING DELETION

                    $statement = $db->prepare(
                        "SELECT id
                         FROM product_categories
                         WHERE id = :id
                         FOR UPDATE"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if (!$statement->fetchColumn()) {

                        $db->rollBack();

                        $error = 'Category not found.';

                    } else {

                        // CHECK ASSOCIATED PRODUCTS

                        $statement = $db->prepare(
                            "SELECT id
                             FROM products
                             WHERE category_id = :id
                             LIMIT 1
                             FOR UPDATE"
                        );

                        $statement->execute([
                            'id' => $id
                        ]);

                        if ($statement->fetchColumn()) {

                            $db->rollBack();

                            $error =
                                'Cannot delete this category because it contains products. Move the products to another category first.';

                        } else {

                            $statement = $db->prepare(
                                "DELETE FROM product_categories
                                 WHERE id = :id"
                            );

                            $statement->execute([
                                'id' => $id
                            ]);

                            $db->commit();

                            categoryRedirect(
                                'Product category deleted successfully.'
                            );

                        }

                    }

                } catch (Throwable $exception) {

                    if ($db->inTransaction()) {

                        $db->rollBack();

                    }

                    error_log(
                        $exception->getMessage()
                    );

                    $error =
                        'Unable to delete category.';

                }

            }

        }


        // ==================================
        // ACTIVE / INACTIVE STATUS
        // ==================================

        elseif ($action === 'toggle') {

            if ($id <= 0) {

                $error = 'Invalid category ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "UPDATE product_categories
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

                        $error = 'Category not found.';

                    } else {

                        categoryRedirect(
                            'Category status updated successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log(
                        $exception->getMessage()
                    );

                    $error =
                        'Unable to update category status.';

                }

            }

        } else {

            $error = 'Invalid action.';

        }

    }

}


// ==========================================
// GET CATEGORY FOR EDITING
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && isset($_GET['edit'])
) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $statement = $db->prepare(
            "SELECT *
             FROM product_categories
             WHERE id = :id
             LIMIT 1"
        );

        $statement->execute([
            'id' => $editId
        ]);

        $category = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if ($category) {

            $formData = $category;

        } else {

            $error = 'Category not found.';

        }

    }

}


// ==========================================
// GET ALL CATEGORIES WITH PRODUCT COUNT
// ==========================================

$statement = $db->query(
    "SELECT
        c.*,
        (
            SELECT COUNT(*)
            FROM products p
            WHERE p.category_id = c.id
        ) AS product_count
     FROM product_categories c
     ORDER BY c.display_order ASC, c.id ASC"
);

$categories = $statement->fetchAll(
    PDO::FETCH_ASSOC
);


// ==========================================
// CATEGORY STATISTICS
// ==========================================

$totalCategories = count($categories);

$activeCategories = 0;

$totalProducts = 0;

foreach ($categories as $category) {

    if ((int) $category['is_active'] === 1) {

        $activeCategories++;

    }

    $totalProducts +=
        (int) $category['product_count'];

}

$inactiveCategories =
    $totalCategories - $activeCategories;

$isEditing = (int) $formData['id'] > 0;


// ==========================================
// ADMIN HEADER
// ==========================================

require __DIR__ . '/../includes/header.php';

?>


<!-- PAGE HEADING -->

<div class="page-heading">

    <div>

        <h1>Product Categories Management</h1>

        <p>
            Manage product categories,
            images and display settings.
        </p>

    </div>

    <a
        href="<?= categoryValue($pageUrl) ?>#category-form"
        class="primary-button"
    >

        + Add Category

    </a>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= categoryValue($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= categoryValue($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     CATEGORY STATISTICS
=========================================== -->

<div class="category-stats">

    <div class="stat-card">

        <div class="stat-icon">&#9638;</div>

        <h3>Total Categories</h3>

        <strong><?= $totalCategories ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10003;</div>

        <h3>Active Categories</h3>

        <strong><?= $activeCategories ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10005;</div>

        <h3>Inactive Categories</h3>

        <strong><?= $inactiveCategories ?></strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#9635;</div>

        <h3>Assigned Products</h3>

        <strong><?= $totalProducts ?></strong>

    </div>

</div>


<!-- ==========================================
     EXISTING CATEGORIES
=========================================== -->

<section class="cms-card">

    <div class="category-section-heading">

        <h2>Existing Product Categories</h2>

        <span class="category-total-label">

            <?= $totalCategories ?> Categories

        </span>

    </div>

    <div class="table-wrapper">

        <table class="admin-table category-admin-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Image</th>

                    <th>Category</th>

                    <th>Slug</th>

                    <th>Products</th>

                    <th>Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($categories)): ?>

                    <tr>

                        <td colspan="8">

                            <div class="category-empty-state">

                                <div class="category-empty-icon">

                                    &#128193;

                                </div>

                                <h3>No categories found</h3>

                                <p>
                                    Add your first product
                                    category below.
                                </p>

                                <a
                                    href="#category-form"
                                    class="primary-button"
                                >

                                    + Add Category

                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($categories as $item): ?>

                    <tr>

                        <!-- ID -->

                        <td>

                            <?= (int) $item['id'] ?>

                        </td>


                        <!-- IMAGE -->

                        <td>

                            <div class="category-table-image">

                                <?php if (!empty($item['image'])): ?>

                                    <img
                                        src="<?= categoryValue($item['image']) ?>"
                                        alt="<?= categoryValue($item['name']) ?>"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <span>&#128193;</span>

                                <?php endif; ?>

                            </div>

                        </td>


                        <!-- CATEGORY NAME -->

                        <td>

                            <strong>

                                <?= categoryValue($item['name']) ?>

                            </strong>

                            <?php if (!empty($item['description'])): ?>

                                <p class="category-description">

                                    <?= categoryValue(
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


                        <!-- SLUG -->

                        <td>

                            <span class="category-slug">

                                <?= categoryValue($item['slug']) ?>

                            </span>

                        </td>


                        <!-- PRODUCT COUNT -->

                        <td>

                            <span class="category-product-count">

                                <?= (int) $item['product_count'] ?>

                            </span>

                        </td>


                        <!-- DISPLAY ORDER -->

                        <td>

                            <?= (int) $item['display_order'] ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <form
                                method="POST"
                                action="<?= categoryValue($pageUrl) ?>"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= categoryValue(csrfToken()) ?>"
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


                        <!-- ACTIONS -->

                        <td>

                            <div class="table-actions">

                                <a
                                    href="<?= categoryValue($pageUrl) ?>?edit=<?= (int) $item['id'] ?>#category-form"
                                    class="edit-button"
                                >

                                    Edit

                                </a>


                                <?php if (
                                    (int) $item['product_count'] === 0
                                ): ?>

                                    <form
                                        method="POST"
                                        action="<?= categoryValue($pageUrl) ?>"
                                        onsubmit="return confirm('Are you sure you want to delete this category?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= categoryValue(csrfToken()) ?>"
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

                                <?php else: ?>

                                    <button
                                        type="button"
                                        class="category-disabled-button"
                                        title="This category contains products"
                                        disabled
                                    >

                                        Delete

                                    </button>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</section>


<!-- ==========================================
     ADD / EDIT CATEGORY FORM
=========================================== -->

<section class="cms-card" id="category-form">

    <h2>

        <?= $isEditing
            ? 'Edit Product Category'
            : 'Add New Product Category' ?>

    </h2>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= categoryValue($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= categoryValue(csrfToken()) ?>"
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

            <!-- CATEGORY NAME -->

            <div class="form-group">

                <label for="category_name">

                    Category Name *

                </label>

                <input
                    type="text"
                    id="category_name"
                    name="name"
                    value="<?= categoryValue($formData['name']) ?>"
                    maxlength="150"
                    placeholder="Example: Laptops"
                    required
                >

            </div>


            <!-- SLUG -->

            <div class="form-group">

                <label for="category_slug">

                    Category Slug

                </label>

                <input
                    type="text"
                    id="category_slug"
                    name="slug"
                    value="<?= categoryValue($formData['slug']) ?>"
                    maxlength="180"
                    placeholder="example-category"
                >

                <small class="form-help">

                    Automatically generated from the name.
                    You can also edit it manually.

                </small>

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group full-width">

                <label for="category_description">

                    Category Description

                </label>

                <textarea
                    id="category_description"
                    name="description"
                    rows="5"
                    placeholder="Enter category description"
                ><?= categoryValue($formData['description']) ?></textarea>

            </div>


            <!-- CATEGORY IMAGE -->

            <div class="form-group full-width">

                <label for="category_image">

                    Category Image

                </label>

                <div class="category-image-preview">

                    <img
                        id="categoryImagePreview"
                        alt="Category image preview"
                        <?php if (!empty($formData['image'])): ?>
                            src="<?= categoryValue($formData['image']) ?>"
                        <?php else: ?>
                            hidden
                        <?php endif; ?>
                    >

                    <div
                        id="categoryImagePlaceholder"
                        class="category-image-placeholder"
                        <?= !empty($formData['image'])
                            ? 'hidden'
                            : '' ?>
                    >

                        <span>&#128247;</span>

                        <p>No category image selected</p>

                    </div>

                </div>

                <input
                    type="file"
                    id="category_image"
                    name="image"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small class="form-help">

                    Supported formats: JPG, PNG and WEBP.
                    Maximum size: 2 MB.

                </small>

                <?php if ($isEditing): ?>

                    <small class="form-help">

                        Leave empty to keep the existing image.

                    </small>

                <?php endif; ?>

                <?php if (!empty($formData['image'])): ?>

                    <small class="form-help">

                        Current image:

                        <?= categoryValue($formData['image']) ?>

                    </small>

                <?php endif; ?>

            </div>


            <!-- DISPLAY ORDER -->

            <div class="form-group">

                <label for="category_display_order">

                    Display Order

                </label>

                <input
                    type="number"
                    id="category_display_order"
                    name="display_order"
                    value="<?= categoryValue($formData['display_order']) ?>"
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

                <label>Category Status</label>

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= (int) $formData['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    <span>Active Category</span>

                </label>

            </div>


            <!-- LIVE PREVIEW -->

            <div class="form-group full-width">

                <label>Live Category Preview</label>

                <div class="category-live-preview">

                    <div class="category-live-image">

                        <img
                            id="categoryLiveImage"
                            alt="Category card preview"
                            <?php if (!empty($formData['image'])): ?>
                                src="<?= categoryValue($formData['image']) ?>"
                            <?php else: ?>
                                hidden
                            <?php endif; ?>
                        >

                        <span
                            id="categoryLivePlaceholder"
                            <?= !empty($formData['image'])
                                ? 'hidden'
                                : '' ?>
                        >

                            &#128193;

                        </span>

                    </div>

                    <div class="category-live-content">

                        <h3 id="categoryLiveName">

                            <?= categoryValue(
                                $formData['name']
                                ?: 'Category Name'
                            ) ?>

                        </h3>

                        <p id="categoryLiveDescription">

                            <?= categoryValue(
                                $formData['description']
                            ) ?>

                        </p>

                        <small id="categoryLiveSlug">

                            <?= categoryValue(
                                $formData['slug']
                                ?: 'category-slug'
                            ) ?>

                        </small>

                    </div>

                </div>

            </div>

        </div>


        <!-- FORM ACTIONS -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= $isEditing
                    ? 'Update Category'
                    : 'Save Category' ?>

            </button>

            <a
                href="<?= categoryValue($pageUrl) ?>"
                class="secondary-button"
            >

                Cancel

            </a>

        </div>

        <?php if (
            $isEditing
            && !empty($formData['updated_at'])
        ): ?>

            <p class="last-updated">

                Last updated:

                <?= categoryValue($formData['updated_at']) ?>

            </p>

        <?php endif; ?>

    </form>

</section>


<!-- ==========================================
     JAVASCRIPT
=========================================== -->

<script>

    // ======================================
    // AUTOMATIC SLUG GENERATION
    // ======================================

    const categoryNameInput =
        document.getElementById('category_name');

    const categorySlugInput =
        document.getElementById('category_slug');

    const categoryDescriptionInput =
        document.getElementById('category_description');

    let slugManuallyEdited =
        <?= $isEditing ? 'true' : 'false' ?> ||
        categorySlugInput.value.trim() !== '';


    function createCategorySlug(value) {

        return value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');

    }


    function updateCategoryPreview() {

        document.getElementById(
            'categoryLiveName'
        ).textContent =
            categoryNameInput.value.trim()
            || 'Category Name';

        document.getElementById(
            'categoryLiveDescription'
        ).textContent =
            categoryDescriptionInput.value.trim();

        document.getElementById(
            'categoryLiveSlug'
        ).textContent =
            categorySlugInput.value.trim()
            || 'category-slug';

    }


    categoryNameInput.addEventListener(
        'input',
        function () {

            if (!slugManuallyEdited) {

                categorySlugInput.value =
                    createCategorySlug(this.value);

            }

            updateCategoryPreview();

        }
    );


    categorySlugInput.addEventListener(
        'input',
        function () {

            slugManuallyEdited = true;

            updateCategoryPreview();

        }
    );


    categorySlugInput.addEventListener(
        'blur',
        function () {

            this.value =
                createCategorySlug(this.value);

            if (this.value === '') {

                slugManuallyEdited = false;

                this.value = createCategorySlug(
                    categoryNameInput.value
                );

            }

            updateCategoryPreview();

        }
    );


    categoryDescriptionInput.addEventListener(
        'input',
        updateCategoryPreview
    );


    // ======================================
    // IMAGE PREVIEW
    // ======================================

    const categoryImageInput =
        document.getElementById('category_image');

    const categoryImagePreview =
        document.getElementById('categoryImagePreview');

    const categoryImagePlaceholder =
        document.getElementById(
            'categoryImagePlaceholder'
        );

    const categoryLiveImage =
        document.getElementById('categoryLiveImage');

    const categoryLivePlaceholder =
        document.getElementById(
            'categoryLivePlaceholder'
        );

    const originalCategoryImage =
        categoryImagePreview.getAttribute('src');

    let categoryPreviewUrl = null;


    function showCategoryImage(url) {

        if (url) {

            categoryImagePreview.src = url;

            categoryLiveImage.src = url;

            categoryImagePreview.hidden = false;

            categoryLiveImage.hidden = false;

            categoryImagePlaceholder.hidden = true;

            categoryLivePlaceholder.hidden = true;

        } else {

            categoryImagePreview.removeAttribute('src');

            categoryLiveImage.removeAttribute('src');

            categoryImagePreview.hidden = true;

            categoryLiveImage.hidden = true;

            categoryImagePlaceholder.hidden = false;

            categoryLivePlaceholder.hidden = false;

        }

    }


    categoryImageInput.addEventListener(
        'change',
        function () {

            if (categoryPreviewUrl) {

                URL.revokeObjectURL(
                    categoryPreviewUrl
                );

                categoryPreviewUrl = null;

            }

            const file = this.files[0];

            if (!file) {

                showCategoryImage(
                    originalCategoryImage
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
                    'Please select a JPG, PNG or WEBP image under 2 MB.'
                );

                this.value = '';

                showCategoryImage(
                    originalCategoryImage
                );

                return;

            }

            categoryPreviewUrl =
                URL.createObjectURL(file);

            showCategoryImage(
                categoryPreviewUrl
            );

        }
    );


    updateCategoryPreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
