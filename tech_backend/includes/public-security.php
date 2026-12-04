
<?php

require_once __DIR__ . '/content.php';


// ==========================================
// SECURITY EXCEPTION
// ==========================================

class PublicFormException extends RuntimeException
{
    public int $retryAfter;

    public function __construct(
        string $message,
        int $statusCode,
        int $retryAfter = 0
    ) {
        parent::__construct($message, $statusCode);

        $this->retryAfter = $retryAfter;
    }
}


// ==========================================
// READ JSON REQUEST
// ==========================================

function readPublicJson(): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {

        header('Allow: POST, OPTIONS');

        throw new PublicFormException(
            'POST method required.',
            405
        );
    }

    $contentType = strtolower(
        trim(explode(
            ';',
            $_SERVER['CONTENT_TYPE'] ?? ''
        )[0])
    );

    if ($contentType !== 'application/json') {

        throw new PublicFormException(
            'JSON request required.',
            415
        );
    }

    $rawBody = file_get_contents(
        'php://input',
        false,
        null,
        0,
        32769
    );

    if ($rawBody === false) {

        throw new PublicFormException(
            'Unable to read request.',
            400
        );
    }

    if (strlen($rawBody) > 32768) {

        throw new PublicFormException(
            'Request is too large.',
            413
        );
    }

    try {

        $input = json_decode(
            $rawBody,
            true,
            32,
            JSON_THROW_ON_ERROR
        );

    } catch (JsonException $exception) {

        throw new PublicFormException(
            'Invalid request data.',
            400
        );
    }

    if (!is_array($input) || array_is_list($input)) {

        throw new PublicFormException(
            'Invalid request data.',
            400
        );
    }

    return $input;
}


// ==========================================
// HONEYPOT PROTECTION
// ==========================================

function checkHoneypot(array $input): void
{
    $website = $input['website'] ?? '';

    if (
        !is_string($website) ||
        trim($website) !== ''
    ) {

        throw new PublicFormException(
            'Unable to accept this submission.',
            422
        );
    }
}


// ==========================================
// CLIENT IDENTIFICATION
// ==========================================

function publicClientKey(string $action): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    return hash(
        'sha256',
        'corelane-public|' . $action . '|' . $ip
    );
}


// ==========================================
// RATE LIMITING
// ==========================================

function checkPublicRateLimit(
    PDO $db,
    string $action,
    int $maxRequests,
    int $windowSeconds = 900
): void {

    $key = publicClientKey($action);

    $db->beginTransaction();

    try {

        $insert = $db->prepare(
            "INSERT INTO public_rate_limits
            (
                rate_key,
                action_name,
                request_count,
                window_started_at
            )
            VALUES (?, ?, 0, UTC_TIMESTAMP())

            ON DUPLICATE KEY UPDATE
                rate_key = rate_key"
        );

        $insert->execute([
            $key,
            $action
        ]);

        $statement = $db->prepare(
            "SELECT
                request_count,
                TIMESTAMPDIFF(
                    SECOND,
                    window_started_at,
                    UTC_TIMESTAMP()
                ) AS window_age

             FROM public_rate_limits

             WHERE rate_key = ?

             FOR UPDATE"
        );

        $statement->execute([$key]);

        $record = $statement->fetch(PDO::FETCH_ASSOC);

        $count = (int) $record['request_count'];

        $age = max(0, (int) $record['window_age']);

        if ($age >= $windowSeconds) {

            $reset = $db->prepare(
                "UPDATE public_rate_limits

                 SET request_count = 0,
                     window_started_at = UTC_TIMESTAMP()

                 WHERE rate_key = ?"
            );

            $reset->execute([$key]);

            $count = 0;

            $age = 0;
        }

        if ($count >= $maxRequests) {

            throw new PublicFormException(
                'Too many submissions. Please try again later.',
                429,
                max(1, $windowSeconds - $age)
            );
        }

        $update = $db->prepare(
            "UPDATE public_rate_limits

             SET request_count = request_count + 1

             WHERE rate_key = ?"
        );

        $update->execute([$key]);

        $db->commit();

    } catch (Throwable $exception) {

        if ($db->inTransaction()) {

            $db->rollBack();
        }

        throw $exception;
    }
}


// ==========================================
// DUPLICATE SUBMISSION PROTECTION
// ==========================================

function reservePublicSubmission(
    PDO $db,
    string $action,
    array $fields
): void {

    if (!$db->inTransaction()) {

        throw new LogicException(
            'Submission transaction required.'
        );
    }

    $normalized = [];

    foreach ($fields as $field) {

        $value = mb_strtolower(
            trim((string) $field),
            'UTF-8'
        );

        $normalized[] = preg_replace(
            '/\s+/u',
            ' ',
            $value
        );
    }

    $hash = hash(
        'sha256',
        json_encode(
            [
                $action,
                publicClientKey($action),
                $normalized
            ],
            JSON_UNESCAPED_UNICODE |
            JSON_THROW_ON_ERROR
        )
    );

    $delete = $db->prepare(
        "DELETE FROM public_submission_logs

         WHERE submission_hash = ?

         AND created_at <= DATE_SUB(
             UTC_TIMESTAMP(),
             INTERVAL 5 MINUTE
         )"
    );

    $delete->execute([$hash]);

    try {

        $insert = $db->prepare(
            "INSERT INTO public_submission_logs
            (
                submission_hash,
                action_name,
                created_at
            )
            VALUES (?, ?, UTC_TIMESTAMP())"
        );

        $insert->execute([
            $hash,
            $action
        ]);

    } catch (PDOException $exception) {

        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {

            throw new PublicFormException(
                'You have already submitted these details recently. Please wait before trying again.',
                409
            );
        }

        throw $exception;
    }
}


// ==========================================
// CLEAN EXPIRED SECURITY RECORDS
// ==========================================

function cleanupPublicSecurity(PDO $db): void
{
    try {

        $db->exec(
            "DELETE FROM public_rate_limits

             WHERE updated_at < DATE_SUB(
                 NOW(),
                 INTERVAL 1 DAY
             )

             LIMIT 1000"
        );

        $db->exec(
            "DELETE FROM public_submission_logs

             WHERE created_at < DATE_SUB(
                 UTC_TIMESTAMP(),
                 INTERVAL 1 DAY
             )

             LIMIT 1000"
        );

    } catch (Throwable $exception) {

        error_log(
            'Public security cleanup failed.'
        );
    }
}


// ==========================================
// HANDLE PUBLIC FORM ERRORS
// ==========================================

function publicFormError(
    Throwable $exception,
    ?PDO $db,
    string $fallbackMessage
): void {

    if ($db !== null && $db->inTransaction()) {

        $db->rollBack();
    }

    if ($exception instanceof PublicFormException) {

        if ($exception->retryAfter > 0) {

            header(
                'Retry-After: ' .
                $exception->retryAfter
            );
        }

        jsonResponse(
            false,
            $exception->getMessage(),
            null,
            $exception->getCode()
        );
    }

    error_log('Corelane public form submission failed.');

    jsonResponse(
        false,
        $fallbackMessage,
        null,
        500
    );
}
