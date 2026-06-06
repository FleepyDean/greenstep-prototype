<?php

namespace GreenStep\Controllers;

use GreenStep\Database\Database;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ActivityController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function getActivityTypes(Request $request, Response $response): Response {
        $stmt = $this->pdo->prepare("SELECT * FROM activity_types ORDER BY category, name");
        $stmt->execute();
        $types = $stmt->fetchAll();

        // Sanitize output
        $sanitizedTypes = array_map(function($type) {
            return [
                'id' => (int)$type['id'],
                'category' => htmlspecialchars($type['category'], ENT_QUOTES, 'UTF-8'),
                'name' => htmlspecialchars($type['name'], ENT_QUOTES, 'UTF-8'),
                'unit' => htmlspecialchars($type['unit'], ENT_QUOTES, 'UTF-8'),
                'kg_co2_per_unit' => (float)$type['kg_co2_per_unit']
            ];
        }, $types);

        $response->getBody()->write(json_encode(['types' => $sanitizedTypes]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function logActivity(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $data = $request->getParsedBody();
        
        // Input validation
        $errors = $this->validateActivityInput($data);
        if (!empty($errors)) {
            $response->getBody()->write(json_encode(['errors' => $errors]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Verify activity type exists
        $stmt = $this->pdo->prepare("SELECT * FROM activity_types WHERE id = ?");
        $stmt->execute([$data['activity_type_id']]);
        $activityType = $stmt->fetch();

        if (!$activityType) {
            $response->getBody()->write(json_encode(['error' => 'Activity type not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        // Insert activity log
        $stmt = $this->pdo->prepare(
            "INSERT INTO activity_logs (user_id, activity_type_id, amount, logged_on) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            $user['id'],
            $data['activity_type_id'],
            $data['amount'],
            date('Y-m-d', strtotime($data['logged_on']))
        ]);

        $activityId = $this->pdo->lastInsertId();

        // Calculate CO2 emission
        $co2Emission = $data['amount'] * $activityType['kg_co2_per_unit'];

        $response->getBody()->write(json_encode([
            'message' => 'Activity logged successfully',
            'activity' => [
                'id' => $activityId,
                'activity_type_id' => (int)$data['activity_type_id'],
                'amount' => (float)$data['amount'],
                'logged_on' => date('Y-m-d', strtotime($data['logged_on'])),
                'co2_emission' => round($co2Emission, 2),
                'activity_type' => [
                    'id' => (int)$activityType['id'],
                    'category' => htmlspecialchars($activityType['category'], ENT_QUOTES, 'UTF-8'),
                    'name' => htmlspecialchars($activityType['name'], ENT_QUOTES, 'UTF-8'),
                    'unit' => htmlspecialchars($activityType['unit'], ENT_QUOTES, 'UTF-8'),
                    'kg_co2_per_unit' => (float)$activityType['kg_co2_per_unit']
                ]
            ]
        ]));

        return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
    }

    public function getActivityLogs(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $params = $request->getQueryParams();
        
        $query = "
            SELECT al.*, at.name as activity_name, at.category, at.unit, at.kg_co2_per_unit,
                   (al.amount * at.kg_co2_per_unit) as co2_emission
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ?
        ";
        
        $queryParams = [$user['id']];

        if (!empty($params['start_date'])) {
            $query .= " AND al.logged_on >= ?";
            $queryParams[] = $params['start_date'];
        }

        if (!empty($params['end_date'])) {
            $query .= " AND al.logged_on <= ?";
            $queryParams[] = $params['end_date'];
        }

        if (!empty($params['category'])) {
            $query .= " AND at.category = ?";
            $queryParams[] = $params['category'];
        }

        $query .= " ORDER BY al.logged_on DESC, al.created_at DESC";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($queryParams);
        $logs = $stmt->fetchAll();

        // Sanitize output
        $sanitizedLogs = array_map(function($log) {
            return [
                'id' => (int)$log['id'],
                'activity_type_id' => (int)$log['activity_type_id'],
                'amount' => (float)$log['amount'],
                'logged_on' => $log['logged_on'],
                'co2_emission' => round($log['co2_emission'], 2),
                'activity_name' => htmlspecialchars($log['activity_name'], ENT_QUOTES, 'UTF-8'),
                'category' => htmlspecialchars($log['category'], ENT_QUOTES, 'UTF-8'),
                'unit' => htmlspecialchars($log['unit'], ENT_QUOTES, 'UTF-8')
            ];
        }, $logs);

        $response->getBody()->write(json_encode(['logs' => $sanitizedLogs]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getTodayActivities(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $today = date('Y-m-d');
        
        $stmt = $this->pdo->prepare("
            SELECT al.*, at.name as activity_name, at.category, at.unit, at.kg_co2_per_unit,
                   (al.amount * at.kg_co2_per_unit) as co2_emission
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? AND al.logged_on = ?
            ORDER BY al.created_at DESC
        ");
        $stmt->execute([$user['id'], $today]);
        $logs = $stmt->fetchAll();

        // Sanitize output
        $sanitizedLogs = array_map(function($log) {
            return [
                'id' => (int)$log['id'],
                'activity_type_id' => (int)$log['activity_type_id'],
                'amount' => (float)$log['amount'],
                'logged_on' => $log['logged_on'],
                'co2_emission' => round($log['co2_emission'], 2),
                'activity_name' => htmlspecialchars($log['activity_name'], ENT_QUOTES, 'UTF-8'),
                'category' => htmlspecialchars($log['category'], ENT_QUOTES, 'UTF-8'),
                'unit' => htmlspecialchars($log['unit'], ENT_QUOTES, 'UTF-8')
            ];
        }, $logs);

        $response->getBody()->write(json_encode(['logs' => $sanitizedLogs]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function updateActivity(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $data = $request->getParsedBody();
        $activityId = (int)$request->getAttribute('id');
        
        // Input validation
        $errors = $this->validateActivityUpdateInput($data);
        if (!empty($errors)) {
            $response->getBody()->write(json_encode(['errors' => $errors]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Verify activity belongs to user
        $stmt = $this->pdo->prepare("SELECT * FROM activity_logs WHERE id = ? AND user_id = ?");
        $stmt->execute([$activityId, $user['id']]);
        $activity = $stmt->fetch();

        if (!$activity) {
            $response->getBody()->write(json_encode(['error' => 'Activity log not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        // Update activity
        $stmt = $this->pdo->prepare("UPDATE activity_logs SET amount = ? WHERE id = ?");
        $stmt->execute([$data['amount'], $activityId]);

        $response->getBody()->write(json_encode(['message' => 'Activity updated successfully']));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function deleteActivity(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $activityId = (int)$request->getAttribute('id');
        
        // Verify activity belongs to user
        $stmt = $this->pdo->prepare("SELECT * FROM activity_logs WHERE id = ? AND user_id = ?");
        $stmt->execute([$activityId, $user['id']]);
        $activity = $stmt->fetch();

        if (!$activity) {
            $response->getBody()->write(json_encode(['error' => 'Activity log not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        // Delete activity
        $stmt = $this->pdo->prepare("DELETE FROM activity_logs WHERE id = ?");
        $stmt->execute([$activityId]);

        $response->getBody()->write(json_encode(['message' => 'Activity deleted successfully']));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getSummary(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $params = $request->getQueryParams();
        
        if (empty($params['start_date']) || empty($params['end_date'])) {
            $response->getBody()->write(json_encode(['error' => 'Start date and end date are required']));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        $query = "
            SELECT 
                at.category,
                SUM(al.amount * at.kg_co2_per_unit) as total_co2,
                COUNT(*) as activity_count
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? AND al.logged_on BETWEEN ? AND ?
            GROUP BY at.category
            ORDER BY total_co2 DESC
        ";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute([$user['id'], $params['start_date'], $params['end_date']]);
        $summary = $stmt->fetchAll();

        // Sanitize output and calculate totals
        $sanitizedSummary = array_map(function($item) {
            return [
                'category' => htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'),
                'total_co2' => round($item['total_co2'], 2),
                'activity_count' => (int)$item['activity_count']
            ];
        }, $summary);

        $totalFootprint = array_sum(array_column($sanitizedSummary, 'total_co2'));

        $response->getBody()->write(json_encode([
            'summary' => $sanitizedSummary,
            'total_footprint' => round($totalFootprint, 2),
            'period' => [
                'start_date' => $params['start_date'],
                'end_date' => $params['end_date']
            ]
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    private function validateActivityInput(array $data): array {
        $errors = [];
        
        if (empty($data['activity_type_id']) || !is_numeric($data['activity_type_id']) || $data['activity_type_id'] <= 0) {
            $errors[] = 'Valid activity type ID is required';
        }
        
        if (empty($data['amount']) || !is_numeric($data['amount']) || $data['amount'] <= 0) {
            $errors[] = 'Amount must be a positive number';
        }
        
        if (empty($data['logged_on']) || !strtotime($data['logged_on'])) {
            $errors[] = 'Valid date is required';
        }
        
        return $errors;
    }

    private function validateActivityUpdateInput(array $data): array {
        $errors = [];
        
        if (empty($data['amount']) || !is_numeric($data['amount']) || $data['amount'] <= 0) {
            $errors[] = 'Amount must be a positive number';
        }
        
        return $errors;
    }
}
