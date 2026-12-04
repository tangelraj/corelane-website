
<?php

/*
|--------------------------------------------------------------------------
| Corelane Application Configuration
|--------------------------------------------------------------------------
*/


// ==========================================
// APPLICATION ENVIRONMENT
// ==========================================

define("APP_NAME", "Corelane Computers");

define(
    "APP_ENV",
    strtolower(
        trim(getenv("APP_ENV") ?: "development")
    )
);

define(
    "IS_PRODUCTION",
    APP_ENV === "production"
);


// ==========================================
// ERROR HANDLING
// ==========================================

ini_set("display_errors", "0");

ini_set("display_startup_errors", "0");

ini_set("log_errors", "1");

error_reporting(E_ALL);


// ==========================================
// VALIDATE APPLICATION ENVIRONMENT
// ==========================================

if (!in_array(
    APP_ENV,
    ["local", "development", "production"],
    true
)) {

    throw new RuntimeException(
        "Invalid application environment."
    );

}


// ==========================================
// APPLICATION URLS
// ==========================================

$appUrl = getenv("APP_URL");

$frontendUrl = getenv("FRONTEND_URL");


if (IS_PRODUCTION) {

    if (
        !$appUrl ||
        !$frontendUrl
    ) {

        throw new RuntimeException(
            "Production application URLs are not configured."
        );

    }

}


define(
    "APP_URL",
    rtrim(
        $appUrl ?: "http://localhost:8000",
        "/"
    )
);

define(
    "FRONTEND_URL",
    rtrim(
        $frontendUrl ?: "http://localhost:5173",
        "/"
    )
);


// ==========================================
// VALIDATE APPLICATION URLS
// ==========================================

foreach ([APP_URL, FRONTEND_URL] as $url) {

    $parts = parse_url($url);

    if (
        !filter_var($url, FILTER_VALIDATE_URL) ||
        !$parts ||
        empty($parts["host"]) ||
        !in_array(
            strtolower($parts["scheme"] ?? ""),
            ["http", "https"],
            true
        ) ||
        isset($parts["user"]) ||
        isset($parts["pass"]) ||
        isset($parts["query"]) ||
        isset($parts["fragment"]) ||
        !empty($parts["path"])
    ) {

        throw new RuntimeException(
            "Invalid application URL."
        );

    }

    if (
        IS_PRODUCTION &&
        strtolower($parts["scheme"]) !== "https"
    ) {

        throw new RuntimeException(
            "HTTPS is required in production."
        );

    }

}


// ==========================================
// PROJECT DIRECTORIES
// ==========================================

define(
    "BASE_PATH",
    dirname(__DIR__)
);

define(
    "UPLOAD_PATH",
    BASE_PATH . "/uploads/"
);

define(
    "UPLOAD_URL",
    APP_URL . "/uploads/"
);


// ==========================================
// TIMEZONE
// ==========================================

date_default_timezone_set("Asia/Kolkata");


// ==========================================
// UPLOAD CONFIGURATION
// ==========================================

define(
    "MAX_UPLOAD_SIZE",
    2 * 1024 * 1024
);

define(
    "ALLOWED_IMAGE_TYPES",
    [
        "image/jpeg",
        "image/png",
        "image/webp",
    ]
);
