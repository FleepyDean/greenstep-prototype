<?php

namespace GreenStep\Controllers;

use GreenStep\Database\Database;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ChallengeController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function getChallenges(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $params = $request->getQueryParams();
        
        $query = "
            SELECT c.*, 
                   CASE 
                     WHEN c.start_date > CURDATE() THEN 'upcoming'
                     WHEN c.end_date < CURDATE() THEN 'completed'
                     ELSE 'active'
                   END as status,
                   (SELECT COUNT(*) FROM challenge_members WHERE challenge_id = c.id) as member_count,
                   CASE WHEN cm.user_id IS NOT NULL THEN 1 ELSE 0 END as is_member
            FROM challenges c
            LEFT JOIN challenge_members cm ON c.id = cm.challenge_id AND cm.user_id = ?
        ";
        
        $queryParams = [$user['id']];

        if (!empty($params['status'])) {
            $query .= " HAVING status = ?";
            $queryParams[] = $params['status'];
        }

        $query .= " ORDER BY c.start_date DESC";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($queryParams);
        $challenges = $stmt->fetchAll();

        // Sanitize output
        $sanitizedChallenges = array_map(function($challenge) {
            return [
                'id' => (int)$challenge['id'],
                'name' => htmlspecialchars($challenge['name'], ENT_QUOTES, 'UTF-8'),
                'description' => htmlspecialchars($challenge['description'], ENT_QUOTES, 'UTF-8'),
                'start_date' => $challenge['start_date'],
                'end_date' => $challenge['end_date'],
                'target_co2_reduction' => (float)$challenge['target_co2_reduction'],
                'status' => $challenge['status'],
                'member_count' => (int)$challenge['member_count'],
                'is_member' => (bool)$challenge['is_member'],
                'created_by' => $challenge['created_by'] ? (int)$challenge['created_by'] : null,
                'created_at' => $challenge['created_at']
            ];
        }, $challenges);

        $response->getBody()->write(json_encode(['challenges' => $sanitizedChallenges]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getChallenge(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $challengeId = (int)$request->getAttribute('id');
        
        $query = "
            SELECT c.*, 
                   CASE 
                     WHEN c.start_date > CURDATE() THEN 'upcoming'
                     WHEN c.end_date < CURDATE() THEN 'completed'
                     ELSE 'active'
                   END as status,
                   CASE WHEN cm.user_id IS NOT NULL THEN 1 ELSE 0 END as is_member
            FROM challenges c
            LEFT JOIN challenge_members cm ON c.id = cm.challenge_id AND cm.user_id = ?
            WHERE c.id = ?
        ";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute([$user['id'], $challengeId]);
        $challenge = $stmt->fetch();

        if (!$challenge) {
            $response->getBody()->write(json_encode(['error' => 'Challenge not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        // Get challenge members
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.name, u.email, cm.joined_at
            FROM challenge_members cm
            JOIN users u ON cm.user_id = u.id
            WHERE cm.challenge_id = ?
            ORDER BY cm.joined_at
        ");
        $stmt->execute([$challengeId]);
        $members = $stmt->fetchAll();

        // Get challenge leaderboard
        $stmt = $this->pdo->prepare("
            SELECT 
                u.id, u.name,
                SUM(al.amount * at.kg_co2_per_unit) as total_co2_saved,
                COUNT(DISTINCT al.logged_on) as active_days
            FROM challenge_members cm
            JOIN users u ON cm.user_id = u.id
            LEFT JOIN activity_logs al ON u.id = al.user_id 
                AND al.logged_on BETWEEN (SELECT start_date FROM challenges WHERE id = ?) 
                                  AND (SELECT end_date FROM challenges WHERE id = ?)
            LEFT JOIN activity_types at ON al.activity_type_id = at.id
            WHERE cm.challenge_id = ?
            GROUP BY u.id, u.name
            ORDER BY total_co2_saved DESC
            LIMIT 10
        ");
        $stmt->execute([$challengeId, $challengeId, $challengeId]);
        $leaderboard = $stmt->fetchAll();

        // Format data
        $sanitizedChallenge = [
            'id' => (int)$challenge['id'],
            'name' => htmlspecialchars($challenge['name'], ENT_QUOTES, 'UTF-8'),
            'description' => htmlspecialchars($challenge['description'], ENT_QUOTES, 'UTF-8'),
            'start_date' => $challenge['start_date'],
            'end_date' => $challenge['end_date'],
            'target_co2_reduction' => (float)$challenge['target_co2_reduction'],
            'status' => $challenge['status'],
            'member_count' => (int)$challenge['member_count'],
            'is_member' => (bool)$challenge['is_member'],
            'created_by' => $challenge['created_by'] ? (int)$challenge['created_by'] : null,
            'created_at' => $challenge['created_at']
        ];

        $sanitizedMembers = array_map(function($member) {
            return [
                'id' => (int)$member['id'],
                'name' => htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8'),
                'email' => htmlspecialchars($member['email'], ENT_QUOTES, 'UTF-8'),
                'joined_at' => $member['joined_at']
            ];
        }, $members);

        $sanitizedLeaderboard = array_map(function($item) {
            return [
                'id' => (int)$item['id'],
                'name' => htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'),
                'total_co2_saved' => round($item['total_co2_saved'], 2),
                'active_days' => (int)$item['active_days']
            ];
        }, $leaderboard);

        $response->getBody()->write(json_encode([
            'challenge' => $sanitizedChallenge,
            'members' => $sanitizedMembers,
            'leaderboard' => $sanitizedLeaderboard
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function createChallenge(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $data = $request->getParsedBody();
        
        // Check if user is admin
        if ($user['role'] !== 'admin') {
            $response->getBody()->write(json_encode(['error' => 'Admin access required']));
            return $response->withStatus(403)->withHeader('Content-Type', 'application/json');
        }

        // Input validation
        $errors = $this->validateChallengeInput($data);
        if (!empty($errors)) {
            $response->getBody()->write(json_encode(['errors' => $errors]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Validate dates
        $startDate = new DateTime($data['start_date']);
        $endDate = new DateTime($data['end_date']);
        
        if ($startDate >= $endDate) {
            $response->getBody()->write(json_encode(['error' => 'End date must be after start date']));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Create challenge
        $stmt = $this->pdo->prepare(
            "INSERT INTO challenges (name, description, start_date, end_date, target_co2_reduction, created_by) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['name'],
            $data['description'],
            $data['start_date'],
            $data['end_date'],
            $data['target_co2_reduction'],
            $user['id']
        ]);

        $challengeId = $this->pdo->lastInsertId();

        // Get created challenge
        $stmt = $this->pdo->prepare("SELECT * FROM challenges WHERE id = ?");
        $stmt->execute([$challengeId]);
        $challenge = $stmt->fetch();

        $sanitizedChallenge = [
            'id' => (int)$challenge['id'],
            'name' => htmlspecialchars($challenge['name'], ENT_QUOTES, 'UTF-8'),
            'description' => htmlspecialchars($challenge['description'], ENT_QUOTES, 'UTF-8'),
            'start_date' => $challenge['start_date'],
            'end_date' => $challenge['end_date'],
            'target_co2_reduction' => (float)$challenge['target_co2_reduction'],
            'created_by' => (int)$challenge['created_by'],
            'created_at' => $challenge['created_at']
        ];

        $response->getBody()->write(json_encode([
            'message' => 'Challenge created successfully',
            'challenge' => $sanitizedChallenge
        ]));

        return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
    }

    public function joinChallenge(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $challengeId = (int)$request->getAttribute('id');
        
        // Check if challenge exists and is active/upcoming
        $stmt = $this->pdo->prepare("SELECT * FROM challenges WHERE id = ? AND end_date >= CURDATE()");
        $stmt->execute([$challengeId]);
        $challenge = $stmt->fetch();

        if (!$challenge) {
            $response->getBody()->write(json_encode(['error' => 'Challenge not found or already ended']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        // Check if user is already a member
        $stmt = $this->pdo->prepare("SELECT * FROM challenge_members WHERE challenge_id = ? AND user_id = ?");
        $stmt->execute([$challengeId, $user['id']]);
        $membership = $stmt->fetch();

        if ($membership) {
            $response->getBody()->write(json_encode(['error' => 'Already a member of this challenge']));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Join the challenge
        $stmt = $this->pdo->prepare("INSERT INTO challenge_members (challenge_id, user_id) VALUES (?, ?)");
        $stmt->execute([$challengeId, $user['id']]);

        $membershipId = $this->pdo->lastInsertId();

        $response->getBody()->write(json_encode([
            'message' => 'Joined challenge successfully',
            'membership_id' => $membershipId
        ]));

        return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
    }

    public function leaveChallenge(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $challengeId = (int)$request->getAttribute('id');
        
        $stmt = $this->pdo->prepare("DELETE FROM challenge_members WHERE challenge_id = ? AND user_id = ?");
        $stmt->execute([$challengeId, $user['id']]);

        if ($stmt->rowCount() === 0) {
            $response->getBody()->write(json_encode(['error' => 'Not a member of this challenge']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        $response->getBody()->write(json_encode(['message' => 'Left challenge successfully']));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getProgress(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $challengeId = (int)$request->getAttribute('id');
        
        // Check if user is a member
        $stmt = $this->pdo->prepare("SELECT * FROM challenge_members WHERE challenge_id = ? AND user_id = ?");
        $stmt->execute([$challengeId, $user['id']]);
        $membership = $stmt->fetch();

        if (!$membership) {
            $response->getBody()->write(json_encode(['error' => 'Not a member of this challenge']));
            return $response->withStatus(403)->withHeader('Content-Type', 'application/json');
        }

        // Get challenge details
        $stmt = $this->pdo->prepare("SELECT * FROM challenges WHERE id = ?");
        $stmt->execute([$challengeId]);
        $challenge = $stmt->fetch();

        // Get user's CO2 savings during challenge period
        $stmt = $this->pdo->prepare("
            SELECT 
                SUM(al.amount * at.kg_co2_per_unit) as total_co2_saved,
                COUNT(DISTINCT al.logged_on) as active_days,
                COUNT(*) as total_activities
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? 
                AND al.logged_on BETWEEN ? AND ?
        ");
        $stmt->execute([$user['id'], $challenge['start_date'], $challenge['end_date']]);
        $progress = $stmt->fetch();

        $totalSaved = (float)($progress['total_co2_saved'] ?? 0);
        $targetMet = $totalSaved >= (float)$challenge['target_co2_reduction'];
        $percentageComplete = (float)$challenge['target_co2_reduction'] > 0 
            ? ($totalSaved / (float)$challenge['target_co2_reduction'] * 100) 
            : 0;

        $response->getBody()->write(json_encode([
            'challenge_id' => $challengeId,
            'user_id' => $user['id'],
            'target_reduction' => (float)$challenge['target_co2_reduction'],
            'current_reduction' => round($totalSaved, 2),
            'percentage_complete' => round($percentageComplete, 1),
            'target_met' => $targetMet,
            'active_days' => (int)($progress['active_days'] ?? 0),
            'total_activities' => (int)($progress['total_activities'] ?? 0),
            'period' => [
                'start' => $challenge['start_date'],
                'end' => $challenge['end_date']
            ]
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getLeaderboard(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $challengeId = (int)$request->getAttribute('id');

        $query = "
            SELECT 
                u.id, u.name,
                SUM(al.amount * at.kg_co2_per_unit) as total_co2_saved,
                COUNT(DISTINCT al.logged_on) as active_days,
                COUNT(*) as total_activities,
                cm.joined_at
            FROM challenge_members cm
            JOIN users u ON cm.user_id = u.id
            LEFT JOIN activity_logs al ON u.id = al.user_id 
                AND al.logged_on BETWEEN (SELECT start_date FROM challenges WHERE id = ?) 
                                  AND (SELECT end_date FROM challenges WHERE id = ?)
            LEFT JOIN activity_types at ON al.activity_type_id = at.id
            WHERE cm.challenge_id = ?
            GROUP BY u.id, u.name, cm.joined_at
            ORDER BY total_co2_saved DESC
        ";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute([$challengeId, $challengeId, $challengeId]);
        $leaderboard = $stmt->fetchAll();

        $formattedLeaderboard = array_map(function($item, $index) {
            return [
                'rank' => $index + 1,
                'id' => (int)$item['id'],
                'name' => htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'),
                'total_co2_saved' => round($item['total_co2_saved'], 2),
                'active_days' => (int)$item['active_days'],
                'total_activities' => (int)$item['total_activities'],
                'joined_at' => $item['joined_at']
            ];
        }, $leaderboard, array_keys($leaderboard));

        $response->getBody()->write(json_encode(['leaderboard' => $formattedLeaderboard]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    private function validateChallengeInput(array $data): array {
        $errors = [];
        
        if (empty($data['name']) || strlen($data['name']) < 3 || strlen($data['name']) > 100) {
            $errors[] = 'Name must be between 3 and 100 characters';
        }
        
        if (empty($data['description']) || strlen($data['description']) < 10 || strlen($data['description']) > 500) {
            $errors[] = 'Description must be between 10 and 500 characters';
        }
        
        if (empty($data['start_date']) || !strtotime($data['start_date'])) {
            $errors[] = 'Valid start date is required';
        }
        
        if (empty($data['end_date']) || !strtotime($data['end_date'])) {
            $errors[] = 'Valid end date is required';
        }
        
        if (empty($data['target_co2_reduction']) || !is_numeric($data['target_co2_reduction']) || $data['target_co2_reduction'] <= 0) {
            $errors[] = 'Target CO2 reduction must be a positive number';
        }
        
        return $errors;
    }
}
