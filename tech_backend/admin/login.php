
<?php

require_once __DIR__ . '/includes/auth.php';

require_once __DIR__ . '/includes/login-protection.php';


// ==========================================
// CHECK EXISTING SESSION
// ==========================================

if (isAdminLoggedIn()) {

    header('Location: /admin/dashboard.php');

    exit;

}


$error = '';

$username = '';


// ==========================================
// HANDLE LOGIN
// ==========================================

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {


    $username = is_string($_POST['username'] ?? null)

        ? trim($_POST['username'])

        : '';


    $password = is_string($_POST['password'] ?? null)

        ? $_POST['password']

        : '';



    // ======================================
    // VALIDATE CSRF TOKEN
    // ======================================

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please try again.';


    } elseif (

        $username === '' ||

        $password === ''

    ) {

        $error = 'Please enter your username and password.';


    } elseif (

        strlen($username) > 100 ||

        strlen($password) > 1024 ||

        str_contains($password, "\0")

    ) {

        $error = 'Invalid username or password.';


    } else {


        try {

            $db = adminDatabase();


            // ==================================
            // LOGIN ATTEMPT PROTECTION
            // ==================================

            $attempt = reserveLoginAttempt($db);


            if (!$attempt['allowed']) {

                $minutes = max(

                    1,

                    (int) ceil(

                        $attempt['remaining'] / 60

                    )

                );


                http_response_code(429);


                header(

                    'Retry-After: ' .

                    $attempt['remaining']

                );


                $error =

                    'Too many login attempts. '

                    . 'Please try again after '

                    . $minutes

                    . ' minute(s).';


            } else {


                // ==============================
                // FIND ADMIN ACCOUNT
                // ==============================

                $statement = $db->prepare(

                    "SELECT

                        id,

                        full_name,

                        username,

                        password_hash,

                        role

                     FROM admin_users

                     WHERE username = :username

                     AND is_active = 1

                     LIMIT 1"

                );


                $statement->execute([

                    'username' => $username,

                ]);


                $admin = $statement->fetch(

                    PDO::FETCH_ASSOC

                );


                // Dummy hash for unknown accounts.

                $hash = $admin

                    ? $admin['password_hash']

                    : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';


                $passwordValid = password_verify(

                    $password,

                    $hash

                );



                // ==============================
                // VALID LOGIN
                // ==============================

                if ($admin && $passwordValid) {


                    // Upgrade password hash when needed.

                    if (

                        password_needs_rehash(

                            $admin['password_hash'],

                            PASSWORD_DEFAULT

                        )

                    ) {

                        $newHash = password_hash(

                            $password,

                            PASSWORD_DEFAULT

                        );


                        $updatePassword = $db->prepare(

                            "UPDATE admin_users

                             SET password_hash = :hash

                             WHERE id = :id

                             AND password_hash = :old_hash"

                        );


                        $updatePassword->execute([

                            'hash' => $newHash,

                            'id' => $admin['id'],

                            'old_hash' => $admin['password_hash'],

                        ]);

                    }



                    // UPDATE LAST LOGIN

                    $update = $db->prepare(

                        "UPDATE admin_users

                         SET last_login = NOW()

                         WHERE id = :id"

                    );


                    $update->execute([

                        'id' => $admin['id'],

                    ]);



                    // CLEAR LOGIN ATTEMPTS

                    clearLoginAttempts($db);



                    // CREATE SECURE ADMIN SESSION

                    if (!session_regenerate_id(true)) {

                        throw new RuntimeException(

                            'Unable to regenerate session.'

                        );

                    }


                    $_SESSION = [];


                    $_SESSION['admin_id'] =

                        $admin['id'];


                    $_SESSION['admin_name'] =

                        $admin['full_name'];


                    $_SESSION['admin_role'] =

                        $admin['role'];


                    $_SESSION['login_time'] = time();


                    $_SESSION['last_activity'] = time();


                    $_SESSION['csrf_token'] = bin2hex(

                        random_bytes(32)

                    );



                    // CLEAN OLD ATTEMPTS

                    try {

                        cleanupLoginAttempts($db);

                    } catch (Throwable $cleanupError) {

                        error_log(

                            'Login attempt cleanup failed.'

                        );

                    }



                    // REDIRECT TO DASHBOARD

                    header(

                        'Location: /admin/dashboard.php'

                    );

                    exit;


                } else {


                    // INVALID LOGIN

                    $error =

                        'Invalid username or password.';


                }

            }


        } catch (Throwable $exception) {


            error_log(

                'Corelane admin login failed.'

            );


            $error =

                'Unable to login. Please try again.';


        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="robots"
        content="noindex, nofollow"
    >

    <title>Corelane Admin Login</title>

    <link
        rel="stylesheet"
        href="/admin/assets/admin.css"
    >

</head>

<body class="login-body">

    <div class="login-card">

        <div class="login-header">

            <div class="brand-logo">

                C

                <span></span>

            </div>

            <h1>Corelane Admin</h1>

            <p>Sign in to manage your website</p>

        </div>


        <?php if ($error !== ''): ?>

            <div
                class="error-message"
                role="alert"
            >

                <?= escapeHtml($error) ?>

            </div>

        <?php endif; ?>


        <form
            method="POST"
            action="/admin/login.php"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeHtml(csrfToken()) ?>"
            >


            <div class="form-group">

                <label for="username">

                    Username

                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter your username"
                    value="<?= escapeHtml($username) ?>"
                    autocomplete="username"
                    maxlength="100"
                    required
                >

            </div>


            <div class="form-group">

                <label for="password">

                    Password

                </label>


                <div class="password-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        maxlength="1024"
                        required
                    >

                    <button
                        type="button"
                        id="togglePassword"
                        class="password-toggle"
                        aria-label="Show password"
                        aria-pressed="false"
                    >

                        Show

                    </button>

                </div>

            </div>


            <button
                type="submit"
                class="login-button"
            >

                Sign In &rarr;

            </button>

        </form>


        <div class="login-footer">

            &copy; <?= date('Y') ?> Corelane Computers

        </div>

    </div>


    <script>

        const passwordInput =

            document.getElementById("password");


        const toggleButton =

            document.getElementById("togglePassword");


        toggleButton.addEventListener("click", () => {

            const hidden =

                passwordInput.type === "password";


            passwordInput.type =

                hidden ? "text" : "password";


            toggleButton.textContent =

                hidden ? "Hide" : "Show";


            toggleButton.setAttribute(

                "aria-label",

                hidden ? "Hide password" : "Show password"

            );


            toggleButton.setAttribute(

                "aria-pressed",

                String(hidden)

            );

        });

    </script>

</body>

</html>
