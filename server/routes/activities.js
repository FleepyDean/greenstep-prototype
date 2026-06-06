const express = require('express');
const { body, validationResult } = require('express-validator');
const { db } = require('../database/init');
const { authenticateToken, attachUser } = require('../middleware/auth');

const router = express.Router();

// Get all activity types
router.get('/types', authenticateToken, (req, res) => {
  db.all(
    'SELECT * FROM activity_types ORDER BY category, name',
    (err, types) => {
      if (err) {
        return res.status(500).json({ error: 'Database error' });
      }
      res.json({ types });
    }
  );
});

// Log a new activity
router.post('/log', authenticateToken, [
  body('activity_type_id').isInt({ min: 1 }).withMessage('Valid activity type ID required'),
  body('amount').isFloat({ min: 0 }).withMessage('Amount must be a positive number'),
  body('logged_on').isISO8601().withMessage('Valid date required')
], (req, res) => {
  try {
    const errors = validationResult(req);
    if (!errors.isEmpty()) {
      return res.status(400).json({ errors: errors.array() });
    }

    const { activity_type_id, amount, logged_on } = req.body;

    // Verify activity type exists
    db.get(
      'SELECT * FROM activity_types WHERE id = ?',
      [activity_type_id],
      (err, activityType) => {
        if (err) {
          return res.status(500).json({ error: 'Database error' });
        }

        if (!activityType) {
          return res.status(404).json({ error: 'Activity type not found' });
        }

        // Insert activity log
        db.run(
          'INSERT INTO activity_logs (user_id, activity_type_id, amount, logged_on) VALUES (?, ?, ?, ?)',
          [req.user.id, activity_type_id, amount, logged_on.split('T')[0]], // Store date only
          function(err) {
            if (err) {
              return res.status(500).json({ error: 'Failed to log activity' });
            }

            // Calculate CO2 for this activity
            const co2_emission = amount * activityType.kg_co2_per_unit;

            res.status(201).json({
              message: 'Activity logged successfully',
              activity: {
                id: this.lastID,
                activity_type_id,
                amount,
                logged_on: logged_on.split('T')[0],
                co2_emission: parseFloat(co2_emission.toFixed(2)),
                activity_type: activityType
              }
            });
          }
        );
      }
    );
  } catch (error) {
    console.error('Activity logging error:', error);
    res.status(500).json({ error: 'Server error' });
  }
});

// Get user's activity logs
router.get('/logs', authenticateToken, (req, res) => {
  const { start_date, end_date, category } = req.query;
  
  let query = `
    SELECT al.*, at.name as activity_name, at.category, at.unit, at.kg_co2_per_unit,
           (al.amount * at.kg_co2_per_unit) as co2_emission
    FROM activity_logs al
    JOIN activity_types at ON al.activity_type_id = at.id
    WHERE al.user_id = ?
  `;
  
  const params = [req.user.id];

  if (start_date) {
    query += ' AND al.logged_on >= ?';
    params.push(start_date);
  }

  if (end_date) {
    query += ' AND al.logged_on <= ?';
    params.push(end_date);
  }

  if (category) {
    query += ' AND at.category = ?';
    params.push(category);
  }

  query += ' ORDER BY al.logged_on DESC, al.created_at DESC';

  db.all(query, params, (err, logs) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }

    // Format the response
    const formattedLogs = logs.map(log => ({
      ...log,
      co2_emission: parseFloat(log.co2_emission.toFixed(2))
    }));

    res.json({ logs: formattedLogs });
  });
});

// Get today's activities for user
router.get('/today', authenticateToken, (req, res) => {
  const today = new Date().toISOString().split('T')[0];
  
  db.all(
    `SELECT al.*, at.name as activity_name, at.category, at.unit, at.kg_co2_per_unit,
            (al.amount * at.kg_co2_per_unit) as co2_emission
     FROM activity_logs al
     JOIN activity_types at ON al.activity_type_id = at.id
     WHERE al.user_id = ? AND al.logged_on = ?
     ORDER BY al.created_at DESC`,
    [req.user.id, today],
    (err, logs) => {
      if (err) {
        return res.status(500).json({ error: 'Database error' });
      }

      const formattedLogs = logs.map(log => ({
        ...log,
        co2_emission: parseFloat(log.co2_emission.toFixed(2))
      }));

      res.json({ logs: formattedLogs });
    }
  );
});

// Update an activity log
router.put('/logs/:id', authenticateToken, [
  body('amount').isFloat({ min: 0 }).withMessage('Amount must be a positive number')
], (req, res) => {
  try {
    const errors = validationResult(req);
    if (!errors.isEmpty()) {
      return res.status(400).json({ errors: errors.array() });
    }

    const { id } = req.params;
    const { amount } = req.body;

    // Verify the log belongs to the user
    db.get(
      'SELECT * FROM activity_logs WHERE id = ? AND user_id = ?',
      [id, req.user.id],
      (err, log) => {
        if (err) {
          return res.status(500).json({ error: 'Database error' });
        }

        if (!log) {
          return res.status(404).json({ error: 'Activity log not found' });
        }

        // Update the log
        db.run(
          'UPDATE activity_logs SET amount = ? WHERE id = ?',
          [amount, id],
          function(err) {
            if (err) {
              return res.status(500).json({ error: 'Failed to update activity' });
            }

            res.json({ message: 'Activity updated successfully' });
          }
        );
      }
    );
  } catch (error) {
    console.error('Activity update error:', error);
    res.status(500).json({ error: 'Server error' });
  }
});

// Delete an activity log
router.delete('/logs/:id', authenticateToken, (req, res) => {
  const { id } = req.params;

  // Verify the log belongs to the user
  db.get(
    'SELECT * FROM activity_logs WHERE id = ? AND user_id = ?',
    [id, req.user.id],
    (err, log) => {
      if (err) {
        return res.status(500).json({ error: 'Database error' });
      }

      if (!log) {
        return res.status(404).json({ error: 'Activity log not found' });
      }

      // Delete the log
      db.run(
        'DELETE FROM activity_logs WHERE id = ?',
        [id],
        function(err) {
          if (err) {
            return res.status(500).json({ error: 'Failed to delete activity' });
          }

          res.json({ message: 'Activity deleted successfully' });
        }
      );
    }
  );
});

// Get carbon footprint summary for a date range
router.get('/summary', authenticateToken, (req, res) => {
  const { start_date, end_date } = req.query;
  
  if (!start_date || !end_date) {
    return res.status(400).json({ error: 'Start date and end date are required' });
  }

  const query = `
    SELECT 
      at.category,
      SUM(al.amount * at.kg_co2_per_unit) as total_co2,
      COUNT(*) as activity_count
    FROM activity_logs al
    JOIN activity_types at ON al.activity_type_id = at.id
    WHERE al.user_id = ? AND al.logged_on BETWEEN ? AND ?
    GROUP BY at.category
    ORDER BY total_co2 DESC
  `;

  db.all(query, [req.user.id, start_date, end_date], (err, summary) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }

    const formattedSummary = summary.map(item => ({
      ...item,
      total_co2: parseFloat(item.total_co2.toFixed(2))
    }));

    // Calculate total footprint
    const totalFootprint = formattedSummary.reduce((sum, item) => sum + item.total_co2, 0);

    res.json({
      summary: formattedSummary,
      total_footprint: parseFloat(totalFootprint.toFixed(2)),
      period: { start_date, end_date }
    });
  });
});

module.exports = router;
