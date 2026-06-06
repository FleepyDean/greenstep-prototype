const jwt = require('jsonwebtoken');
const { db } = require('../database/init');

// JWT authentication middleware
const authenticateToken = (req, res, next) => {
  const authHeader = req.headers['authorization'];
  const token = authHeader && authHeader.split(' ')[1]; // Bearer TOKEN

  if (!token) {
    return res.status(401).json({ error: 'Access token required' });
  }

  jwt.verify(token, process.env.JWT_SECRET || 'your-secret-key', (err, user) => {
    if (err) {
      return res.status(403).json({ error: 'Invalid or expired token' });
    }
    req.user = user;
    next();
  });
};

// Admin role middleware
const requireAdmin = (req, res, next) => {
  if (req.user.role !== 'admin') {
    return res.status(403).json({ error: 'Admin access required' });
  }
  next();
};

// Get user from database and attach to request
const attachUser = (req, res, next) => {
  if (!req.user || !req.user.id) {
    return next();
  }

  db.get(
    'SELECT id, name, email, role, joined_at, streak_days, total_badges FROM users WHERE id = ?',
    [req.user.id],
    (err, user) => {
      if (err) {
        return res.status(500).json({ error: 'Database error' });
      }
      if (!user) {
        return res.status(404).json({ error: 'User not found' });
      }
      req.userProfile = user;
      next();
    }
  );
};

module.exports = {
  authenticateToken,
  requireAdmin,
  attachUser
};
