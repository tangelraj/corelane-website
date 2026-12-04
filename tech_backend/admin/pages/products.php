
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

requireAdmin();

$db = adminDatabase();

$pageTitle = 'Products Management';

$pageUrl = '/admin/pages/products.php';

$error = '';
$success = '';


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function productValue($value): string
{
    return escapeHtml((string) ($value ?? ''));
}


function productPost(string $field): string
{
    $value = $_POST[$field] ?? '';

    return is_string($value)
        ? trim($value)
        : '';
}


function productSlug(string $value): string
{
    $value = strtolower(trim($value));

    $value = preg_replace(
        '/[^a-z0-9]+/',
        '-',
        $value
    );

    return trim($value, '-');
}


function productRedirect(string $message): void
{
    $_SESSION['product_success'] = $message;

    header('Location: /admin/pages/products.php');

    exit;
}


function validProductLink(string $link): bool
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

    if (filter_var($link, FILTER_VALIDATE_URL)) {

        return in_array(
            strtolower(
                parse_url($link, PHP_URL_SCHEME) ?? ''
            ),
            ['http', 'https'],
            true
        );

    }

    return false;
}


// ==========================================
// GET PRODUCT CATEGORIES
// ==========================================

$statement = $db->query(
    "SELECT id, name, is_active
     FROM product_categories
     ORDER BY display_order ASC, name ASC"
);

$categories = $statement->fetchAll(
    PDO::FETCH_ASSOC
);


// ==========================================
// DEFAULT FORM VALUES
// ==========================================

$formData = [

    'id' => 0,

    'category_id' => null,

    'name' => '',

    'slug' => '',

    'description' => '',

    'short_description' => '',

    'image' => null,

    'brand' => '',

    'model_number' => '',

    'specifications' => '',

    'price' => '',

    'button_text' => 'Enquire Now',

    'button_link' => '#contact',

    'badge_text' => '',

    'display_order' => 0,

    'is_featured' => 0,

    'is_active' => 1

];


// ==========================================
// SUCCESS MESSAGE
// ==========================================

