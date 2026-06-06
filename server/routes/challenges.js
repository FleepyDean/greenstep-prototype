const express = require('express');
const { body, validationResult } = require('express-validator');
const { db } = require('../database/init');
const { authenticateToken, requireAdmin } = require('../middleware/auth');

const router = express.Router();

// Get all challenges
router.get('/', authenticateToken, (req, res) => {
  const { status } = req.query;
  
  let query = `
    SELECT c.*, 
           CASE 
             WHEN c.start_date > date('now') THEN 'upcoming'
             WHEN c.end_date < date('now') THEN 'completed'
             ELSE 'active'
           END as status,
           (SELECT COUNT(*) FROM challenge_members WHERE challenge_id = c.id) as member_count,
           CASE WHEN cm.user_id IS NOT NULL THEN 1 ELSE 0 END as is_member
    FROM challenges c
    LEFT JOIN challenge_members cm ON c.id = cm.challenge_id AND cm.user_id = ?
  `;
  
  const params = [req.user.id];

  if (status) {
    query += ` HAVING status = ?`;
    params.push(status);
  }

  query += ' ORDER BY c.start_date DESC';

  db.all(query, params, (err, challenges) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }

    res.json({ challenges });
  });
});

// Get challenge by ID
router.get('/:id', authenticateToken, (req, res) => {
  const { id } = req.params;

  const query = `
    SELECT c.*, 
           CASE 
             WHEN c.start_date > date('now') THEN 'upcoming'
             WHEN c.end_date < date('now') THEN 'completed'
             ELSE 'active'
           END as status,
           CASE WHEN cm.user_id IS NOT NULL THEN 1 ELSE 0 END as is_member
    FROM challenges c
    LEFT JOIN challenge_members cm ON c.id = cm.challenge_id AND cm.user_id = ?
    WHERE c.id = ?
  `;

  db.get(query, [req.user.id, id], (err, challenge) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }

    if (!challenge) {
      return res.status(404).json({ error: 'Challenge not found' });
    }

    // Get challenge members
    db.all(
      `SELECT u.id, u.name, u.email, cm.joined_at
       FROM challenge_members cm
       JOIN users u ON cm.user_id = u.id
       WHERE cm.challenge_id = ?
       ORDER BY cm.joined_at`,
      [id],
      (err, members) => {
        if (err) {
          return res.status(500).json({ error: 'Database error' });
        }

        // Get challenge leaderboard (top performers)
        const leaderboardQuery = `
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
        `;

        db.all(leaderboardQuery, [id, id, id], (err, leaderboard) => {
          if (err) {
            return res.status(500).json({ error: 'Database error' });
          }

          const formattedLeaderboard = leaderboard.map(item => ({
            ...item,
            total_co2_saved: parseFloat(item.total_co2_saved.toFixed(2))
          }));

          res.json({
            challenge,
            members: members || [],
            leaderboard: formattedLeaderboard
          });
        });
      }
    );
  });
});

// Create new challenge (admin only)
router.post('/', authenticateToken, requireAdmin, [
  body('name').trim().isLength({ min: 3, max: 100 }).withMessage('Name must be 3-100 characters'),
  body('description').trim().isLength({ min: 10, max: 500 }).withMessage('Description must be 10-500 characters'),
  body('start_date').isISO8601().withMessage('Valid start date required'),
  body('end_date').isISO8601().withMessage('Valid end date required'),
  body('target_co2_reduction').isFloat({ min: 0 }).withMessage('Target CO2 reduction must be positive')
], (req, res) => {
  try {
    const errors = validationResult(req);
    if (!errors.isEmpty()) {
      return res.status(400).json({ errors: errors.array() });
    }

    const { name, description, start_date, end_date, target_co2_reduction } = req.body;

    // Validate dates
    const startDate = new Date(start_date);
    const endDate = new Date(end_date);
    
    if (startDate >= endDate) {
      return res.status(400).json({ error: 'End date must be after start date' });
    }

    db.run(
      'INSERT INTO challenges (name, description, start_date, end_date, target_co2_reduction, created_by) VALUES (?, ?, ?, ?, ?, ?)',
      [name, description, start_date.split('T')[0], end_date.split('T')[0], target_co2_reduction, req.user.id],
      function(err) {
        if (err) {
          return res.status(500).json({ error: 'Failed to create challenge' });
        }

        // Return the created challenge
        db.get('SELECT * FROM challenges WHERE id = ?', [this.lastID], (err, challenge) => {
          if (err) {
            return res.status(500).json({ error: 'Failed to retrieve created challenge' });
          }

          res.status(201).json({
            message: 'Challenge created successfully',
            challenge
          });
        });
      }
    );
  } catch (error) {
    console.error('Challenge creation error:', error);
    res.status(500).json({ error: 'Server error' });
  }
});

