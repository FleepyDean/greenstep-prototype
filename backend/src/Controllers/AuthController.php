<?php

namespace GreenStep\Controllers;

use GreenStep\Database\Database;
use Firebase\JWT\JWT;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function register(Request $request, Response $response): Response {
        $data = $request->getParsedBody();
        
        // Input validation
        $errors = $this->validateRegistrationInput($data);
        if (!empty($errors)) {
            $response->getBody()->write(json_encode(['errors' => $errors]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Check if user already exists
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        
        if ($stmt->fetch()) {
            $response->getBody()->write(json_encode(['error' => 'Email already registered']));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Hash password with bcrypt
        $passwordHash = password_hash($data['password'], PASSWORD_BCRYPT);

        // Create user
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)"
        );
        $stmt->execute([$data['name'], $data['email'], $passwordHash]);

        $userId = $this->pdo->lastInsertId();

        // Generate JWT token
        $token = JWT::encode([
            'id' => $userId,
            'email' => $data['email'],
            'role' => 'user',
            'exp' => time() + (24 * 60 * 60) // 24 hours
        ], $_ENV['JWT_SECRET'], 'HS256');

        $response->getBody()->write(json_encode([
            'message' => 'User registered successfully',
            'token' => $token,
            'user' => [
                'id' => $userId,
                'name' => htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8'),
                'email' => htmlspecialchars($data['email'], ENT_QUOTES, 'UTF-8'),
                'role' => 'user'
            ]
        ]));

        return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
    }

    public function login(Request $request, Response $response): Response {
        $data = $request->getParsedBody();
        
        // Input validation
        $errors = $this->validateLoginInput($data);
        if (!empty($errors)) {
            $response->getBody()->write(json_encode(['errors' => $errors]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Find user
        $stmt = $this->pdo->prepare(
            "SELECT id, name, email, password_hash, role, streak_days, total_badges FROM users WHERE email = ?"
        );
        $stmt->execute([$data['email']]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($data['password'], $user['password_hash'])) {
            $response->getBody()->write(json_encode(['error' => 'Invalid credentials']));
            return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
        }

        // Generate JWT token
        $token = JWT::encode([
            'id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'exp' => time() + (24 * 60 * 60) // 24 hours
        ], $_ENV['JWT_SECRET'], 'HS256');

        $response->getBody()->write(json_encode([
            'message' => 'Login successful',
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'),
                'email' => htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'),
                'role' => $user['role'],
                'streak_days' => (int)$user['streak_days'],
                'total_badges' => (int)$user['total_badges']
            ]
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getProfile(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        
        $stmt = $this->pdo->prepare(
            "SELECT id, name, email, role, joined_at, streak_days, total_badges FROM users WHERE id = ?"
        );
        $stmt->execute([$user['id']]);
        $userData = $stmt->fetch();

        if (!$userData) {
            $response->getBody()->write(json_encode(['error' => 'User not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        $response->getBody()->write(json_encode([
            'user' => [
                'id' => $userData['id'],
                'name' => htmlspecialchars($userData['name'], ENT_QUOTES, 'UTF-8'),
                'email' => htmlspecialchars($userData['email'], ENT_QUOTES, 'UTF-8'),
                'role' => $userData['role'],
                'joined_at' => $userData['joined_at'],
                'streak_days' => (int)$userData['streak_days'],
                'total_badges' => (int)$userData['total_badges']
            ]
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function updateProfile(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $data = $request->getParsedBody();
        
        // Input validation
        $errors = $this->validateProfileUpdateInput($data);
        if (!empty($errors)) {
            $response->getBody()->write(json_encode(['errors' => $errors]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        // Update user
        if (isset($data['name'])) {
            $stmt = $this->pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->execute([$data['name'], $user['id']]);
        }

        $response->getBody()->write(json_encode(['message' => 'Profile updated successfully']));
        return $response->withHeader('Content-Type', 'application/json');
    }

    private function validateRegistrationInput(array $data): array {
        $errors = [];
        
        if (empty($data['name']) || strlen($data['name']) < 2 || strlen($data['name']) > 50) {
            $errors[] = 'Name must be between 2 and 50 characters';
        }
        
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        
        if (empty($data['password']) || strlen($data['password']) < 6) {
            $errors[] = 'Password must be at least 6 characters';
        }
        
        return $errors;
    }

    private function validateLoginInput(array $data): array {
        $errors = [];
        
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        
        if (empty($data['password'])) {
            $errors[] = 'Password is required';
        }
        
        return $errors;
    }

    private function validateProfileUpdateInput(array $data): array {
        $errors = [];
        
        if (isset($data['name']) && (strlen($data['name']) < 2 || strlen($data['name']) > 50)) {
            $errors[] = 'Name must be between 2 and 50 characters';
        }
        
        return $errors;
    }
}