if (!empty($_SESSION['product_success'])) {

    $success = $_SESSION['product_success'];

    unset($_SESSION['product_success']);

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

        $action = productPost('action');

        $id = (int) productPost('id');


        // ==================================
        // ADD / EDIT PRODUCT
        // ==================================

        if ($action === 'save') {

            $name = productPost('name');

            $slug = productPost('slug');

            $categoryInput =
                productPost('category_id');

            $categoryId = null;

            if ($categoryInput !== '') {

                $categoryId = filter_var(
                    $categoryInput,
                    FILTER_VALIDATE_INT,
                    [
                        'options' => [
                            'min_range' => 1
                        ]
                    ]
                );

            }

            $description =
                productPost('description');

            $shortDescription =
                productPost('short_description');

            $brand =
                productPost('brand');

            $modelNumber =
                productPost('model_number');

            $specifications =
                productPost('specifications');

            $price =
                productPost('price');

            $buttonText =
                productPost('button_text');

            $buttonLink =
                productPost('button_link');

            $badgeText =
                productPost('badge_text');

            $displayOrder = filter_var(
                productPost('display_order'),
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' => 2147483647
                    ]
                ]
            );

            $isFeatured =
                isset($_POST['is_featured']) ? 1 : 0;

            $isActive =
                isset($_POST['is_active']) ? 1 : 0;


            // GENERATE SLUG

            $slug = productSlug(
                $slug !== '' ? $slug : $name
            );


            // GET EXISTING PRODUCT IMAGE

            $existingImage = null;

            if ($id > 0) {

                $statement = $db->prepare(
                    "SELECT image
                     FROM products
                     WHERE id = :id"
                );

                $statement->execute([
                    'id' => $id
                ]);

                $existingProduct =
                    $statement->fetch(
                        PDO::FETCH_ASSOC
                    );

                if (!$existingProduct) {

                    $error = 'Product not found.';

                } else {

                    $existingImage =
                        $existingProduct['image'];

                }

            }


            // PRESERVE FORM VALUES

            $formData = [

                'id' => $id,

                'category_id' => $categoryInput,

                'name' => $name,

                'slug' => $slug,

                'description' => $description,

                'short_description' =>
                    $shortDescription,

                'image' => $existingImage,

                'brand' => $brand,

                'model_number' => $modelNumber,

                'specifications' => $specifications,

                'price' => $price,

                'button_text' => $buttonText,

                'button_link' => $buttonLink,

                'badge_text' => $badgeText,

                'display_order' =>
                    productPost('display_order'),

                'is_featured' => $isFeatured,

                'is_active' => $isActive

            ];


            // ==================================
            // VALIDATION
            // ==================================

            if ($error === '') {

                if ($name === '') {

                    $error = 'Product name is required.';

                } elseif (mb_strlen($name) > 200) {

                    $error =
                        'Product name must not exceed 200 characters.';

                } elseif (
                    $slug === ''
                    || strlen($slug) > 220
                ) {

                    $error = 'Enter a valid product slug.';

                } elseif ($categoryId === false) {

                    $error = 'Invalid product category.';

                } elseif (
                    mb_strlen($shortDescription) > 500
                ) {

                    $error =
                        'Short description must not exceed 500 characters.';

                } elseif (
                    strlen($description) > 65535
                ) {

                    $error = 'Description is too long.';

                } elseif (mb_strlen($brand) > 150) {

                    $error = 'Brand name is too long.';

                } elseif (
                    mb_strlen($modelNumber) > 150
                ) {

                    $error = 'Model number is too long.';

                } elseif (
                    strlen($specifications) > 65535
                ) {

                    $error = 'Specifications are too long.';

                } elseif (
                    $price !== ''
                    && !preg_match(
                        '/^\d{1,10}(\.\d{1,2})?$/D',
                        $price
                    )
                ) {

                    $error =
                        'Enter a valid non-negative price with up to two decimal places.';

                } elseif (
                    mb_strlen($buttonText) > 100
                ) {

                    $error = 'Button text is too long.';

                } elseif (
                    mb_strlen($buttonLink) > 500
                    || !validProductLink($buttonLink)
                ) {

                    $error = 'Enter a valid button link.';

                } elseif (
                    mb_strlen($badgeText) > 100
                ) {

                    $error = 'Badge text is too long.';

                } elseif ($displayOrder === false) {

                    $error = 'Enter a valid display order.';

                }

            }


            // ==================================
            // VALIDATE CATEGORY
            // ==================================

            if (
                $error === ''
                && $categoryId !== null
            ) {

                $statement = $db->prepare(
                    "SELECT id
                     FROM product_categories
                     WHERE id = :id"
                );

                $statement->execute([
                    'id' => $categoryId
                ]);

                if (!$statement->fetchColumn()) {

                    $error =
                        'Selected category does not exist.';

                }

            }


            // ==================================
            // CHECK DUPLICATE SLUG
            // ==================================

            if ($error === '') {

                $statement = $db->prepare(
                    "SELECT id
                     FROM products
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
                        'This product slug already exists.';

                }

            }


            // ==================================
            // SAVE PRODUCT
            // ==================================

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

                        'category_id' => $categoryId,

                        'name' => $name,

                        'slug' => $slug,

                        'description' =>
                            $description !== ''
                                ? $description
                                : null,

                        'short_description' =>
                            $shortDescription !== ''
                                ? $shortDescription
                                : null,

                        'image' => $image,

                        'brand' =>
                            $brand !== ''
                                ? $brand
                                : null,

                        'model_number' =>
                            $modelNumber !== ''
                                ? $modelNumber
                                : null,

                        'specifications' =>
                            $specifications !== ''
                                ? $specifications
                                : null,

                        'price' =>
                            $price !== ''
                                ? $price
                                : null,

                        'button_text' => $buttonText,

                        'button_link' =>
                            $buttonLink !== ''
                                ? $buttonLink
                                : null,

                        'badge_text' =>
                            $badgeText !== ''
                                ? $badgeText
                                : null,

                        'display_order' =>
                            $displayOrder,

                        'is_featured' =>
                            $isFeatured,

                        'is_active' =>
                            $isActive

                    ];


                    // UPDATE PRODUCT

                    if ($id > 0) {

                        $statement = $db->prepare(
                            "UPDATE products
                             SET
                                category_id = :category_id,
                                name = :name,
                                slug = :slug,
                                description = :description,
                                short_description = :short_description,
                                image = :image,
                                brand = :brand,
                                model_number = :model_number,
                                specifications = :specifications,
                                price = :price,
                                button_text = :button_text,
                                button_link = :button_link,
                                badge_text = :badge_text,
                                display_order = :display_order,
                                is_featured = :is_featured,
                                is_active = :is_active
                             WHERE id = :id"
                        );

                        $data['id'] = $id;

                        $statement->execute($data);

                        productRedirect(
                            'Product updated successfully.'
                        );

                    } else {

                        // INSERT NEW PRODUCT

                        $statement = $db->prepare(
                            "INSERT INTO products (
                                category_id,
                                name,
                                slug,
                                description,
                                short_description,
                                image,
                                brand,
                                model_number,
                                specifications,
                                price,
                                button_text,
                                button_link,
                                badge_text,
                                display_order,
                                is_featured,
                                is_active
                             ) VALUES (
                                :category_id,
                                :name,
                                :slug,
                                :description,
                                :short_description,
                                :image,
                                :brand,
                                :model_number,
                                :specifications,
                                :price,
                                :button_text,
                                :button_link,
                                :badge_text,
                                :display_order,
                                :is_featured,
                                :is_active
                             )"
                        );

                        $statement->execute($data);

                        productRedirect(
                            'Product added successfully.'
                        );

                    }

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
                            'This product slug already exists.';

                    } else {

                        $error =
                            $exception instanceof RuntimeException
                            && !($exception instanceof PDOException)
                            ? $exception->getMessage()
                            : 'Unable to save product.';

                    }

                }

            }

        }


        // ==================================
        // DELETE PRODUCT
        // ==================================

        elseif ($action === 'delete') {

            if ($id <= 0) {

                $error = 'Invalid product ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "DELETE FROM products
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if ($statement->rowCount() === 0) {

                        $error = 'Product not found.';

                    } else {

                        productRedirect(
                            'Product deleted successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log(
                        $exception->getMessage()
                    );

                    $error = 'Unable to delete product.';

                }

            }

        }


        // ==================================
        // ACTIVE / INACTIVE
        // ==================================

        elseif ($action === 'toggle') {

            if ($id <= 0) {

                $error = 'Invalid product ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "UPDATE products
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

                        $error = 'Product not found.';

                    } else {

                        productRedirect(
                            'Product status updated successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log(
                        $exception->getMessage()
                    );

                    $error =
                        'Unable to update product status.';

                }

            }

        }


        // ==================================
        // FEATURED PRODUCT STATUS
        // ==================================

        elseif ($action === 'toggle_featured') {

            if ($id <= 0) {

                $error = 'Invalid product ID.';

            } else {

                try {

                    $statement = $db->prepare(
                        "UPDATE products
                         SET is_featured =
                            CASE
                                WHEN is_featured = 1 THEN 0
                                ELSE 1
                            END
                         WHERE id = :id"
                    );

                    $statement->execute([
                        'id' => $id
                    ]);

                    if ($statement->rowCount() === 0) {

                        $error = 'Product not found.';

                    } else {

                        productRedirect(
                            'Featured status updated successfully.'
                        );

                    }

                } catch (Throwable $exception) {

                    error_log(
                        $exception->getMessage()
                    );

                    $error =
                        'Unable to update featured status.';

                }

            }

        } else {

            $error = 'Invalid action.';

        }

    }

}


