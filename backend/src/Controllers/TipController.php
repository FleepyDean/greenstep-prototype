<?php

namespace GreenStep\Controllers;

use GreenStep\Database\Database;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class TipController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function getTips(Request $request, Response $response): Response {
        $params = $request->getQueryParams();
        
        $query = "SELECT * FROM tips";
        $queryParams = [];

        if (!empty($params['category'])) {
            $query .= " WHERE category = ?";
            $queryParams[] = $params['category'];
        }

        $query .= " ORDER BY created_at DESC";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($queryParams);
        $tips = $stmt->fetchAll();

        // Sanitize output
        $sanitizedTips = array_map(function($tip) {
            return [
                'id' => (int)$tip['id'],
                'title' => htmlspecialchars($tip['title'], ENT_QUOTES, 'UTF-8'),
                'body' => htmlspecialchars($tip['body'], ENT_QUOTES, 'UTF-8'),
                'category' => htmlspecialchars($tip['category'], ENT_QUOTES, 'UTF-8'),
                'source_url' => $tip['source_url'] ? htmlspecialchars($tip['source_url'], ENT_QUOTES, 'UTF-8') : null,
                'created_at' => $tip['created_at']
            ];
        }, $tips);

        $response->getBody()->write(json_encode(['tips' => $sanitizedTips]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getDailyTip(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $today = date('Y-m-d');
        
        // Use user ID as seed for consistent daily tip
        $seed = $user['id'] . $today;
        
        // Get a "random" tip based on seed (consistent for the day)
        $stmt = $this->pdo->prepare("
            SELECT * FROM tips 
            WHERE id = FLOOR(? * (SELECT MAX(id) FROM tips)) + 1
        ");
        $stmt->execute([abs(crc32($seed) / 1000000)]);
        $tip = $stmt->fetch();

        if (!$tip) {
            // Fallback to first tip if calculation fails
            $stmt = $this->pdo->prepare("SELECT * FROM tips ORDER BY id LIMIT 1");
            $stmt->execute();
            $tip = $stmt->fetch();
        }

        $sanitizedTip = [
            'id' => (int)$tip['id'],
            'title' => htmlspecialchars($tip['title'], ENT_QUOTES, 'UTF-8'),
            'body' => htmlspecialchars($tip['body'], ENT_QUOTES, 'UTF-8'),
            'category' => htmlspecialchars($tip['category'], ENT_QUOTES, 'UTF-8'),
            'source_url' => $tip['source_url'] ? htmlspecialchars($tip['source_url'], ENT_QUOTES, 'UTF-8') : null,
            'created_at' => $tip['created_at']
        ];

        $response->getBody()->write(json_encode([
            'tip' => $sanitizedTip,
            'date' => $today
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getTip(Request $request, Response $response): Response {
        $tipId = (int)$request->getAttribute('id');
        
        $stmt = $this->pdo->prepare("SELECT * FROM tips WHERE id = ?");
        $stmt->execute([$tipId]);
        $tip = $stmt->fetch();

        if (!$tip) {
            $response->getBody()->write(json_encode(['error' => 'Tip not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        $sanitizedTip = [
            'id' => (int)$tip['id'],
            'title' => htmlspecialchars($tip['title'], ENT_QUOTES, 'UTF-8'),
            'body' => htmlspecialchars($tip['body'], ENT_QUOTES, 'UTF-8'),
            'category' => htmlspecialchars($tip['category'], ENT_QUOTES, 'UTF-8'),
            'source_url' => $tip['source_url'] ? htmlspecialchars($tip['source_url'], ENT_QUOTES, 'UTF-8') : null,
            'created_at' => $tip['created_at']
        ];

        $response->getBody()->write(json_encode(['tip' => $sanitizedTip]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function createTip(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $data = $request->getParsedBody();
        
        // Check if user is admin
        if ($user['role'] !== 'admin') {
            $response->getBody()->write(json_encode(['error' => 'Admin access required']));
            return $response->withStatus(403)->withHeader('Content-Type', 'application/json');
        }

        // Input validation
        $errors = $this->validateTipInput($data);
        if (!empty($errors)) {
            $response->getBody()->write(json_encode(['errors' => $errors]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Create tip
        $stmt = $this->pdo->prepare(
            "INSERT INTO tips (title, body, category, source_url) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['title'],
            $data['body'],
            $data['category'],
            $data['source_url'] ?? null
        ]);

        $tipId = $this->pdo->lastInsertId();

        // Get created tip
        $stmt = $this->pdo->prepare("SELECT * FROM tips WHERE id = ?");
        $stmt->execute([$tipId]);
        $tip = $stmt->fetch();

        $sanitizedTip = [
            'id' => (int)$tip['id'],
            'title' => htmlspecialchars($tip['title'], ENT_QUOTES, 'UTF-8'),
            'body' => htmlspecialchars($tip['body'], ENT_QUOTES, 'UTF-8'),
            'category' => htmlspecialchars($tip['category'], ENT_QUOTES, 'UTF-8'),
            'source_url' => $tip['source_url'] ? htmlspecialchars($tip['source_url'], ENT_QUOTES, 'UTF-8') : null,
            'created_at' => $tip['created_at']
        ];

        $response->getBody()->write(json_encode([
            'message' => 'Tip created successfully',
            'tip' => $sanitizedTip
        ]));

        return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
    }

    public function updateTip(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $data = $request->getParsedBody();
        $tipId = (int)$request->getAttribute('id');
        
        // Check if user is admin
        if ($user['role'] !== 'admin') {
            $response->getBody()->write(json_encode(['error' => 'Admin access required']));
            return $response->withStatus(403)->withHeader('Content-Type', 'application/json');
        }

        // Input validation
        $errors = $this->validateTipUpdateInput($data);
        if (!empty($errors)) {
            $response->getBody()->write(json_encode(['errors' => $errors]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Build dynamic update query
        $updates = [];
        $params = [];

        if (isset($data['title'])) {
            $updates[] = "title = ?";
            $params[] = $data['title'];
        }
        if (isset($data['body'])) {
            $updates[] = "body = ?";
            $params[] = $data['body'];
        }
        if (isset($data['category'])) {
            $updates[] = "category = ?";
            $params[] = $data['category'];
        }
        if (isset($data['source_url'])) {
            $updates[] = "source_url = ?";
            $params[] = $data['source_url'];
        }

        if (empty($updates)) {
            $response->getBody()->write(json_encode(['error' => 'No valid fields to update']));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        $params[] = $tipId;
        $query = "UPDATE tips SET " . implode(', ', $updates) . " WHERE id = ?";
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            $response->getBody()->write(json_encode(['error' => 'Tip not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        // Get updated tip
        $stmt = $this->pdo->prepare("SELECT * FROM tips WHERE id = ?");
        $stmt->execute([$tipId]);
        $tip = $stmt->fetch();

        $sanitizedTip = [
            'id' => (int)$tip['id'],
            'title' => htmlspecialchars($tip['title'], ENT_QUOTES, 'UTF-8'),
            'body' => htmlspecialchars($tip['body'], ENT_QUOTES, 'UTF-8'),
            'category' => htmlspecialchars($tip['category'], ENT_QUOTES, 'UTF-8'),
            'source_url' => $tip['source_url'] ? htmlspecialchars($tip['source_url'], ENT_QUOTES, 'UTF-8') : null,
            'created_at' => $tip['created_at']
        ];

        $response->getBody()->write(json_encode([
            'message' => 'Tip updated successfully',
            'tip' => $sanitizedTip
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function deleteTip(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $tipId = (int)$request->getAttribute('id');
        
        // Check if user is admin
        if ($user['role'] !== 'admin') {
            $response->getBody()->write(json_encode(['error' => 'Admin access required']));
            return $response->withStatus(403)->withHeader('Content-Type', 'application/json');
        }

        // Check if tip exists
        $stmt = $this->pdo->prepare("SELECT * FROM tips WHERE id = ?");
        $stmt->execute([$tipId]);
        $tip = $stmt->fetch();

        if (!$tip) {
            $response->getBody()->write(json_encode(['error' => 'Tip not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        // Delete tip
        $stmt = $this->pdo->prepare("DELETE FROM tips WHERE id = ?");
        $stmt->execute([$tipId]);

        $response->getBody()->write(json_encode(['message' => 'Tip deleted successfully']));
        return $response->withHeader('Content-Type', 'application/json');
    }

    private function validateTipInput(array $data): array {
        $errors = [];
        
        if (empty($data['title']) || strlen($data['title']) < 3 || strlen($data['title']) > 100) {
            $errors[] = 'Title must be between 3 and 100 characters';
        }
        
        if (empty($data['body']) || strlen($data['body']) < 10 || strlen($data['body']) > 1000) {
            $errors[] = 'Body must be between 10 and 1000 characters';
        }
        
        $validCategories = ['transport', 'diet', 'energy', 'recycling', 'general'];
        if (empty($data['category']) || !in_array($data['category'], $validCategories)) {
            $errors[] = 'Valid category is required';
        }
        
        if (isset($data['source_url']) && !empty($data['source_url']) && !filter_var($data['source_url'], FILTER_VALIDATE_URL)) {
            $errors[] = 'Source URL must be a valid URL';
        }
        
        return $errors;
    }

    private function validateTipUpdateInput(array $data): array {
        $errors = [];
        
        if (isset($data['title']) && (strlen($data['title']) < 3 || strlen($data['title']) > 100)) {
            $errors[] = 'Title must be between 3 and 100 characters';
        }
        
        if (isset($data['body']) && (strlen($data['body']) < 10 || strlen($data['body']) > 1000)) {
            $errors[] = 'Body must be between 10 and 1000 characters';
        }
        
        if (isset($data['category'])) {
            $validCategories = ['transport', 'diet', 'energy', 'recycling', 'general'];
            if (!in_array($data['category'], $validCategories)) {
                $errors[] = 'Valid category is required';
            }
        }
        
        if (isset($data['source_url']) && !empty($data['source_url']) && !filter_var($data['source_url'], FILTER_VALIDATE_URL)) {
            $errors[] = 'Source URL must be a valid URL';
        }
        
        return $errors;
    }
}
