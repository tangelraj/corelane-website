<?php

/*
|--------------------------------------------------------------------------
| Corelane Database Configuration
|--------------------------------------------------------------------------
|
| Local Development:
| XAMPP MySQL
|
| Production:
| Render + Aiven Cloud MySQL
|
|--------------------------------------------------------------------------
*/

class Database
{
    private string $host;
    private string $port;
    private string $database;
    private string $username;
    private string $password;

    private bool $isProduction;

    private ?string $sslCa = null;

    private ?PDO $connection = null;


    // ==========================================
    // DATABASE CONFIGURATION
    // ==========================================

    public function __construct()
    {
        $environment = strtolower(
            trim(getenv("APP_ENV") ?: "local")
        );

        if (!in_array(
            $environment,
            ["local", "development", "production"],
            true
        )) {
            throw new RuntimeException(
                "Invalid application environment."
            );
        }

        $this->isProduction =
            $environment === "production";


        // ======================================
        // REQUIRED PRODUCTION VARIABLES
        // ======================================

        if ($this->isProduction) {

            $requiredVariables = [
                "DB_HOST",
                "DB_PORT",
                "DB_NAME",
                "DB_USER",
                "DB_PASSWORD",
                "DB_SSL_CA",
            ];

            foreach ($requiredVariables as $variable) {

                $value = getenv($variable);

                if (
                    $value === false ||
                    trim($value) === ""
                ) {
                    error_log(
                        "Corelane missing environment variable: "
                        . $variable
                    );

                    throw new RuntimeException(
                        "Missing database configuration: "
                        . $variable
                    );
                }
            }
        }


        // ======================================
        // DATABASE SETTINGS
        // ======================================

        $this->host = trim(
            getenv("DB_HOST") ?: "127.0.0.1"
        );

        $this->port = trim(
            getenv("DB_PORT") ?: "3306"
        );

        $this->database = trim(
            getenv("DB_NAME") ?: "corelane_db"
        );

        $this->username = trim(
            getenv("DB_USER") ?: "root"
        );

        $password = getenv("DB_PASSWORD");

        $this->password = $password !== false
            ? $password
            : "";


        // ======================================
        // VALIDATE DATABASE PORT
        // ======================================

        if (
            !ctype_digit($this->port) ||
            (int) $this->port < 1 ||
            (int) $this->port > 65535
        ) {
            throw new RuntimeException(
                "Invalid database port."
            );
        }


        // ======================================
        // PRODUCTION SECURITY VALIDATION
        // ======================================

        if ($this->isProduction) {

            if (
                strtolower($this->username) === "root"
            ) {
                throw new RuntimeException(
                    "Root database access is not allowed in production."
                );
            }

            if (trim($this->password) === "") {

                throw new RuntimeException(
                    "Database password is required in production."
                );
            }
        }


        // ======================================
        // CONFIGURE SSL CERTIFICATE
        // ======================================

        $this->configureSslCertificate();
    }


    // ==========================================
    // SSL CERTIFICATE CONFIGURATION
    // ==========================================

