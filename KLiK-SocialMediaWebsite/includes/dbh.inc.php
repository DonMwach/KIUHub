<?php

// Support both local development and Vercel deployment
// Environment variables are set in Vercel dashboard or via vercel env commands
$serverName = getenv('DB_HOST') ?: 'localhost';
$dBUsername = getenv('DB_USER') ?: 'root';
$dBPassword = getenv('DB_PASSWORD') ?: '';
$dBName = getenv('DB_NAME') ?: 'klik_database';

// Get port from environment if specified (for cloud databases)
$dbPort = getenv('DB_PORT') ?: null;

if ($dbPort) {
    $conn = mysqli_connect($serverName, $dBUsername, $dBPassword, $dBName, $dbPort);
} else {
    $conn = mysqli_connect($serverName, $dBUsername, $dBPassword, $dBName);
}

if (!$conn)
{
    die("Connection failed: ". mysqli_connect_error());
}