// ==========================================
// GET PRODUCT FOR EDITING
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && isset($_GET['edit'])
) {

    $editId = (int) $_GET['edit'];

    if ($editId > 0) {

        $statement = $db->prepare(
            "SELECT *
             FROM products
             WHERE id = :id
             LIMIT 1"
        );

        $statement->execute([
            'id' => $editId
        ]);

        $product = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if ($product) {

            $formData = $product;

        } else {

            $error = 'Product not found.';

        }

    }

}


// ==========================================
// SEARCH AND FILTER
// ==========================================

$search = isset($_GET['search'])
    && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';

$filterCategory =
    (int) ($_GET['category'] ?? 0);

$filterStatus =
    isset($_GET['status'])
    && is_string($_GET['status'])
    ? $_GET['status']
    : '';

$conditions = [];

$params = [];


if ($search !== '') {

    $conditions[] =
        "(p.name LIKE :search1
          OR p.brand LIKE :search2
          OR p.model_number LIKE :search3
          OR p.slug LIKE :search4)";

    $params['search1'] = '%' . $search . '%';

    $params['search2'] = '%' . $search . '%';

    $params['search3'] = '%' . $search . '%';

    $params['search4'] = '%' . $search . '%';

}


if ($filterCategory > 0) {

    $conditions[] =
        'p.category_id = :category_id';

    $params['category_id'] =
        $filterCategory;

}