// Join a challenge
router.post('/:id/join', authenticateToken, (req, res) => {
  const { id } = req.params;

  // Check if challenge exists and is active/upcoming
  db.get(
    'SELECT * FROM challenges WHERE id = ? AND end_date >= date("now")',
    [id],
    (err, challenge) => {
      if (err) {
        return res.status(500).json({ error: 'Database error' });
      }

      if (!challenge) {
        return res.status(404).json({ error: 'Challenge not found or already ended' });
      }

      // Check if user is already a member
      db.get(
        'SELECT * FROM challenge_members WHERE challenge_id = ? AND user_id = ?',
        [id, req.user.id],
        (err, membership) => {
          if (err) {
            return res.status(500).json({ error: 'Database error' });
          }

          if (membership) {
            return res.status(400).json({ error: 'Already a member of this challenge' });
          }

          // Join the challenge
          db.run(
            'INSERT INTO challenge_members (challenge_id, user_id) VALUES (?, ?)',
            [id, req.user.id],
            function(err) {
              if (err) {
                return res.status(500).json({ error: 'Failed to join challenge' });
              }

              res.status(201).json({
                message: 'Joined challenge successfully',
                membership_id: this.lastID
              });
            }
          );
        }
      );
    }
  );
});

// Leave a challenge
router.delete('/:id/leave', authenticateToken, (req, res) => {
  const { id } = req.params;

  db.run(
    'DELETE FROM challenge_members WHERE challenge_id = ? AND user_id = ?',
    [id, req.user.id],
    function(err) {
      if (err) {
        return res.status(500).json({ error: 'Failed to leave challenge' });
      }

      if (this.changes === 0) {
        return res.status(404).json({ error: 'Not a member of this challenge' });
      }

      res.json({ message: 'Left challenge successfully' });
    }
  );
});

// Get user's challenge progress
router.get('/:id/progress', authenticateToken, (req, res) => {
  const { id } = req.params;

  // Check if user is a member
  db.get(
    'SELECT * FROM challenge_members WHERE challenge_id = ? AND user_id = ?',
    [id, req.user.id],
    (err, membership) => {
      if (err) {
        return res.status(500).json({ error: 'Database error' });
      }

      if (!membership) {
        return res.status(403).json({ error: 'Not a member of this challenge' });
      }

      // Get challenge details
      db.get(
        'SELECT * FROM challenges WHERE id = ?',
        [id],
        (err, challenge) => {
          if (err) {
            return res.status(500).json({ error: 'Database error' });
          }

          // Get user's CO2 savings during challenge period
          const progressQuery = `
            SELECT 
              SUM(al.amount * at.kg_co2_per_unit) as total_co2_saved,
              COUNT(DISTINCT al.logged_on) as active_days,
              COUNT(*) as total_activities
            FROM activity_logs al
            JOIN activity_types at ON al.activity_type_id = at.id
            WHERE al.user_id = ? 
              AND al.logged_on BETWEEN ? AND ?
          `;

          db.get(
            progressQuery,
            [req.user.id, challenge.start_date, challenge.end_date],
            (err, progress) => {
              if (err) {
                return res.status(500).json({ error: 'Database error' });
              }

              const totalSaved = progress?.total_co2_saved || 0;
              const targetMet = totalSaved >= challenge.target_co2_reduction;
              const percentageComplete = challenge.target_co2_reduction > 0 
                ? (totalSaved / challenge.target_co2_reduction * 100).toFixed(1)
                : 0;

              res.json({
                challenge_id: parseInt(id),
                user_id: req.user.id,
                target_reduction: parseFloat(challenge.target_co2_reduction.toFixed(2)),
                current_reduction: parseFloat(totalSaved.toFixed(2)),
                percentage_complete: parseFloat(percentageComplete),
                target_met: targetMet,
                active_days: progress?.active_days || 0,
                total_activities: progress?.total_activities || 0,
                period: {
                  start: challenge.start_date,
                  end: challenge.end_date
                }
              });
            }
          );
        }
      );
    }
  );
});

// Get challenge leaderboard
router.get('/:id/leaderboard', authenticateToken, (req, res) => {
  const { id } = req.params;

  const query = `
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
  `;

  db.all(query, [id, id, id], (err, leaderboard) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }

    const formattedLeaderboard = leaderboard.map((item, index) => ({
      rank: index + 1,
      ...item,
      total_co2_saved: parseFloat(item.total_co2_saved.toFixed(2))
    }));

    res.json({ leaderboard: formattedLeaderboard });
  });
});

module.exports = router;
