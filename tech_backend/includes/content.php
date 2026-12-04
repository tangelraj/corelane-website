
<?php

require_once __DIR__ . "/../config/app.php";

require_once __DIR__ . "/../config/cors.php";

require_once __DIR__ . "/../config/database.php";

require_once __DIR__ . "/response.php";


// ==========================================
// DATABASE CONNECTION
// ==========================================

function getDatabase(): PDO
{
    static $connection = null;

    if ($connection === null) {

        $database = new Database();

        $connection = $database->connect();

    }

    return $connection;
}


// ==========================================
// VALIDATE CONTENT TABLE
// ==========================================

function validateContentTable(string $table): void
{
    $allowedTables = [

        "website_settings",

        "navigation_links",

        "hero_section",

        "service_benefits",

        "services_section",

        "services",

        "products_section",

        "product_categories",

        "products",

        "about_section",

        "about_features",

        "featured_section",

        "featured_items",

        "solutions_section",

        "solutions_items",

        "why_choose_section",

        "why_choose_items",

        "promotion_section",

        "contact_section",

        "enquiry_types",

        "reviews_section",

        "customer_reviews",

        "footer_settings",

        "footer_links",

    ];

    if (!in_array($table, $allowedTables, true)) {

        throw new InvalidArgumentException(
            "Invalid content table."
        );

    }

}


// ==========================================
// GET SINGLE WEBSITE SECTION
// ==========================================

function getSection(string $table): ?array
{
    validateContentTable($table);

    $db = getDatabase();

    $statement = $db->query(

        "SELECT *
         FROM `$table`
         WHERE is_active = 1
         ORDER BY id ASC
         LIMIT 1"

    );

    $result = $statement->fetch(
        PDO::FETCH_ASSOC
    );

    return $result ?: null;
}


// ==========================================
// GET WEBSITE CONTENT ITEMS
// ==========================================

function getItems(string $table): array
{
    validateContentTable($table);


    $itemTables = [

        "navigation_links",

        "service_benefits",

        "services",

        "product_categories",

        "products",

        "about_features",

        "featured_items",

        "solutions_items",

        "why_choose_items",

        "enquiry_types",

        "customer_reviews",

        "footer_links",

    ];


    if (!in_array($table, $itemTables, true)) {

        throw new InvalidArgumentException(
            "Invalid content items table."
        );

    }


    $db = getDatabase();


    // ======================================
    // CUSTOMER REVIEWS
    // ======================================

    if ($table === "customer_reviews") {

        $statement = $db->query(

            "SELECT
                id,
                customer_name,
                city,
                avatar_image,
                avatar_color,
                rating,
                review_message,
                display_order,
                created_at

             FROM customer_reviews

             WHERE is_active = 1

             AND status = 'approved'

             ORDER BY display_order ASC, id ASC"

        );

        return $statement->fetchAll(
            PDO::FETCH_ASSOC
        );

    }


    // ======================================
    // OTHER CONTENT ITEMS
    // ======================================

    $sql = "SELECT *
            FROM `$table`
            WHERE is_active = 1";


    if ($table === "footer_links") {

        $sql .= " ORDER BY
                    column_number ASC,
                    display_order ASC,
                    id ASC";

    } else {

        $sql .= " ORDER BY
                    display_order ASC,
                    id ASC";

    }


    return $db->query($sql)->fetchAll(
        PDO::FETCH_ASSOC
    );

}


// ==========================================
// PUBLIC CONTENT API
// ==========================================

function contentApi(callable $callback): void
{

    // SECURITY HEADERS

    header(
        "Content-Type: application/json; charset=utf-8"
    );

    header(
        "X-Content-Type-Options: nosniff"
    );

    header(
        "Cache-Control: no-store"
    );

    header(
        "X-Frame-Options: DENY"
    );

    header(
        "Referrer-Policy: strict-origin-when-cross-origin"
    );


    // REQUEST METHOD

    $method = $_SERVER["REQUEST_METHOD"] ?? "";


    // CORS PREFLIGHT

    if ($method === "OPTIONS") {

        http_response_code(204);

        exit;

    }


    // ALLOW GET REQUESTS ONLY

    if ($method !== "GET") {

        header("Allow: GET, OPTIONS");

        jsonResponse(

            false,

            "Method not allowed.",

            null,

            405

        );

        exit;

    }


    // PROCESS API REQUEST

    try {

        $data = $callback();

        jsonResponse(

            true,

            "Content loaded successfully.",

            $data

        );

    } catch (Throwable $exception) {

        error_log(

            "Corelane content API error: "

            . $exception->getMessage()

        );

        jsonResponse(

            false,

            "Unable to load website content.",

            null,

            500

        );

    }

}
