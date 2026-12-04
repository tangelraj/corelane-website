
<?php

/*
|--------------------------------------------------------------------------
| Corelane Secure Database Configuration
|--------------------------------------------------------------------------
*/

class Database
{
    private string $host;
    private string $port;
    private string $database;
    private string $username;
    private string $password;

    private ?PDO $connection = null;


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

        $isProduction = $environment === "production";


        // ======================================
        // PRODUCTION CONFIGURATION
        // ======================================

        if ($isProduction) {

            $requiredVariables = [
                "DB_HOST",
                "DB_PORT",
                "DB_NAME",
                "DB_USER",
                "DB_PASSWORD",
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
        // PRODUCTION SECURITY
        // ======================================

        if ($isProduction) {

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

        $dsn = "mysql:host={$this->host};"
             . "port={$this->port};"
             . "dbname={$this->database};"
             . "charset=utf8mb4";


        try {

            $this->connection = new PDO(

                $dsn,

                $this->username,

                $this->password,

                [

                    PDO::ATTR_ERRMODE =>
                        PDO::ERRMODE_EXCEPTION,

                    PDO::ATTR_DEFAULT_FETCH_MODE =>
                        PDO::FETCH_ASSOC,

                    PDO::ATTR_EMULATE_PREPARES =>
                        false,

                    PDO::ATTR_PERSISTENT =>
                        false,

                ]

            );

            return $this->connection;

        } catch (PDOException $exception) {

            error_log(
                "Corelane database connection failed."
            );

            throw new RuntimeException(
                "Unable to connect to the database."
            );

        }

    }

}