if ($filterStatus === 'active') {

    $conditions[] = 'p.is_active = 1';

} elseif ($filterStatus === 'inactive') {

    $conditions[] =
        'COALESCE(p.is_active, 0) = 0';

} elseif ($filterStatus === 'featured') {

    $conditions[] = 'p.is_featured = 1';

}


$sql = "
    SELECT
        p.*,
        c.name AS category_name
    FROM products p
    LEFT JOIN product_categories c
        ON p.category_id = c.id
";


if (!empty($conditions)) {

    $sql .= ' WHERE '
        . implode(' AND ', $conditions);

}


$sql .= "
    ORDER BY
        p.display_order ASC,
        p.id ASC
";


$statement = $db->prepare($sql);

$statement->execute($params);

$products = $statement->fetchAll(
    PDO::FETCH_ASSOC
);


// ==========================================
// PRODUCT STATISTICS
// ==========================================

$stats = $db->query(
    "SELECT
        COUNT(*) AS total_products,
        COALESCE(
            SUM(is_active = 1), 0
        ) AS active_products,
        COALESCE(
            SUM(COALESCE(is_active, 0) = 0), 0
        ) AS inactive_products,
        COALESCE(
            SUM(is_featured = 1), 0
        ) AS featured_products
     FROM products"
)->fetch(PDO::FETCH_ASSOC);


$isEditing =
    (int) $formData['id'] > 0;


// ==========================================
// ADMIN HEADER
// ==========================================

require __DIR__ . '/../includes/header.php';

?>


<!-- PAGE HEADING -->

<div class="page-heading">

    <div>

        <h1>Products Management</h1>

        <p>
            Manage products, categories,
            images, pricing and specifications.
        </p>

    </div>

    <a
        href="<?= productValue($pageUrl) ?>#product-form"
        class="primary-button"
    >

        + Add Product

    </a>

</div>


<!-- SUCCESS MESSAGE -->

<?php if ($success !== ''): ?>

    <div class="success-message">

        <?= productValue($success) ?>

    </div>

<?php endif; ?>


<!-- ERROR MESSAGE -->

<?php if ($error !== ''): ?>

    <div class="error-message" role="alert">

        <?= productValue($error) ?>

    </div>

<?php endif; ?>


<!-- ==========================================
     PRODUCT STATISTICS
=========================================== -->

<div class="product-stats">

    <div class="stat-card">

        <div class="stat-icon">&#9635;</div>

        <h3>Total Products</h3>

        <strong>

            <?= (int) $stats['total_products'] ?>

        </strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10003;</div>

        <h3>Active Products</h3>

        <strong>

            <?= (int) $stats['active_products'] ?>

        </strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#10005;</div>

        <h3>Inactive Products</h3>

        <strong>

            <?= (int) $stats['inactive_products'] ?>

        </strong>

    </div>

    <div class="stat-card">

        <div class="stat-icon">&#9733;</div>

        <h3>Featured Products</h3>

        <strong>

            <?= (int) $stats['featured_products'] ?>

        </strong>

    </div>

</div>


<!-- ==========================================
     PRODUCTS TABLE
=========================================== -->

