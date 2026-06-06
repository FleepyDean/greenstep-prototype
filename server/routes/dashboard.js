const express = require('express');
const { db } = require('../database/init');
const { authenticateToken } = require('../middleware/auth');

const router = express.Router();

// Get dashboard data with weekly/monthly charts
router.get('/overview', authenticateToken, (req, res) => {
  const today = new Date();
  const weekAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
  const monthAgo = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000);

  const todayStr = today.toISOString().split('T')[0];
  const weekAgoStr = weekAgo.toISOString().split('T')[0];
  const monthAgoStr = monthAgo.toISOString().split('T')[0];

  // Get today's footprint
  const todayQuery = `
    SELECT COALESCE(SUM(al.amount * at.kg_co2_per_unit), 0) as today_footprint
    FROM activity_logs al
    JOIN activity_types at ON al.activity_type_id = at.id
    WHERE al.user_id = ? AND al.logged_on = ?
  `;

  // Get weekly data
  const weeklyQuery = `
    SELECT 
      al.logged_on,
      SUM(al.amount * at.kg_co2_per_unit) as daily_footprint
    FROM activity_logs al
    JOIN activity_types at ON al.activity_type_id = at.id
    WHERE al.user_id = ? AND al.logged_on >= ?
    GROUP BY al.logged_on
    ORDER BY al.logged_on
  `;

  // Get monthly data
  const monthlyQuery = `
    SELECT 
      DATE(al.logged_on, 'start of day') as date,
      SUM(al.amount * at.kg_co2_per_unit) as daily_footprint
    FROM activity_logs al
    JOIN activity_types at ON al.activity_type_id = at.id
    WHERE al.user_id = ? AND al.logged_on >= ?
    GROUP BY DATE(al.logged_on, 'start of day')
    ORDER BY date
  `;

  // Get category breakdown for last 7 days
  const categoryQuery = `
    SELECT 
      at.category,
      SUM(al.amount * at.kg_co2_per_unit) as total_co2,
      COUNT(*) as activity_count
    FROM activity_logs al
    JOIN activity_types at ON al.activity_type_id = at.id
    WHERE al.user_id = ? AND al.logged_on >= ?
    GROUP BY at.category
  `;

  // Get user stats
  const userQuery = `
    SELECT streak_days, total_badges FROM users WHERE id = ?
  `;

  // Execute all queries
  Promise.all([
    new Promise((resolve, reject) => {
      db.get(todayQuery, [req.user.id, todayStr], (err, result) => {
        if (err) reject(err);
        else resolve(result?.today_footprint || 0);
      });
    }),
    new Promise((resolve, reject) => {
      db.all(weeklyQuery, [req.user.id, weekAgoStr], (err, results) => {
        if (err) reject(err);
        else resolve(results || []);
      });
    }),
    new Promise((resolve, reject) => {
      db.all(monthlyQuery, [req.user.id, monthAgoStr], (err, results) => {
        if (err) reject(err);
        else resolve(results || []);
      });
    }),
    new Promise((resolve, reject) => {
      db.all(categoryQuery, [req.user.id, weekAgoStr], (err, results) => {
        if (err) reject(err);
        else resolve(results || []);
      });
    }),
    new Promise((resolve, reject) => {
      db.get(userQuery, [req.user.id], (err, result) => {
        if (err) reject(err);
        else resolve(result || { streak_days: 0, total_badges: 0 });
      });
    })
  ]).then(([todayFootprint, weeklyData, monthlyData, categoryData, userStats]) => {
    // Format data for charts
    const formattedWeekly = weeklyData.map(item => ({
      date: item.logged_on,
      footprint: parseFloat(item.daily_footprint.toFixed(2))
    }));

    const formattedMonthly = monthlyData.map(item => ({
      date: item.date,
      footprint: parseFloat(item.daily_footprint.toFixed(2))
    }));

    const formattedCategory = categoryData.map(item => ({
      category: item.category,
      co2: parseFloat(item.total_co2.toFixed(2)),
      count: item.activity_count
    }));

    // Calculate totals
    const weeklyTotal = formattedWeekly.reduce((sum, item) => sum + item.footprint, 0);
    const monthlyTotal = formattedMonthly.reduce((sum, item) => sum + item.footprint, 0);

    res.json({
      today_footprint: parseFloat(todayFootprint.toFixed(2)),
      weekly_total: parseFloat(weeklyTotal.toFixed(2)),
      monthly_total: parseFloat(monthlyTotal.toFixed(2)),
      weekly_data: formattedWeekly,
      monthly_data: formattedMonthly,
      category_breakdown: formattedCategory,
      user_stats: userStats
    });
  }).catch(err => {
    console.error('Dashboard query error:', err);
    res.status(500).json({ error: 'Failed to fetch dashboard data' });
  });
});

