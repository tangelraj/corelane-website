<?php

declare(strict_types=1);

require_once __DIR__ . "/../config/app.php";

require_once __DIR__ . "/../config/cors.php";

require_once __DIR__ . "/../config/database.php";

require_once __DIR__ . "/../includes/response.php";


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

    $connection->query("SELECT 1");


    jsonResponse(

        true,

        "Database connected successfully.",

        [
            "application" => APP_NAME,

            "backend_status" => "running",

            "database_status" => "connected",
        ]

    );


} catch (Throwable $exception) {

    error_log($exception->getMessage());


    jsonResponse(

        false,

        "Database connection failed.",

        [
            "database_status" => "disconnected",
        ],

        500

    );

}
