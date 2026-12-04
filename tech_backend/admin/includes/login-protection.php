
<?php

require_once __DIR__ . '/auth.php';


// ==========================================
// LOGIN ATTEMPT CONFIGURATION
// ==========================================

const ADMIN_MAX_LOGIN_ATTEMPTS = 5;

const ADMIN_LOGIN_WINDOW = 300;

const ADMIN_LOCKOUT_SECONDS = 300;


// ==========================================
// LOGIN ATTEMPT KEY
// ==========================================

function loginAttemptKey(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    return hash(

        'sha256',

        'corelane-admin-login|' . $ip

    );
}


// ==========================================
// RESERVE LOGIN ATTEMPT
// ==========================================

function reserveLoginAttempt(PDO $db): array
{
    $key = loginAttemptKey();

    $db->beginTransaction();


    try {

        $insert = $db->prepare(

            "INSERT INTO admin_login_attempts (

                attempt_key,

                attempts,

                window_started_at,

                blocked_until

             )

             VALUES (

                :attempt_key,

                0,

                UTC_TIMESTAMP(),

                NULL

             )

             ON DUPLICATE KEY UPDATE

                attempt_key = attempt_key"

        );


        $insert->execute([

            'attempt_key' => $key,

        ]);


        $statement = $db->prepare(

            "SELECT

                attempts,

                TIMESTAMPDIFF(

                    SECOND,

                    window_started_at,

                    UTC_TIMESTAMP()

                ) AS window_age,

                COALESCE(

                    TIMESTAMPDIFF(

                        SECOND,

                        UTC_TIMESTAMP(),

                        blocked_until

                    ),

                    0

                ) AS remaining_seconds

             FROM admin_login_attempts

             WHERE attempt_key = :attempt_key

             FOR UPDATE"

        );


        $statement->execute([

            'attempt_key' => $key,

        ]);


        $record = $statement->fetch(PDO::FETCH_ASSOC);


        $remaining = (int) $record['remaining_seconds'];


        if ($remaining > 0) {

            $db->commit();

            return [

                'allowed' => false,

                'remaining' => $remaining,

            ];

        }


        $attempts = (int) $record['attempts'];

        $windowAge = (int) $record['window_age'];


        if ($windowAge >= ADMIN_LOGIN_WINDOW) {

            $reset = $db->prepare(

                "UPDATE admin_login_attempts

                 SET attempts = 0,

                     window_started_at = UTC_TIMESTAMP(),

                     blocked_until = NULL

                 WHERE attempt_key = :attempt_key"

            );


            $reset->execute([

                'attempt_key' => $key,

            ]);

            $attempts = 0;

        }


        $attempts++;


        if ($attempts >= ADMIN_MAX_LOGIN_ATTEMPTS) {

            $update = $db->prepare(

                "UPDATE admin_login_attempts

                 SET attempts = :attempts,

                     blocked_until = DATE_ADD(

                         UTC_TIMESTAMP(),

                         INTERVAL 300 SECOND

                     )

                 WHERE attempt_key = :attempt_key"

            );

        } else {

            $update = $db->prepare(

                "UPDATE admin_login_attempts

                 SET attempts = :attempts,

                     blocked_until = NULL

                 WHERE attempt_key = :attempt_key"

            );

        }


        $update->execute([

            'attempts' => $attempts,

            'attempt_key' => $key,

        ]);


        $db->commit();


        return [

            'allowed' => true,

            'remaining' => 0,

        ];


    } catch (Throwable $exception) {

        if ($db->inTransaction()) {

            $db->rollBack();

        }

        throw $exception;

    }
}


// ==========================================
// CLEAR LOGIN ATTEMPTS AFTER SUCCESS
// ==========================================

function clearLoginAttempts(PDO $db): void
{
    $statement = $db->prepare(

        "DELETE FROM admin_login_attempts

         WHERE attempt_key = :attempt_key"

    );


    $statement->execute([

        'attempt_key' => loginAttemptKey(),

    ]);
}


// ==========================================
// CLEAN OLD LOGIN ATTEMPT RECORDS
// ==========================================

function cleanupLoginAttempts(PDO $db): void
{
    $db->exec(

        "DELETE FROM admin_login_attempts

         WHERE updated_at < DATE_SUB(

             NOW(),

             INTERVAL 1 DAY

         )

         AND (

             blocked_until IS NULL

             OR blocked_until <= UTC_TIMESTAMP()

         )

         LIMIT 1000"

    );
}