// Get detailed analytics for a specific period
router.get('/analytics', authenticateToken, (req, res) => {
  const { period = 'week' } = req.query;
  
  let days = 7;
  if (period === 'month') days = 30;
  if (period === 'year') days = 365;

  const startDate = new Date();
  startDate.setDate(startDate.getDate() - days);
  const startDateStr = startDate.toISOString().split('T')[0];

  // Daily footprint trend
  const dailyQuery = `
    SELECT 
      al.logged_on,
      SUM(al.amount * at.kg_co2_per_unit) as daily_footprint,
      COUNT(*) as activity_count
    FROM activity_logs al
    JOIN activity_types at ON al.activity_type_id = at.id
    WHERE al.user_id = ? AND al.logged_on >= ?
    GROUP BY al.logged_on
    ORDER BY al.logged_on
  `;

  // Top activities by CO2
  const topActivitiesQuery = `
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
  `;

  // Comparison with previous period
  const comparisonQuery = `
    WITH current_period AS (
      SELECT SUM(al.amount * at.kg_co2_per_unit) as current_total
      FROM activity_logs al
      JOIN activity_types at ON al.activity_type_id = at.id
      WHERE al.user_id = ? AND al.logged_on >= ?
    ),
    previous_period AS (
      SELECT SUM(al.amount * at.kg_co2_per_unit) as previous_total
      FROM activity_logs al
      JOIN activity_types at ON al.activity_type_id = at.id
      WHERE al.user_id = ? AND al.logged_on >= ? AND al.logged_on < ?
    )
    SELECT 
      COALESCE(cp.current_total, 0) as current_total,
      COALESCE(pp.previous_total, 0) as previous_total
    FROM current_period cp, previous_period pp
  `;

  const previousStartDate = new Date(startDate);
  previousStartDate.setDate(previousStartDate.getDate() - days);
  const previousStartDateStr = previousStartDate.toISOString().split('T')[0];

  Promise.all([
    new Promise((resolve, reject) => {
      db.all(dailyQuery, [req.user.id, startDateStr], (err, results) => {
        if (err) reject(err);
        else resolve(results || []);
      });
    }),
    new Promise((resolve, reject) => {
      db.all(topActivitiesQuery, [req.user.id, startDateStr], (err, results) => {
        if (err) reject(err);
        else resolve(results || []);
      });
    }),
    new Promise((resolve, reject) => {
      db.get(comparisonQuery, [req.user.id, startDateStr, req.user.id, previousStartDateStr, startDateStr], (err, result) => {
        if (err) reject(err);
        else resolve(result || { current_total: 0, previous_total: 0 });
      });
    })
  ]).then(([dailyData, topActivities, comparison]) => {
    const formattedDaily = dailyData.map(item => ({
      date: item.logged_on,
      footprint: parseFloat(item.daily_footprint.toFixed(2)),
      count: item.activity_count
    }));

    const formattedTopActivities = topActivities.map(item => ({
      name: item.name,
      category: item.category,
      co2: parseFloat(item.total_co2.toFixed(2)),
      amount: parseFloat(item.total_amount.toFixed(2)),
      frequency: item.frequency
    }));

    // Calculate percentage change
    const currentTotal = comparison.current_total || 0;
    const previousTotal = comparison.previous_total || 0;
    const percentageChange = previousTotal > 0 
      ? ((currentTotal - previousTotal) / previousTotal * 100).toFixed(1)
      : 0;

    res.json({
      period,
      daily_data: formattedDaily,
      top_activities: formattedTopActivities,
      comparison: {
        current_total: parseFloat(currentTotal.toFixed(2)),
        previous_total: parseFloat(previousTotal.toFixed(2)),
        percentage_change: parseFloat(percentageChange)
      }
    });
  }).catch(err => {
    console.error('Analytics query error:', err);
    res.status(500).json({ error: 'Failed to fetch analytics data' });
  });
});

// Get user achievements and badges
router.get('/achievements', authenticateToken, (req, res) => {
  const badgesQuery = `
    SELECT b.*, ub.earned_at
    FROM badges b
    JOIN user_badges ub ON b.id = ub.badge_id
    WHERE ub.user_id = ?
    ORDER BY ub.earned_at DESC
  `;

  const availableBadgesQuery = `
    SELECT b.*, 
           CASE WHEN ub.user_id IS NOT NULL THEN 1 ELSE 0 END as earned
    FROM badges b
    LEFT JOIN user_badges ub ON b.id = ub.badge_id AND ub.user_id = ?
    ORDER BY b.name
  `;

  Promise.all([
    new Promise((resolve, reject) => {
      db.all(badgesQuery, [req.user.id], (err, results) => {
        if (err) reject(err);
        else resolve(results || []);
      });
    }),
    new Promise((resolve, reject) => {
      db.all(availableBadgesQuery, [req.user.id], (err, results) => {
        if (err) reject(err);
        else resolve(results || []);
      });
    })
  ]).then(([earnedBadges, allBadges]) => {
    res.json({
      earned_badges: earnedBadges,
      available_badges: allBadges,
      total_earned: earnedBadges.length
    });
  }).catch(err => {
    console.error('Achievements query error:', err);
    res.status(500).json({ error: 'Failed to fetch achievements' });
  });
});

module.exports = router;
