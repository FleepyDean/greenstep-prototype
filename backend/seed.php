<?php

require __DIR__ . '/vendor/autoload.php';

use GreenStep\Database\Database;
use GreenStep\Database\Seeder;

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Initialize database
Database::init();

// Seed dummy data
$seeder = new Seeder();
$seeder->seedDummyData();
