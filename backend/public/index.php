<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use Slim\Middleware\ErrorMiddleware;
use GreenStep\Middleware\CorsMiddleware;
use GreenStep\Middleware\AuthMiddleware;
use GreenStep\Database\Database;
use GreenStep\Controllers\AuthController;
use GreenStep\Controllers\ActivityController;
use GreenStep\Controllers\ChallengeController;
use GreenStep\Controllers\TipController;
use GreenStep\Controllers\DashboardController;

require __DIR__ . '/../vendor/autoload.php';

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Initialize database
Database::init();

// Create Slim app
$app = AppFactory::create();

// Add body parsing middleware
$app->addBodyParsingMiddleware();

// Add CORS middleware
$app->add(new CorsMiddleware());

// Add error middleware
$app->addErrorMiddleware(true, true, true);

// Initialize controllers
$authController = new AuthController();
$activityController = new ActivityController();
$challengeController = new ChallengeController();
$tipController = new TipController();
$dashboardController = new DashboardController();

// Health check endpoint
$app->get('/api/health', function (Request $request, Response $response) {
    $response->getBody()->write(json_encode([
        'status' => 'OK',
        'message' => 'GreenStep API is running',
        'timestamp' => date('Y-m-d H:i:s')
    ]));
    return $response->withHeader('Content-Type', 'application/json');
});

// Authentication routes
$app->post('/api/auth/register', [$authController, 'register']);
$app->post('/api/auth/login', [$authController, 'login']);
$app->get('/api/auth/profile', [$authController, 'getProfile'])->add(new AuthMiddleware());
$app->put('/api/auth/profile', [$authController, 'updateProfile'])->add(new AuthMiddleware());

// Activity routes
$app->get('/api/activities/types', [$activityController, 'getActivityTypes'])->add(new AuthMiddleware());
$app->post('/api/activities/log', [$activityController, 'logActivity'])->add(new AuthMiddleware());
$app->get('/api/activities/logs', [$activityController, 'getActivityLogs'])->add(new AuthMiddleware());
$app->get('/api/activities/today', [$activityController, 'getTodayActivities'])->add(new AuthMiddleware());
$app->put('/api/activities/logs/{id}', [$activityController, 'updateActivity'])->add(new AuthMiddleware());
$app->delete('/api/activities/logs/{id}', [$activityController, 'deleteActivity'])->add(new AuthMiddleware());
$app->get('/api/activities/summary', [$activityController, 'getSummary'])->add(new AuthMiddleware());

// Dashboard routes
$app->get('/api/dashboard/overview', [$dashboardController, 'getOverview'])->add(new AuthMiddleware());
$app->get('/api/dashboard/analytics', [$dashboardController, 'getAnalytics'])->add(new AuthMiddleware());
$app->get('/api/dashboard/achievements', [$dashboardController, 'getAchievements'])->add(new AuthMiddleware());

// Tips routes
$app->get('/api/tips', [$tipController, 'getTips']);
$app->get('/api/tips/daily', [$tipController, 'getDailyTip'])->add(new AuthMiddleware());
$app->get('/api/tips/{id}', [$tipController, 'getTip']);
$app->post('/api/tips', [$tipController, 'createTip'])->add(new AuthMiddleware());
$app->put('/api/tips/{id}', [$tipController, 'updateTip'])->add(new AuthMiddleware());
$app->delete('/api/tips/{id}', [$tipController, 'deleteTip'])->add(new AuthMiddleware());

// Challenge routes
$app->get('/api/challenges', [$challengeController, 'getChallenges'])->add(new AuthMiddleware());
$app->get('/api/challenges/{id}', [$challengeController, 'getChallenge'])->add(new AuthMiddleware());
$app->post('/api/challenges', [$challengeController, 'createChallenge'])->add(new AuthMiddleware());
$app->post('/api/challenges/{id}/join', [$challengeController, 'joinChallenge'])->add(new AuthMiddleware());
$app->delete('/api/challenges/{id}/leave', [$challengeController, 'leaveChallenge'])->add(new AuthMiddleware());
$app->get('/api/challenges/{id}/progress', [$challengeController, 'getProgress'])->add(new AuthMiddleware());
$app->get('/api/challenges/{id}/leaderboard', [$challengeController, 'getLeaderboard'])->add(new AuthMiddleware());

// Run the app
$app->run();
