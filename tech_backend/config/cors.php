
<?php

require_once __DIR__ . "/app.php";


// ==========================================
// ALLOWED FRONTEND ORIGINS
// ==========================================

$allowedOrigins = [

    FRONTEND_URL,

];


// ==========================================
// LOCAL DEVELOPMENT ORIGINS
// ==========================================

if (!IS_PRODUCTION) {

    $allowedOrigins = array_merge(

        $allowedOrigins,

        [

            "http://localhost:5173",

            "http://127.0.0.1:5173",

            "http://localhost:4173",

            "http://127.0.0.1:4173",

        ]

    );

}

$allowedOrigins = array_unique(
    $allowedOrigins
);


// ==========================================
// REQUEST ORIGIN
// ==========================================

$origin = $_SERVER["HTTP_ORIGIN"] ?? "";

$method = $_SERVER["REQUEST_METHOD"] ?? "GET";


// ==========================================
// SECURITY HEADERS
// ==========================================

header(
    "Content-Type: application/json; charset=UTF-8"
);

header(
    "X-Content-Type-Options: nosniff"
);

header(
    "X-Frame-Options: DENY"
);

header(
    "Cache-Control: no-store"
);

header(
    "Referrer-Policy: strict-origin-when-cross-origin"
);

header(
    "Vary: Origin"
);


// ==========================================
// VALIDATE REQUEST ORIGIN
// ==========================================

if ($origin !== "") {

    if (!in_array(
        $origin,
        $allowedOrigins,
        true
    )) {

        http_response_code(403);

        echo json_encode([

            "success" => false,

            "message" => "Request origin is not allowed.",

            "data" => null,

        ]);

        exit;

    }

    header(
        "Access-Control-Allow-Origin: " . $origin
    );

}


// ==========================================
// ALLOWED REQUEST METHODS
// ==========================================

header(
    "Access-Control-Allow-Methods: GET, POST, OPTIONS"
);

header(
    "Access-Control-Allow-Headers: Content-Type, Accept, Authorization"
);

header(
    "Access-Control-Max-Age: 600"
);


// ==========================================
// HANDLE PREFLIGHT REQUEST
// ==========================================

if ($method === "OPTIONS") {

    http_response_code(204);

    exit;

}