    private function configureSslCertificate(): void
    {
        $configuredPath = getenv("DB_SSL_CA");

        if (
            $configuredPath !== false &&
            trim($configuredPath) !== ""
        ) {
            $configuredPath = trim($configuredPath);

        } else {

            $configuredPath = null;
        }


        // Local XAMPP without SSL

        if (
            !$this->isProduction &&
            $configuredPath === null
        ) {
            return;
        }


        // ======================================
        // POSSIBLE CERTIFICATE LOCATIONS
        // ======================================

        $possiblePaths = [];

        if ($configuredPath !== null) {

            $possiblePaths[] = $configuredPath;
        }


        // Render Docker certificate locations

        if ($this->isProduction) {

            $possiblePaths[] =
                "/etc/secrets/ca.pem";

            $possiblePaths[] =
                "/var/www/html/certificates/ca.pem";
        }

        $possiblePaths = array_unique(
            $possiblePaths
        );


        // ======================================
        // FIND READABLE CERTIFICATE
        // ======================================

        foreach ($possiblePaths as $path) {

            clearstatcache(true, $path);

            $exists = is_file($path);

            $readable = $exists &&
                is_readable($path);


            // Log certificate diagnostics

            error_log(
                "Corelane SSL path: " . $path
            );

            error_log(
                "Corelane SSL file exists: " .
                ($exists ? "YES" : "NO")
            );

            error_log(
                "Corelane SSL file readable: " .
                ($readable ? "YES" : "NO")
            );


            if (!$readable) {

                continue;
            }


            // Read certificate

            $certificate = file_get_contents($path);

            if (
                $certificate === false ||
                trim($certificate) === ""
            ) {

                error_log(
                    "Corelane SSL certificate is empty or unreadable."
                );

                continue;
            }


            // Validate PEM certificate

            if (
                !str_contains(
                    $certificate,
                    "-----BEGIN CERTIFICATE-----"
                ) ||
                !str_contains(
                    $certificate,
                    "-----END CERTIFICATE-----"
                )
            ) {

                error_log(
                    "Corelane SSL certificate has invalid PEM format."
                );

                continue;
            }


            // Validate certificate using OpenSSL

            if (
                !function_exists("openssl_x509_read") ||
                openssl_x509_read($certificate) === false
            ) {

                error_log(
                    "Corelane SSL certificate could not be parsed."
                );

                continue;
            }


            $this->sslCa = $path;

            error_log(
                "Corelane SSL certificate loaded successfully: "
                . $path
            );

            return;
        }


        // ======================================
        // CERTIFICATE NOT AVAILABLE
        // ======================================

        error_log(
            "Corelane SSL configuration failed. "
            . "No valid readable CA certificate found."
        );

        throw new RuntimeException(
            "Database SSL certificate is unavailable."
        );
    }


    // ==========================================
    // DATABASE CONNECTION
    // ==========================================

    public function connect(): PDO
    {
        if ($this->connection !== null) {

            return $this->connection;
        }


        // ======================================
        // CHECK PDO MYSQL EXTENSION
        // ======================================

        if (!extension_loaded("pdo_mysql")) {

            error_log(
                "Corelane PDO MySQL extension is unavailable."
            );

            throw new RuntimeException(
                "Database driver is unavailable."
            );
        }


        // ======================================
        // MYSQL CONNECTION STRING
        // ======================================

        $dsn = "mysql:host={$this->host};"
             . "port={$this->port};"
             . "dbname={$this->database};"
             . "charset=utf8mb4";


        // ======================================
        // PDO CONNECTION OPTIONS
        // ======================================

        $options = [

            PDO::ATTR_ERRMODE =>
                PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE =>
                PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES =>
                false,

            PDO::ATTR_PERSISTENT =>
                false,

            PDO::ATTR_TIMEOUT =>
                15,
        ];


        // ======================================
        // ENABLE MYSQL SSL CONNECTION
        // ======================================

        if ($this->sslCa !== null) {

            $options[PDO::MYSQL_ATTR_SSL_CA] =
                $this->sslCa;

            $options[
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT
            ] = true;
        }


        // Production must use SSL

        if (
            $this->isProduction &&
            $this->sslCa === null
        ) {

            throw new RuntimeException(
                "SSL is required for production database connections."
            );
        }


        // ======================================
        // CONNECT TO MYSQL
        // ======================================

        try {

            $connection = new PDO(
                $dsn,
                $this->username,
                $this->password,
                $options
            );


            // ==================================
            // VERIFY SSL CONNECTION
            // ==================================

            if ($this->sslCa !== null) {

                $statement = $connection->query(
                    "SHOW SESSION STATUS LIKE 'Ssl_cipher'"
                );

                $sslStatus = $statement->fetch(
                    PDO::FETCH_ASSOC
                );

                if (
                    !$sslStatus ||
                    empty($sslStatus["Value"])
                ) {

                    error_log(
                        "Corelane database SSL is inactive."
                    );

                    throw new RuntimeException(
                        "Secure database connection could not be established."
                    );
                }

                error_log(
                    "Corelane database SSL connection successful."
                );
            }


            $this->connection = $connection;

            error_log(
                "Corelane database connected successfully."
            );

            return $this->connection;


        } catch (PDOException $exception) {

            error_log(
                "Corelane database connection failed. Code: "
                . $exception->getCode()
            );

            $errorInfo = $exception->errorInfo ?? [];

            if (isset($errorInfo[1])) {

                error_log(
                    "Corelane MySQL driver error code: "
                    . $errorInfo[1]
                );
            }

            throw new RuntimeException(
                "Unable to connect to the database."
            );
        }
    }
}