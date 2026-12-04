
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

        $this->host =
            getenv("DB_HOST") ?: "127.0.0.1";


        $this->port =
            getenv("DB_PORT") ?: "3306";


        $this->database =
            getenv("DB_NAME") ?: "corelane_db";


        $this->username =
            getenv("DB_USER") ?: "root";


        $password = getenv("DB_PASSWORD");


        $this->password = $password !== false

            ? $password

            : "";


        // ======================================
        // SSL CERTIFICATE CONFIGURATION
        // ======================================

        $sslCa = getenv("DB_SSL_CA");


        if (
            $sslCa !== false &&
            trim($sslCa) !== ""
        ) {

            $this->sslCa = trim($sslCa);

        }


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
        // PRODUCTION CONFIGURATION VALIDATION
        // ======================================

        if ($this->isProduction) {


            if (
                strtolower(trim($this->username))
                === "root"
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


            if ($this->sslCa === null) {

                throw new RuntimeException(
                    "Database SSL certificate is required in production."
                );

            }

        }


        // ======================================
        // CHECK SSL CERTIFICATE FILE
        // ======================================

        if ($this->sslCa !== null) {

            if (

                !is_file($this->sslCa) ||

                !is_readable($this->sslCa)

            ) {

                throw new RuntimeException(
                    "Database SSL certificate is unavailable."
                );

            }

        }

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


            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] =
                true;

        }


        // ======================================
        // CONNECT TO MYSQL
        // ======================================

        try {

            $this->connection = new PDO(

                $dsn,

                $this->username,

                $this->password,

                $options

            );


            return $this->connection;


        } catch (PDOException $exception) {


            // Log error code without exposing credentials.

            error_log(

                "Corelane database connection failed. Code: "

                . $exception->getCode()

            );


            throw new RuntimeException(

                "Unable to connect to the database."

            );

        }

    }

}
