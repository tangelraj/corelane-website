
<?php

/*
|--------------------------------------------------------------------------
| Corelane JSON API Response
|--------------------------------------------------------------------------
*/

function jsonResponse(
    bool $success,
    string $message,
    mixed $data = null,
    int $statusCode = 200
): void {

    // ======================================
    // HTTP RESPONSE STATUS
    // ======================================

    http_response_code($statusCode);


    // ======================================
    // RESPONSE HEADERS
    // ======================================

    header(
        "Content-Type: application/json; charset=UTF-8"
    );

    header(
        "X-Content-Type-Options: nosniff"
    );

    header(
        "Cache-Control: no-store"
    );


    // ======================================
    // RESPONSE DATA
    // ======================================

    $response = [

        "success" => $success,

        "message" => $message,

        "data" => $data,

    ];


    // ======================================
    // ENCODE JSON RESPONSE
    // ======================================

    try {

        $json = json_encode(

            $response,

            JSON_UNESCAPED_UNICODE |

            JSON_UNESCAPED_SLASHES |

            JSON_INVALID_UTF8_SUBSTITUTE |

            JSON_THROW_ON_ERROR

        );

        echo $json;

    } catch (JsonException $exception) {

        error_log(
            "Corelane JSON response encoding failed."
        );

        http_response_code(500);

        echo '{"success":false,"message":"Unable to generate response.","data":null}';

    }

    exit;

}
