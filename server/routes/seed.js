const express = require('express');
const { seedDummyData } = require('../database/seed');
const { requireAdmin } = require('../middleware/auth');

const router = express.Router();

// Seed dummy data (admin only)
router.post('/', requireAdmin, async (req, res) => {
  try {
    await seedDummyData();
    res.json({ 
      message: 'Dummy data seeded successfully',
      note: 'Database has been populated with sample users, activities, challenges, and achievements'
    });
  } catch (error) {
    console.error('Seeding error:', error);
    res.status(500).json({ error: 'Failed to seed dummy data' });
  }
});

module.exports = router;