<section class="cms-card">

    <div class="product-section-heading">

        <h2>Existing Products</h2>

        <span class="category-total-label">

            <?= count($products) ?> Products

        </span>

    </div>


    <!-- SEARCH AND FILTER -->

    <form
        method="GET"
        action="<?= productValue($pageUrl) ?>"
        class="product-filter-form"
    >

        <input
            type="search"
            name="search"
            value="<?= productValue($search) ?>"
            placeholder="Search name, brand or model..."
        >

        <select name="category">

            <option value="0">

                All Categories

            </option>

            <?php foreach ($categories as $category): ?>

                <option
                    value="<?= (int) $category['id'] ?>"
                    <?= $filterCategory === (int) $category['id']
                        ? 'selected'
                        : '' ?>
                >

                    <?= productValue($category['name']) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <select name="status">

            <option value="">All Status</option>

            <option
                value="active"
                <?= $filterStatus === 'active'
                    ? 'selected'
                    : '' ?>
            >

                Active

            </option>

            <option
                value="inactive"
                <?= $filterStatus === 'inactive'
                    ? 'selected'
                    : '' ?>
            >

                Inactive

            </option>

            <option
                value="featured"
                <?= $filterStatus === 'featured'
                    ? 'selected'
                    : '' ?>
            >

                Featured

            </option>

        </select>

        <button
            type="submit"
            class="primary-button"
        >

            Search

        </button>

        <a
            href="<?= productValue($pageUrl) ?>"
            class="secondary-button"
        >

            Reset

        </a>

    </form>


    <!-- PRODUCTS TABLE -->

    <div class="table-wrapper">

        <table class="admin-table product-admin-table">

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Image</th>

                    <th>Product</th>

                    <th>Category</th>

                    <th>Price</th>

                    <th>Featured</th>

                    <th>Order</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($products)): ?>

                    <tr>

                        <td colspan="9">

                            <div class="category-empty-state">

                                <div class="category-empty-icon">

                                    &#128230;

                                </div>

                                <h3>No products found</h3>

                                <p>

                                    Add a product or change
                                    your search filters.

                                </p>

                                <a
                                    href="<?= productValue($pageUrl) ?>#product-form"
                                    class="primary-button"
                                >

                                    + Add Product

                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>


                <?php foreach ($products as $item): ?>

                    <tr>

                        <td>

                            <?= (int) $item['id'] ?>

                        </td>


                        <!-- PRODUCT IMAGE -->

                        <td>

                            <div class="product-table-image">

                                <?php if (!empty($item['image'])): ?>

                                    <img
                                        src="<?= productValue($item['image']) ?>"
                                        alt="<?= productValue($item['name']) ?>"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <span>&#128230;</span>

                                <?php endif; ?>

                            </div>

                        </td>


                        <!-- PRODUCT DETAILS -->

                        <td>

                            <strong>

                                <?= productValue($item['name']) ?>

                            </strong>

                            <?php if (!empty($item['brand'])): ?>

                                <p class="product-table-brand">

                                    <?= productValue($item['brand']) ?>

                                    <?= productValue($item['model_number']) ?>

                                </p>

                            <?php endif; ?>

                            <?php if (!empty($item['badge_text'])): ?>

                                <span class="product-small-badge">

                                    <?= productValue($item['badge_text']) ?>

                                </span>

                            <?php endif; ?>

                        </td>


                        <!-- CATEGORY -->

                        <td>

                            <?= productValue(
                                $item['category_name']
                                ?? 'Uncategorized'
                            ) ?>

                        </td>


                        <!-- PRICE -->

                        <td>

                            <?php if ($item['price'] !== null): ?>

                                <strong class="product-table-price">

                                    ₹<?= number_format(
                                        (float) $item['price'],
                                        2
                                    ) ?>

                                </strong>

                            <?php else: ?>

                                <span class="product-enquiry-price">

                                    On Enquiry

                                </span>

                            <?php endif; ?>

                        </td>


                        <!-- FEATURED STATUS -->

                        <td>

                            <form
                                method="POST"
                                action="<?= productValue($pageUrl) ?>"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= productValue(csrfToken()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="toggle_featured"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $item['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="product-featured-button <?= (int) $item['is_featured'] === 1
                                        ? 'featured-active'
                                        : '' ?>"
                                    title="Toggle featured status"
                                >

                                    <?= (int) $item['is_featured'] === 1
                                        ? '★ Featured'
                                        : '☆ Normal' ?>

                                </button>

                            </form>

                        </td>


                        <!-- ORDER -->

                        <td>

                            <?= (int) $item['display_order'] ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <form
                                method="POST"
                                action="<?= productValue($pageUrl) ?>"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= productValue(csrfToken()) ?>"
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
                                    href="<?= productValue($pageUrl) ?>?edit=<?= (int) $item['id'] ?>#product-form"
                                    class="edit-button"
                                >

                                    Edit

                                </a>

                                <form
                                    method="POST"
                                    action="<?= productValue($pageUrl) ?>"
                                    onsubmit="return confirm('Are you sure you want to permanently delete this product?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= productValue(csrfToken()) ?>"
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


<!-- ==========================================
     ADD / EDIT PRODUCT
=========================================== -->

<section class="cms-card" id="product-form">

    <h2>

        <?= $isEditing
            ? 'Edit Product'
            : 'Add New Product' ?>

    </h2>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= productValue($pageUrl) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= productValue(csrfToken()) ?>"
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


        <!-- BASIC PRODUCT INFORMATION -->

        <h3 class="product-form-heading">

            Basic Product Information

        </h3>

        <div class="form-grid">

            <div class="form-group">

                <label for="product_name">

                    Product Name *

                </label>

                <input
                    type="text"
                    id="product_name"
                    name="name"
                    value="<?= productValue($formData['name']) ?>"
                    maxlength="200"
                    placeholder="Enter product name"
                    required
                >

            </div>

            <div class="form-group">

                <label for="product_slug">

                    Product Slug

                </label>

                <input
                    type="text"
                    id="product_slug"
                    name="slug"
                    value="<?= productValue($formData['slug']) ?>"
                    maxlength="220"
                    placeholder="product-name"
                >

                <small class="form-help">

                    Automatically generated from product name.

                </small>

            </div>


            <!-- CATEGORY -->

            <div class="form-group">

                <label for="product_category">

                    Product Category

                </label>

                <select
                    id="product_category"
                    name="category_id"
                >

                    <option value="">

                        Select Category

                    </option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= (int) $category['id'] ?>"
                            <?= (int) $formData['category_id'] === (int) $category['id']
                                ? 'selected'
                                : '' ?>
                        >

                            <?= productValue($category['name']) ?>

                            <?= (int) $category['is_active'] !== 1
                                ? ' (Inactive)'
                                : '' ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <small class="form-help">

                    <a href="/admin/pages/product-categories.php">

                        Manage Product Categories

                    </a>

                </small>

            </div>


            <!-- BRAND -->

            <div class="form-group">

                <label for="product_brand">

                    Brand

                </label>

                <input
                    type="text"
                    id="product_brand"
                    name="brand"
                    value="<?= productValue($formData['brand']) ?>"
                    maxlength="150"
                    placeholder="Example: Dell, HP, Lenovo"
                >

            </div>


            <!-- MODEL NUMBER -->

            <div class="form-group">

                <label for="product_model_number">

                    Model Number

                </label>

                <input
                    type="text"
                    id="product_model_number"
                    name="model_number"
                    value="<?= productValue($formData['model_number']) ?>"
                    maxlength="150"
                    placeholder="Enter model number"
                >

            </div>


            <!-- PRICE -->

            <div class="form-group">

                <label for="product_price">

                    Price (₹)

                </label>

                <input
                    type="number"
                    id="product_price"
                    name="price"
                    value="<?= productValue($formData['price']) ?>"
                    min="0"
                    max="9999999999.99"
                    step="0.01"
                    placeholder="Example: 45000"
                >

                <small class="form-help">

                    Leave empty for enquiry-based pricing.

                </small>

            </div>


            <!-- SHORT DESCRIPTION -->

            <div class="form-group full-width">

                <label for="product_short_description">

                    Short Description

                </label>

                <textarea
                    id="product_short_description"
                    name="short_description"
                    rows="3"
                    maxlength="500"
                    placeholder="Short description for product card"
                ><?= productValue($formData['short_description']) ?></textarea>

            </div>


            <!-- FULL DESCRIPTION -->

            <div class="form-group full-width">

                <label for="product_description">

                    Full Product Description

                </label>

                <textarea
                    id="product_description"
                    name="description"
                    rows="6"
                    placeholder="Enter detailed product information"
                ><?= productValue($formData['description']) ?></textarea>

            </div>


            <!-- SPECIFICATIONS -->

            <div class="form-group full-width">

                <label for="product_specifications">

                    Technical Specifications

                </label>

                <textarea
                    id="product_specifications"
                    name="specifications"
                    rows="7"
                    placeholder="Processor: Intel Core i5&#10;RAM: 16 GB&#10;Storage: 512 GB SSD&#10;Display: 15.6 inches"
                ><?= productValue($formData['specifications']) ?></textarea>

                <small class="form-help">

                    Enter each specification on a new line.

                </small>

            </div>

        </div>


        <!-- ==================================
             PRODUCT IMAGE
        =================================== -->

        <h3 class="product-form-heading">

            Product Image

        </h3>

        <div class="form-grid">

            <div class="form-group full-width">

                <label for="product_image">

                    Upload Product Image

                </label>

                <div class="product-image-preview">

                    <img
                        id="productImagePreview"
                        alt="Product image preview"
                        <?php if (!empty($formData['image'])): ?>
                            src="<?= productValue($formData['image']) ?>"
                        <?php else: ?>
                            hidden
                        <?php endif; ?>
                    >

                    <div
                        id="productImagePlaceholder"
                        class="category-image-placeholder"
                        <?= !empty($formData['image'])
                            ? 'hidden'
                            : '' ?>
                    >

                        <span>&#128247;</span>

                        <p>No product image selected</p>

                    </div>

                </div>

                <input
                    type="file"
                    id="product_image"
                    name="image"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small class="form-help">

                    JPG, PNG or WEBP. Maximum 2 MB.

                </small>

                <?php if ($isEditing): ?>

                    <small class="form-help">

                        Leave empty to keep the existing image.

                    </small>

                <?php endif; ?>

                <?php if (!empty($formData['image'])): ?>

                    <small class="form-help">

                        Current image:

                        <?= productValue($formData['image']) ?>

                    </small>

                <?php endif; ?>

            </div>

        </div>


        <!-- ==================================
             BUTTON AND BADGE SETTINGS
        =================================== -->

        <h3 class="product-form-heading">

            Button and Badge Settings

        </h3>

        <div class="form-grid">

            <div class="form-group">

                <label for="product_button_text">

                    Button Text

                </label>

                <input
                    type="text"
                    id="product_button_text"
                    name="button_text"
                    value="<?= productValue($formData['button_text']) ?>"
                    maxlength="100"
                    placeholder="Enquire Now"
                >

            </div>

            <div class="form-group">

                <label for="product_button_link">

                    Button Link

                </label>

                <input
                    type="text"
                    id="product_button_link"
                    name="button_link"
                    value="<?= productValue($formData['button_link']) ?>"
                    maxlength="500"
                    placeholder="#contact"
                >

            </div>

            <div class="form-group">

                <label for="product_badge_text">

                    Badge Text

                </label>

                <input
                    type="text"
                    id="product_badge_text"
                    name="badge_text"
                    value="<?= productValue($formData['badge_text']) ?>"
                    maxlength="100"
                    placeholder="Example: New Arrival"
                >

                <small class="form-help">

                    Optional product label.

                </small>

            </div>

            <div class="form-group">

                <label for="product_display_order">

                    Display Order

                </label>

                <input
                    type="number"
                    id="product_display_order"
                    name="display_order"
                    value="<?= productValue($formData['display_order']) ?>"
                    min="0"
                    max="2147483647"
                    required
                >

                <small class="form-help">

                    Lower numbers appear first.

                </small>

            </div>

            <div class="form-group">

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_featured"
                        value="1"
                        <?= (int) $formData['is_featured'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    <span>Featured Product</span>

                </label>

            </div>

            <div class="form-group">

                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= (int) $formData['is_active'] === 1
                            ? 'checked'
                            : '' ?>
                    >

                    <span>Active Product</span>

                </label>

            </div>

        </div>


        <!-- ==================================
             LIVE PRODUCT PREVIEW
        =================================== -->

        <h3 class="product-form-heading">

            Live Product Card Preview

        </h3>

        <div class="product-live-preview">

            <div class="product-live-image">

                <span
                    class="product-preview-badge"
                    id="productLiveBadge"
                    <?= empty($formData['badge_text'])
                        ? 'hidden'
                        : '' ?>
                >

                    <?= productValue($formData['badge_text']) ?>

                </span>

                <img
                    id="productLiveImage"
                    alt="Product preview"
                    <?php if (!empty($formData['image'])): ?>
                        src="<?= productValue($formData['image']) ?>"
                    <?php else: ?>
                        hidden
                    <?php endif; ?>
                >

                <span
                    id="productLivePlaceholder"
                    class="product-preview-placeholder"
                    <?= !empty($formData['image'])
                        ? 'hidden'
                        : '' ?>
                >

                    &#128230;

                </span>

            </div>

            <div class="product-live-content">

                <small id="productLiveBrand">

                    <?= productValue($formData['brand']) ?>

                </small>

                <h3 id="productLiveName">

                    <?= productValue(
                        $formData['name'] ?: 'Product Name'
                    ) ?>

                </h3>

                <p id="productLiveDescription">

                    <?= productValue(
                        $formData['short_description']
                    ) ?>

                </p>

                <strong
                    class="product-preview-price"
                    id="productLivePrice"
                ></strong>

                <span
                    class="product-preview-button"
                    id="productLiveButton"
                >

                    <?= productValue(
                        $formData['button_text']
                    ) ?>

                </span>

            </div>

        </div>


        <!-- FORM ACTIONS -->

        <div class="form-actions">

            <button
                type="submit"
                class="primary-button"
            >

                <?= $isEditing
                    ? 'Update Product'
                    : 'Save Product' ?>

            </button>

            <a
                href="<?= productValue($pageUrl) ?>"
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

                <?= productValue($formData['updated_at']) ?>

            </p>

        <?php endif; ?>

    </form>

</section>


<!-- ==========================================
     JAVASCRIPT
=========================================== -->

<script>

    const productNameInput =
        document.getElementById('product_name');

    const productSlugInput =
        document.getElementById('product_slug');

    const productBrandInput =
        document.getElementById('product_brand');

    const productDescriptionInput =
        document.getElementById(
            'product_short_description'
        );

    const productPriceInput =
        document.getElementById('product_price');

    const productButtonInput =
        document.getElementById(
            'product_button_text'
        );

    const productBadgeInput =
        document.getElementById(
            'product_badge_text'
        );


    // AUTOMATIC SLUG GENERATION

    let productSlugEdited =
        <?= $isEditing ? 'true' : 'false' ?> ||
        productSlugInput.value.trim() !== '';


    function createProductSlug(value) {

        return value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');

    }


    productNameInput.addEventListener(
        'input',
        function () {

            if (!productSlugEdited) {

                productSlugInput.value =
                    createProductSlug(this.value);

            }

            updateProductPreview();

        }
    );


    productSlugInput.addEventListener(
        'input',
        function () {

            productSlugEdited = true;

        }
    );


    productSlugInput.addEventListener(
        'blur',
        function () {

            this.value =
                createProductSlug(this.value);

            if (this.value === '') {

                productSlugEdited = false;

                this.value = createProductSlug(
                    productNameInput.value
                );

            }

        }
    );


    // ======================================
    // LIVE PRODUCT PREVIEW
    // ======================================

    function updateProductPreview() {

        document.getElementById(
            'productLiveName'
        ).textContent =
            productNameInput.value.trim()
            || 'Product Name';


        document.getElementById(
            'productLiveBrand'
        ).textContent =
            productBrandInput.value.trim();


        document.getElementById(
            'productLiveDescription'
        ).textContent =
            productDescriptionInput.value.trim();


        const price =
            productPriceInput.value.trim();

        document.getElementById(
            'productLivePrice'
        ).textContent =
            price !== ''
            && Number.isFinite(Number(price))
            && Number(price) >= 0

                ? new Intl.NumberFormat(
                    'en-IN',
                    {
                        style: 'currency',
                        currency: 'INR'
                    }
                ).format(Number(price))

                : 'Price on Enquiry';


        const button =
            document.getElementById(
                'productLiveButton'
            );

        button.textContent =
            productButtonInput.value.trim();

        button.hidden =
            productButtonInput.value.trim() === '';


        const badge =
            document.getElementById(
                'productLiveBadge'
            );

        badge.textContent =
            productBadgeInput.value.trim();

        badge.hidden =
            productBadgeInput.value.trim() === '';

    }


    [
        productBrandInput,

        productDescriptionInput,

        productPriceInput,

        productButtonInput,

        productBadgeInput

    ].forEach(function (element) {

        element.addEventListener(
            'input',
            updateProductPreview
        );

    });


    // ======================================
    // PRODUCT IMAGE PREVIEW
    // ======================================

    const productImageInput =
        document.getElementById('product_image');

    const productImagePreview =
        document.getElementById(
            'productImagePreview'
        );

    const productImagePlaceholder =
        document.getElementById(
            'productImagePlaceholder'
        );

    const productLiveImage =
        document.getElementById(
            'productLiveImage'
        );

    const productLivePlaceholder =
        document.getElementById(
            'productLivePlaceholder'
        );

    const originalProductImage =
        productImagePreview.getAttribute('src');

    let productPreviewUrl = null;


    function showProductImage(url) {

        if (url) {

            productImagePreview.src = url;

            productLiveImage.src = url;

            productImagePreview.hidden = false;

            productLiveImage.hidden = false;

            productImagePlaceholder.hidden = true;

            productLivePlaceholder.hidden = true;

        } else {

            productImagePreview.removeAttribute('src');

            productLiveImage.removeAttribute('src');

            productImagePreview.hidden = true;

            productLiveImage.hidden = true;

            productImagePlaceholder.hidden = false;

            productLivePlaceholder.hidden = false;

        }

    }


    productImageInput.addEventListener(
        'change',
        function () {

            if (productPreviewUrl) {

                URL.revokeObjectURL(
                    productPreviewUrl
                );

                productPreviewUrl = null;

            }

            const file = this.files[0];

            if (!file) {

                showProductImage(
                    originalProductImage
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

                showProductImage(
                    originalProductImage
                );

                return;

            }

            productPreviewUrl =
                URL.createObjectURL(file);

            showProductImage(
                productPreviewUrl
            );

        }
    );


    updateProductPreview();

</script>


<?php

require __DIR__ . '/../includes/footer.php';

?>
