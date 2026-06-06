<?php

namespace GreenStep\Database;

use PDO;
use PDOException;

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $dbname = $_ENV['DB_NAME'] ?? 'greenstep';
        $username = $_ENV['DB_USER'] ?? 'root';
        $password = $_ENV['DB_PASS'] ?? '';
        $charset = 'utf8mb4';

        $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            throw new PDOException("Database connection failed: " . $e->getMessage());
        }
    }

    public static function init(): void {
        if (self::$instance === null) {
            self::$instance = new self();
            self::createTables();
            self::seedDefaultData();
        }
    }

    public static function getConnection(): PDO {
        return self::$instance->pdo;
    }

    private static function createTables(): void {
        $pdo = self::getConnection();
        
        // Users table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(255) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                role ENUM('user', 'admin') DEFAULT 'user',
                joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                streak_days INT DEFAULT 0,
                total_badges INT DEFAULT 0
            )
        ");

        // Activity types table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS activity_types (
                id INT AUTO_INCREMENT PRIMARY KEY,
                category ENUM('transport', 'diet', 'energy', 'recycling') NOT NULL,
                name VARCHAR(100) NOT NULL,
                unit VARCHAR(50) NOT NULL,
                kg_co2_per_unit DECIMAL(10,4) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Activity logs table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS activity_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                activity_type_id INT NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                logged_on DATE NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (activity_type_id) REFERENCES activity_types(id)
            )
        ");

        // Tips table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tips (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(200) NOT NULL,
                body TEXT NOT NULL,
                category ENUM('transport', 'diet', 'energy', 'recycling', 'general') NOT NULL,
                source_url VARCHAR(500),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Challenges table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS challenges (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(200) NOT NULL,
                description TEXT NOT NULL,
                start_date DATE NOT NULL,
                end_date DATE NOT NULL,
                target_co2_reduction DECIMAL(10,2) NOT NULL,
                created_by INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (created_by) REFERENCES users(id)
            )
        ");

        // Challenge members table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS challenge_members (
                id INT AUTO_INCREMENT PRIMARY KEY,
                challenge_id INT NOT NULL,
                user_id INT NOT NULL,
                joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE(challenge_id, user_id)
            )
        ");

        // Badges table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS badges (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                criteria_json TEXT NOT NULL,
                image_url VARCHAR(500),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // User badges table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS user_badges (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                badge_id INT NOT NULL,
                earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE,
                UNIQUE(user_id, badge_id)
            )
        ");
    }

    private static function seedDefaultData(): void {
        $pdo = self::getConnection();
        
        // Seed activity types
        $activityTypes = [
            ['transport', 'Walking', 'km', 0.0000],
            ['transport', 'Cycling', 'km', 0.0000],
            ['transport', 'Public Bus', 'km', 0.0890],
            ['transport', 'Train', 'km', 0.0410],
            ['transport', 'Car (Petrol)', 'km', 0.1920],
            ['transport', 'Car (Electric)', 'km', 0.0530],
            ['transport', 'Motorcycle', 'km', 0.1030],
            ['transport', 'Domestic Flight', 'km', 0.2550],
            ['diet', 'Vegetarian Meal', 'meal', 1.7000],
            ['diet', 'Mixed Diet Meal', 'meal', 2.5000],
            ['diet', 'Red Meat Meal', 'meal', 5.9000],
            ['diet', 'Local Produce', 'meal', 1.2000],
            ['diet', 'Imported Food', 'meal', 3.8000],
            ['energy', 'Electricity', 'kWh', 0.2330],
            ['energy', 'Natural Gas', 'cubic_meter', 2.1000],
            ['energy', 'Heating Oil', 'liter', 2.6800],
            ['energy', 'Solar Energy', 'kWh', 0.0450],
            ['recycling', 'Plastic Recycled', 'kg', 2.5000],
            ['recycling', 'Paper Recycled', 'kg', 1.3000],
            ['recycling', 'Glass Recycled', 'kg', 0.3000],
            ['recycling', 'Metal Recycled', 'kg', 6.0000],
            ['recycling', 'Compost Created', 'kg', 0.8000]
        ];

        $stmt = $pdo->prepare("INSERT IGNORE INTO activity_types (category, name, unit, kg_co2_per_unit) VALUES (?, ?, ?, ?)");
        foreach ($activityTypes as $type) {
            $stmt->execute($type);
        }

        // Seed tips
        $tips = [
            ['Use a reusable water bottle', 'Save approximately 156 plastic bottles per year by using a reusable water bottle instead of disposable ones.', 'general', 'https://www.banthebottle.net'],
            ['Take shorter showers', 'Reducing shower time by 2 minutes can save up to 150 gallons of water per month.', 'energy', 'https://www.epa.gov'],
            ['Bike for short trips', 'Replace car trips under 3 miles with biking to reduce CO2 emissions by 75%.', 'transport', 'https://www.bikeleague.org'],
            ['Meatless Mondays', 'Going meat-free one day per week can save 1,000 lbs of CO2 emissions per year.', 'diet', 'https://www.meatlessmonday.com'],
            ['Unplug devices', 'Unplug electronics when not in use to eliminate phantom energy waste (up to 10% of home energy use).', 'energy', 'https://www.energy.gov'],
            ['Buy local produce', 'Reduce food transportation emissions by buying from local farmers markets.', 'diet', 'https://www.localharvest.org'],
            ['Use public transport', 'Taking public transportation instead of driving can reduce individual CO2 emissions by 4,800 lbs annually.', 'transport', 'https://www.apta.com'],
            ['Recycle properly', 'Proper recycling can reduce household waste by 75% and save significant energy.', 'recycling', 'https://www.epa.gov/recycle']
        ];

        $stmt = $pdo->prepare("INSERT IGNORE INTO tips (title, body, category, source_url) VALUES (?, ?, ?, ?)");
        foreach ($tips as $tip) {
            $stmt->execute($tip);
        }

        // Seed badges
        $badges = [
            ['Eco Warrior', '{"type": "streak", "value": 7}', '/badges/eco-warrior.png'],
            ['Green Champion', '{"type": "streak", "value": 30}', '/badges/green-champion.png'],
            ['Carbon Saver', '{"type": "total_reduction", "value": 100}', '/badges/carbon-saver.png'],
            ['Transport Hero', '{"type": "category_days", "category": "transport", "value": 14}', '/badges/transport-hero.png'],
            ['Diet Conscious', '{"type": "category_days", "category": "diet", "value": 14}', '/badges/diet-conscious.png'],
            ['Energy Expert', '{"type": "category_days", "category": "energy", "value": 14}', '/badges/energy-expert.png'],
            ['Recycling Pro', '{"type": "category_days", "category": "recycling", "value": 14}', '/badges/recycling-pro.png']
        ];

        $stmt = $pdo->prepare("INSERT IGNORE INTO badges (name, criteria_json, image_url) VALUES (?, ?, ?)");
        foreach ($badges as $badge) {
            $stmt->execute($badge);
        }
    }
}
