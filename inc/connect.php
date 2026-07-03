<?php

/**
 * Establishes and returns a PDO connection to a PostgreSQL database.
 *
 * @param string $host Database server address
 * @param string $dbname Name of the database
 * @param string $user Database username
 * @param string $password Database password
 * @param int $port Database port (default is 5432 for Postgres)
 * @return \PDO
 * @throws \PDOException If the connection fails
 */
function connect(
    string $host="127.0.0.1", 
    string $dbname="pavillon", 
    string $user="postgres", 
    string $password="postgres", 
    int $port = 5432
): \PDO {
    // Construct the PostgreSQL Data Source Name (DSN)
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;";

    // Define performance and safety attributes
    $options = [
        // Forces PDO to throw exceptions on SQL errors for easier debugging
        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        // Returns database rows as clean associative arrays
        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        // Disables emulation to force native PostgreSQL prepared statements
        \PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        // Return the instantiated PDO instance
        return new \PDO($dsn, $user, $password, $options);
    } catch (\PDOException $e) {
        // Handle or log the error accordingly
        throw new \PDOException("Database connection failed: " . $e->getMessage(), (int)$e->getCode());
    }
}
