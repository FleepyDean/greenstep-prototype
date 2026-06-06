const express = require('express');
const { body, validationResult } = require('express-validator');
const { db } = require('../database/init');
const { authenticateToken, requireAdmin } = require('../middleware/auth');

const router = express.Router();

// Get all tips (public endpoint)
router.get('/', (req, res) => {
  const { category } = req.query;
  
  let query = 'SELECT * FROM tips';
  const params = [];

  if (category) {
    query += ' WHERE category = ?';
    params.push(category);
  }

  query += ' ORDER BY created_at DESC';

  db.all(query, params, (err, tips) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }

    res.json({ tips });
  });
});

// Get daily tip for authenticated user
router.get('/daily', authenticateToken, (req, res) => {
  // Use user ID as seed for consistent daily tip
  const today = new Date().toISOString().split('T')[0];
  const seed = req.user.id + today;
  
  // Get a "random" tip based on seed (consistent for the day)
  db.all(
    `SELECT * FROM tips 
     WHERE id = ABS((? * 9301 + 49297) % 233280) / 233280 * (SELECT MAX(id) FROM tips) + 1`,
    [seed],
    (err, tips) => {
      if (err) {
        return res.status(500).json({ error: 'Database error' });
      }

      if (tips.length === 0) {
        // Fallback to first tip if calculation fails
        db.get('SELECT * FROM tips ORDER BY id LIMIT 1', (err, tip) => {
          if (err) {
            return res.status(500).json({ error: 'Database error' });
          }
          res.json({ tip, date: today });
        });
      } else {
        res.json({ tip: tips[0], date: today });
      }
    }
  );
});

// Get tip by ID
router.get('/:id', (req, res) => {
  const { id } = req.params;

  db.get('SELECT * FROM tips WHERE id = ?', [id], (err, tip) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }

    if (!tip) {
      return res.status(404).json({ error: 'Tip not found' });
    }

    res.json({ tip });
  });
});

// Create new tip (admin only)
router.post('/', authenticateToken, requireAdmin, [
  body('title').trim().isLength({ min: 3, max: 100 }).withMessage('Title must be 3-100 characters'),
  body('body').trim().isLength({ min: 10, max: 1000 }).withMessage('Body must be 10-1000 characters'),
  body('category').isIn(['transport', 'diet', 'energy', 'recycling', 'general']).withMessage('Valid category required'),
  body('source_url').optional().isURL().withMessage('Valid URL required for source')
], (req, res) => {
  try {
    const errors = validationResult(req);
    if (!errors.isEmpty()) {
      return res.status(400).json({ errors: errors.array() });
    }

    const { title, body, category, source_url } = req.body;

    db.run(
      'INSERT INTO tips (title, body, category, source_url) VALUES (?, ?, ?, ?)',
      [title, body, category, source_url || null],
      function(err) {
        if (err) {
          return res.status(500).json({ error: 'Failed to create tip' });
        }

        // Return the created tip
        db.get('SELECT * FROM tips WHERE id = ?', [this.lastID], (err, tip) => {
          if (err) {
            return res.status(500).json({ error: 'Failed to retrieve created tip' });
          }

          res.status(201).json({
            message: 'Tip created successfully',
            tip
          });
        });
      }
    );
  } catch (error) {
    console.error('Tip creation error:', error);
    res.status(500).json({ error: 'Server error' });
  }
});

// Update tip (admin only)
router.put('/:id', authenticateToken, requireAdmin, [
  body('title').optional().trim().isLength({ min: 3, max: 100 }).withMessage('Title must be 3-100 characters'),
  body('body').optional().trim().isLength({ min: 10, max: 1000 }).withMessage('Body must be 10-1000 characters'),
  body('category').optional().isIn(['transport', 'diet', 'energy', 'recycling', 'general']).withMessage('Valid category required'),
  body('source_url').optional().isURL().withMessage('Valid URL required for source')
], (req, res) => {
  try {
    const errors = validationResult(req);
    if (!errors.isEmpty()) {
      return res.status(400).json({ errors: errors.array() });
    }

    const { id } = req.params;
    const { title, body, category, source_url } = req.body;

    // Build dynamic update query
    const updates = [];
    const params = [];

    if (title !== undefined) {
      updates.push('title = ?');
      params.push(title);
    }
    if (body !== undefined) {
      updates.push('body = ?');
      params.push(body);
    }
    if (category !== undefined) {
      updates.push('category = ?');
      params.push(category);
    }
    if (source_url !== undefined) {
      updates.push('source_url = ?');
      params.push(source_url);
    }

    if (updates.length === 0) {
      return res.status(400).json({ error: 'No valid fields to update' });
    }

    params.push(id);

    const query = `UPDATE tips SET ${updates.join(', ')} WHERE id = ?`;

    db.run(query, params, function(err) {
      if (err) {
        return res.status(500).json({ error: 'Failed to update tip' });
      }

      if (this.changes === 0) {
        return res.status(404).json({ error: 'Tip not found' });
      }

      // Return updated tip
      db.get('SELECT * FROM tips WHERE id = ?', [id], (err, tip) => {
        if (err) {
          return res.status(500).json({ error: 'Failed to retrieve updated tip' });
        }

        res.json({
          message: 'Tip updated successfully',
          tip
        });
      });
    });
  } catch (error) {
    console.error('Tip update error:', error);
    res.status(500).json({ error: 'Server error' });
  }
});

// Delete tip (admin only)
router.delete('/:id', authenticateToken, requireAdmin, (req, res) => {
  const { id } = req.params;

  // Check if tip exists
  db.get('SELECT * FROM tips WHERE id = ?', [id], (err, tip) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }

    if (!tip) {
      return res.status(404).json({ error: 'Tip not found' });
    }

    // Delete tip
    db.run('DELETE FROM tips WHERE id = ?', [id], function(err) {
      if (err) {
        return res.status(500).json({ error: 'Failed to delete tip' });
      }

      res.json({ message: 'Tip deleted successfully' });
    });
  });
});

// Get tips by category with pagination
router.get('/category/:category', (req, res) => {
  const { category } = req.params;
  const { page = 1, limit = 10 } = req.query;
  
  const offset = (page - 1) * limit;

  // Validate category
  const validCategories = ['transport', 'diet', 'energy', 'recycling', 'general'];
  if (!validCategories.includes(category)) {
    return res.status(400).json({ error: 'Invalid category' });
  }

  const query = `
    SELECT * FROM tips 
    WHERE category = ? 
    ORDER BY created_at DESC 
    LIMIT ? OFFSET ?
  `;

  const countQuery = 'SELECT COUNT(*) as total FROM tips WHERE category = ?';

  Promise.all([
    new Promise((resolve, reject) => {
      db.all(query, [category, parseInt(limit), parseInt(offset)], (err, tips) => {
        if (err) reject(err);
        else resolve(tips || []);
      });
    }),
    new Promise((resolve, reject) => {
      db.get(countQuery, [category], (err, result) => {
        if (err) reject(err);
        else resolve(result?.total || 0);
      });
    })
  ]).then(([tips, total]) => {
    res.json({
      tips,
      pagination: {
        current_page: parseInt(page),
        per_page: parseInt(limit),
        total,
        total_pages: Math.ceil(total / limit)
      }
    });
  }).catch(err => {
    console.error('Category tips query error:', err);
    res.status(500).json({ error: 'Failed to fetch tips' });
  });
});

module.exports = router;
