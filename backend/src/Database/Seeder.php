<?php

namespace GreenStep\Database;

use PDO;

class Seeder {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function seedDummyData(): void {
        echo "🌱 Seeding dummy data...\n";

        try {
            // Create sample users
            $this->seedUsers();
            
            // Create sample activity logs
            $this->seedActivityLogs();
            
            // Create sample challenges
            $this->seedChallenges();
            
            // Add users to challenges
            $this->seedChallengeMembers();
            
            // Award badges to users
            $this->seedUserBadges();
            
            // Update user statistics
            $this->updateUserStatistics();

            echo "🎉 Dummy data seeding completed successfully!\n";
            $this->displaySummary();
            
        } catch (Exception $e) {
            echo "❌ Error seeding dummy data: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    private function seedUsers(): void {
        $users = [
            ['name' => 'Danish', 'email' => 'danish@greenstep.com', 'password' => 'password123', 'role' => 'user'],
            ['name' => 'Farish', 'email' => 'farish@greenstep.com', 'password' => 'password123', 'role' => 'user'],
            ['name' => 'Hafiz', 'email' => 'hafiz@greenstep.com', 'password' => 'password123', 'role' => 'user'],
            ['name' => 'Syaeeda', 'email' => 'syaeeda@greenstep.com', 'password' => 'password123', 'role' => 'user'],
            ['name' => 'Admin', 'email' => 'admin@greenstep.com', 'password' => 'password123', 'role' => 'admin']
        ];

        $stmt = $this->pdo->prepare("INSERT IGNORE INTO users (name, email, password_hash, role, streak_days, total_badges) VALUES (?, ?, ?, ?, ?, ?)");
        
        foreach ($users as $user) {
            $passwordHash = password_hash($user['password'], PASSWORD_BCRYPT);
            $streakDays = rand(0, 30);
            $totalBadges = rand(0, 7);
            
            $stmt->execute([
                $user['name'],
                $user['email'],
                $passwordHash,
                $user['role'],
                $streakDays,
                $totalBadges
            ]);
            
            echo "✅ Created user: {$user['name']}\n";
        }
    }

    private function seedActivityLogs(): void {
        // Get user IDs (excluding admin)
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE role = 'user'");
        $stmt->execute();
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Get activity types
        $stmt = $this->pdo->prepare("SELECT * FROM activity_types");
        $stmt->execute();
        $activityTypes = $stmt->fetchAll();

        // Create activity logs for the past 30 days
        $startDate = new DateTime();
        $startDate->modify('-30 days');

        foreach ($userIds as $userId) {
            for ($dayOffset = 0; $dayOffset < 30; $dayOffset++) {
                $currentDate = clone $startDate;
                $currentDate->modify("+$dayOffset days");
                $dateStr = $currentDate->format('Y-m-d');

                // Each user logs 2-5 activities per day
                $numActivities = rand(2, 5);
                
                for ($i = 0; $i < $numActivities; $i++) {
                    $randomActivity = $activityTypes[array_rand($activityTypes)];
                    $amount = rand(1, 11) + (rand(0, 99) / 100); // Random amount between 1-11.99
                    
                    $stmt = $this->pdo->prepare("
                        INSERT INTO activity_logs (user_id, activity_type_id, amount, logged_on) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$userId, $randomActivity['id'], $amount, $dateStr]);
                }
            }
        }

        echo "✅ Created activity logs for the past 30 days\n";
    }

