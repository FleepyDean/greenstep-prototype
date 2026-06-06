<?php

namespace GreenStep\Controllers;

use GreenStep\Database\Database;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class DashboardController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function getOverview(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $today = date('Y-m-d');
        $weekAgo = date('Y-m-d', strtotime('-7 days'));
        $monthAgo = date('Y-m-d', strtotime('-30 days'));

        // Get today's footprint
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(al.amount * at.kg_co2_per_unit), 0) as today_footprint
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? AND al.logged_on = ?
        ");
        $stmt->execute([$user['id'], $today]);
        $todayData = $stmt->fetch();

        // Get weekly data
        $stmt = $this->pdo->prepare("
            SELECT 
                al.logged_on,
                SUM(al.amount * at.kg_co2_per_unit) as daily_footprint
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? AND al.logged_on >= ?
            GROUP BY al.logged_on
            ORDER BY al.logged_on
        ");
        $stmt->execute([$user['id'], $weekAgo]);
        $weeklyData = $stmt->fetchAll();

        // Get monthly data
        $stmt = $this->pdo->prepare("
            SELECT 
                al.logged_on,
                SUM(al.amount * at.kg_co2_per_unit) as daily_footprint
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? AND al.logged_on >= ?
            GROUP BY al.logged_on
            ORDER BY al.logged_on
        ");
        $stmt->execute([$user['id'], $monthAgo]);
        $monthlyData = $stmt->fetchAll();

        // Get category breakdown for last 7 days
        $stmt = $this->pdo->prepare("
            SELECT 
                at.category,
                SUM(al.amount * at.kg_co2_per_unit) as total_co2,
                COUNT(*) as activity_count
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? AND al.logged_on >= ?
            GROUP BY at.category
        ");
        $stmt->execute([$user['id'], $weekAgo]);
        $categoryData = $stmt->fetchAll();

        // Get user stats
        $stmt = $this->pdo->prepare("SELECT streak_days, total_badges FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $userStats = $stmt->fetch();

        // Format data
        $formattedWeekly = array_map(function($item) {
            return [
                'date' => $item['logged_on'],
                'footprint' => round($item['daily_footprint'], 2)
            ];
        }, $weeklyData);

        $formattedMonthly = array_map(function($item) {
            return [
                'date' => $item['logged_on'],
                'footprint' => round($item['daily_footprint'], 2)
            ];
        }, $monthlyData);

        $formattedCategory = array_map(function($item) {
            return [
                'category' => htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'),
                'co2' => round($item['total_co2'], 2),
                'count' => (int)$item['activity_count']
            ];
        }, $categoryData);

        $weeklyTotal = array_sum(array_column($formattedWeekly, 'footprint'));
        $monthlyTotal = array_sum(array_column($formattedMonthly, 'footprint'));

        $response->getBody()->write(json_encode([
            'today_footprint' => round($todayData['today_footprint'], 2),
            'weekly_total' => round($weeklyTotal, 2),
            'monthly_total' => round($monthlyTotal, 2),
            'weekly_data' => $formattedWeekly,
            'monthly_data' => $formattedMonthly,
            'category_breakdown' => $formattedCategory,
            'user_stats' => [
                'streak_days' => (int)$userStats['streak_days'],
                'total_badges' => (int)$userStats['total_badges']
            ]
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getAnalytics(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        $params = $request->getQueryParams();
        $period = $params['period'] ?? 'week';
        
        $days = $period === 'month' ? 30 : ($period === 'year' ? 365 : 7);
        $startDate = date('Y-m-d', strtotime("-$days days"));
        $previousStartDate = date('Y-m-d', strtotime("-" . ($days * 2) . " days"));

        // Get daily footprint trend
        $stmt = $this->pdo->prepare("
            SELECT 
                al.logged_on,
                SUM(al.amount * at.kg_co2_per_unit) as daily_footprint,
                COUNT(*) as activity_count
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? AND al.logged_on >= ?
            GROUP BY al.logged_on
            ORDER BY al.logged_on
        ");
        $stmt->execute([$user['id'], $startDate]);
        $dailyData = $stmt->fetchAll();

        // Get top activities by CO2
        $stmt = $this->pdo->prepare("
            SELECT 
                at.name,
                at.category,
                SUM(al.amount * at.kg_co2_per_unit) as total_co2,
                SUM(al.amount) as total_amount,
                COUNT(*) as frequency
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? AND al.logged_on >= ?
            GROUP BY at.id
            ORDER BY total_co2 DESC
            LIMIT 10
        ");
        $stmt->execute([$user['id'], $startDate]);
        $topActivities = $stmt->fetchAll();

        // Get comparison with previous period
        $stmt = $this->pdo->prepare("
            SELECT 
                SUM(CASE WHEN al.logged_on >= ? THEN al.amount * at.kg_co2_per_unit ELSE 0 END) as current_total,
                SUM(CASE WHEN al.logged_on >= ? AND al.logged_on < ? THEN al.amount * at.kg_co2_per_unit ELSE 0 END) as previous_total
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? AND al.logged_on >= ?
        ");
        $stmt->execute([$startDate, $previousStartDate, $startDate, $user['id'], $previousStartDate]);
        $comparison = $stmt->fetch();

        // Format data
        $formattedDaily = array_map(function($item) {
            return [
                'date' => $item['logged_on'],
                'footprint' => round($item['daily_footprint'], 2),
                'count' => (int)$item['activity_count']
            ];
        }, $dailyData);

        $formattedTopActivities = array_map(function($item) {
            return [
                'name' => htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'),
                'category' => htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'),
                'co2' => round($item['total_co2'], 2),
                'amount' => round($item['total_amount'], 2),
                'frequency' => (int)$item['frequency']
            ];
        }, $topActivities);

        $currentTotal = (float)$comparison['current_total'];
        $previousTotal = (float)$comparison['previous_total'];
        $percentageChange = $previousTotal > 0 ? (($currentTotal - $previousTotal) / $previousTotal * 100) : 0;

        $response->getBody()->write(json_encode([
            'period' => $period,
            'daily_data' => $formattedDaily,
            'top_activities' => $formattedTopActivities,
            'comparison' => [
                'current_total' => round($currentTotal, 2),
                'previous_total' => round($previousTotal, 2),
                'percentage_change' => round($percentageChange, 1)
            ]
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getAchievements(Request $request, Response $response): Response {
        $user = $request->getAttribute('user');
        
        // Get earned badges
        $stmt = $this->pdo->prepare("
            SELECT b.*, ub.earned_at
            FROM badges b
            JOIN user_badges ub ON b.id = ub.badge_id
            WHERE ub.user_id = ?
            ORDER BY ub.earned_at DESC
        ");
        $stmt->execute([$user['id']]);
        $earnedBadges = $stmt->fetchAll();

        // Get all badges with earned status
        $stmt = $this->pdo->prepare("
            SELECT b.*, 
                   CASE WHEN ub.user_id IS NOT NULL THEN 1 ELSE 0 END as earned
            FROM badges b
            LEFT JOIN user_badges ub ON b.id = ub.badge_id AND ub.user_id = ?
            ORDER BY b.name
        ");
        $stmt->execute([$user['id']]);
        $allBadges = $stmt->fetchAll();

        // Format data
        $formattedEarned = array_map(function($badge) {
            return [
                'id' => (int)$badge['id'],
                'name' => htmlspecialchars($badge['name'], ENT_QUOTES, 'UTF-8'),
                'criteria_json' => $badge['criteria_json'],
                'image_url' => htmlspecialchars($badge['image_url'], ENT_QUOTES, 'UTF-8'),
                'earned_at' => $badge['earned_at']
            ];
        }, $earnedBadges);

        $formattedAll = array_map(function($badge) {
            return [
                'id' => (int)$badge['id'],
                'name' => htmlspecialchars($badge['name'], ENT_QUOTES, 'UTF-8'),
                'criteria_json' => $badge['criteria_json'],
                'image_url' => htmlspecialchars($badge['image_url'], ENT_QUOTES, 'UTF-8'),
                'earned' => (bool)$badge['earned']
            ];
        }, $allBadges);

        $response->getBody()->write(json_encode([
            'earned_badges' => $formattedEarned,
            'available_badges' => $formattedAll,
            'total_earned' => count($formattedEarned)
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
