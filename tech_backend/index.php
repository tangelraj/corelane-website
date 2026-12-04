<?php
declare(strict_types=1);

require_once __DIR__ . "/config/app.php";
require_once __DIR__ . "/config/cors.php";
require_once __DIR__ . "/includes/response.php";

jsonResponse(
    true,
    "Corelane Backend API is running successfully.",
    [
        "application" => APP_NAME,
        "version" => "1.0.0",
        "environment" => APP_ENV,
        "backend" => "PHP",
        "database" => "MySQL",
        "frontend" => "React",
    ]
);