    private function seedChallenges(): void {
        $challenges = [
            [
                'name' => '30-Day Eco Warrior Challenge',
                'description' => 'Reduce your carbon footprint by 50kg over 30 days through sustainable daily choices.',
                'start_date' => date('Y-m-d'),
                'end_date' => date('Y-m-d', strtotime('+30 days')),
                'target_co2_reduction' => 50
            ],
            [
                'name' => 'Zero Waste Week',
                'description' => 'Go zero waste for one week by recycling, composting, and reducing single-use items.',
                'start_date' => date('Y-m-d', strtotime('+7 days')),
                'end_date' => date('Y-m-d', strtotime('+14 days')),
                'target_co2_reduction' => 20
            ],
            [
                'name' => 'Green Transport Month',
                'description' => 'Use only sustainable transport (walking, cycling, public transport) for a month.',
                'start_date' => date('Y-m-d', strtotime('-15 days')),
                'end_date' => date('Y-m-d', strtotime('+15 days')),
                'target_co2_reduction' => 100
            ]
        ];

        // Get admin user ID
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE role = 'admin'");
        $stmt->execute();
        $adminId = $stmt->fetchColumn();

        $stmt = $this->pdo->prepare("
            INSERT INTO challenges (name, description, start_date, end_date, target_co2_reduction, created_by) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($challenges as $challenge) {
            $stmt->execute([
                $challenge['name'],
                $challenge['description'],
                $challenge['start_date'],
                $challenge['end_date'],
                $challenge['target_co2_reduction'],
                $adminId
            ]);
            
            echo "✅ Created challenge: {$challenge['name']}\n";
        }
    }

    private function seedChallengeMembers(): void {
        // Get user IDs (regular users)
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE role = 'user'");
        $stmt->execute();
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Get challenge IDs
        $stmt = $this->pdo->prepare("SELECT id FROM challenges");
        $stmt->execute();
        $challengeIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($challengeIds as $challengeId) {
            foreach ($userIds as $userId) {
                // 70% chance of joining each challenge
                if (rand(1, 100) <= 70) {
                    $stmt = $this->pdo->prepare("
                        INSERT IGNORE INTO challenge_members (challenge_id, user_id) 
                        VALUES (?, ?)
                    ");
                    $stmt->execute([$challengeId, $userId]);
                }
            }
        }

        echo "✅ Added users to challenges\n";
    }

    private function seedUserBadges(): void {
        // Get user IDs (regular users)
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE role = 'user'");
        $stmt->execute();
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Get badges
        $stmt = $this->pdo->prepare("SELECT * FROM badges");
        $stmt->execute();
        $badges = $stmt->fetchAll();

        foreach ($userIds as $userId) {
            // Award 1-3 random badges to each user
            $numBadges = rand(1, 3);
            $shuffledBadges = $badges;
            shuffle($shuffledBadges);
            
            for ($i = 0; $i < $numBadges && $i < count($shuffledBadges); $i++) {
                $badge = $shuffledBadges[$i];
                $earnedDate = date('Y-m-d', strtotime('-' . rand(1, 30) . ' days'));
                
                $stmt = $this->pdo->prepare("
                    INSERT IGNORE INTO user_badges (user_id, badge_id, earned_at) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$userId, $badge['id'], $earnedDate]);
            }
        }

        echo "✅ Awarded badges to users\n";
    }

    private function updateUserStatistics(): void {
        // Get all users
        $stmt = $this->pdo->prepare("SELECT id FROM users");
        $stmt->execute();
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($userIds as $userId) {
            // Count badges
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM user_badges WHERE user_id = ?");
            $stmt->execute([$userId]);
            $badgeCount = $stmt->fetchColumn();

            // Update streak days (random for demo)
            $streakDays = rand(0, 30);

            $stmt = $this->pdo->prepare("
                UPDATE users SET streak_days = ?, total_badges = ? WHERE id = ?
            ");
            $stmt->execute([$streakDays, $badgeCount, $userId]);
        }

        echo "✅ Updated user statistics\n";
    }

    private function displaySummary(): void {
        echo "\n📊 Summary:\n";
        
        // Count users
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM users");
        $stmt->execute();
        $userCount = $stmt->fetchColumn();
        echo "- Users: $userCount\n";
        
        // Count challenges
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM challenges");
        $stmt->execute();
        $challengeCount = $stmt->fetchColumn();
        echo "- Challenges: $challengeCount\n";
        
        // Count activity types
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM activity_types");
        $stmt->execute();
        $activityTypeCount = $stmt->fetchColumn();
        echo "- Activity types: $activityTypeCount\n";
        
        // Count badges
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM badges");
        $stmt->execute();
        $badgeCount = $stmt->fetchColumn();
        echo "- Badges: $badgeCount\n";
        
        // Count activity logs
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM activity_logs");
        $stmt->execute();
        $logCount = $stmt->fetchColumn();
        echo "- Activity logs: $logCount\n";
        
        echo "\n🔑 Login credentials:\n";
        echo "- Regular users: email@greenstep.com / password123\n";
        echo "- Admin: admin@greenstep.com / password123\n";
    }
}
