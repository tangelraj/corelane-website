<?php
declare(strict_types=1);

require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/cors.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/response.php";


/*
|--------------------------------------------------------------------------
| Development Only
|--------------------------------------------------------------------------
*/

if (APP_ENV !== "development") {
    jsonResponse(
        false,
        "Not found.",
        null,
        404
    );
}


if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    jsonResponse(
        false,
        "Method not allowed.",
        null,
        405
    );
}


try {

    $database = new Database();

    $connection = $database->connect();

    $statement = $connection->query("SHOW TABLES");

    $tables = $statement->fetchAll(PDO::FETCH_COLUMN);


    $requiredTables = [

        "admin_users",
        "website_settings",
        "navigation_links",
        "hero_section",
        "service_benefits",
        "services_section",
        "services",
        "product_categories",
        "products",
        "about_section",
        "about_features",
        "featured_section",
        "featured_items",
        "solutions_section",
        "why_choose_section",
        "why_choose_items",
        "promotion_section",
        "contact_section",
        "contact_enquiries",
        "reviews_section",
        "customer_reviews",
        "footer_settings",
        "footer_links",

    ];


    $missingTables = array_values(
        array_diff($requiredTables, $tables)
    );


    $allTablesCreated = empty($missingTables);


    jsonResponse(

        $allTablesCreated,

        $allTablesCreated
            ? "All required database tables are available."
            : "Some database tables are missing.",

        [
            "total_tables" => count($tables),

            "required_tables" => count($requiredTables),

            "missing_tables" => $missingTables,

            "tables" => $tables,
        ],

        $allTablesCreated ? 200 : 500

    );


} catch (Throwable $exception) {

    error_log($exception->getMessage());

    jsonResponse(
        false,
        "Unable to check database tables.",
        null,
        500
    );

}
