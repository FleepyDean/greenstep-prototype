const bcrypt = require('bcryptjs');
const { db } = require('./init');

// Seed dummy data for demonstration
const seedDummyData = async () => {
  console.log('🌱 Seeding dummy data...');

  try {
    // Create sample users
    const users = [
      { name: 'Danish', email: 'danish@greenstep.com', role: 'user' },
      { name: 'Farish', email: 'farish@greenstep.com', role: 'user' },
      { name: 'Hafiz', email: 'hafiz@greenstep.com', role: 'user' },
      { name: 'Syaeeda', email: 'syaeeda@greenstep.com', role: 'user' },
      { name: 'Admin', email: 'admin@greenstep.com', role: 'admin' }
    ];

    const userIds = [];
    
    for (const user of users) {
      const passwordHash = await bcrypt.hash('password123', 10);
      
      db.run(
        'INSERT OR IGNORE INTO users (name, email, password_hash, role, streak_days, total_badges) VALUES (?, ?, ?, ?, ?, ?)',
        [user.name, user.email, passwordHash, user.role, Math.floor(Math.random() * 30), Math.floor(Math.random() * 7)],
        function(err) {
          if (err) throw err;
          if (this.lastID) {
            userIds.push(this.lastID);
            console.log(`✅ Created user: ${user.name}`);
          }
        }
      );
    }

    // Wait a bit for users to be created
    await new Promise(resolve => setTimeout(resolve, 100));

    // Get activity types for logging activities
    const activityTypes = await new Promise((resolve, reject) => {
      db.all('SELECT * FROM activity_types', (err, rows) => {
        if (err) reject(err);
        else resolve(rows);
      });
    });

    // Create sample activity logs for the past 30 days
    const startDate = new Date();
    startDate.setDate(startDate.getDate() - 30);

    for (let dayOffset = 0; dayOffset < 30; dayOffset++) {
      const currentDate = new Date(startDate);
      currentDate.setDate(currentDate.getDate() + dayOffset);
      const dateStr = currentDate.toISOString().split('T')[0];

      // Each user logs 2-5 activities per day
      for (const userId of userIds.slice(0, 4)) { // Skip admin user
        const numActivities = Math.floor(Math.random() * 4) + 2;
        
        for (let i = 0; i < numActivities; i++) {
          const randomActivity = activityTypes[Math.floor(Math.random() * activityTypes.length)];
          const amount = Math.random() * 10 + 1; // Random amount between 1-11
          
          db.run(
            'INSERT INTO activity_logs (user_id, activity_type_id, amount, logged_on) VALUES (?, ?, ?, ?)',
            [userId, randomActivity.id, parseFloat(amount.toFixed(2)), dateStr]
          );
        }
      }
    }

    console.log('✅ Created activity logs for the past 30 days');

    // Create sample challenges
    const challenges = [
      {
        name: '30-Day Eco Warrior Challenge',
        description: 'Reduce your carbon footprint by 50kg over 30 days through sustainable daily choices.',
        start_date: new Date().toISOString().split('T')[0],
        end_date: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
        target_co2_reduction: 50
      },
      {
        name: 'Zero Waste Week',
        description: 'Go zero waste for one week by recycling, composting, and reducing single-use items.',
        start_date: new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
        end_date: new Date(Date.now() + 14 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
        target_co2_reduction: 20
      },
      {
        name: 'Green Transport Month',
        description: 'Use only sustainable transport (walking, cycling, public transport) for a month.',
        start_date: new Date(Date.now() - 15 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
        end_date: new Date(Date.now() + 15 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
        target_co2_reduction: 100
      }
    ];

    const challengeIds = [];
    
    for (const challenge of challenges) {
      db.run(
        'INSERT INTO challenges (name, description, start_date, end_date, target_co2_reduction, created_by) VALUES (?, ?, ?, ?, ?, ?)',
        [challenge.name, challenge.description, challenge.start_date, challenge.end_date, challenge.target_co2_reduction, userIds[4]], // Admin creates challenges
        function(err) {
          if (err) throw err;
          challengeIds.push(this.lastID);
          console.log(`✅ Created challenge: ${challenge.name}`);
        }
      );
    }

    // Wait a bit for challenges to be created
    await new Promise(resolve => setTimeout(resolve, 100));

    // Add users to challenges
    for (const challengeId of challengeIds) {
      for (const userId of userIds.slice(0, 4)) { // Add regular users to challenges
        if (Math.random() > 0.3) { // 70% chance of joining each challenge
          db.run(
            'INSERT OR IGNORE INTO challenge_members (challenge_id, user_id) VALUES (?, ?)',
            [challengeId, userId]
          );
        }
      }
    }

    console.log('✅ Added users to challenges');

    // Award some badges to users
    const badges = await new Promise((resolve, reject) => {
      db.all('SELECT * FROM badges', (err, rows) => {
        if (err) reject(err);
        else resolve(rows);
      });
    });

    for (const userId of userIds.slice(0, 4)) {
      // Award 1-3 random badges to each user
      const numBadges = Math.floor(Math.random() * 3) + 1;
      const shuffledBadges = [...badges].sort(() => Math.random() - 0.5);
      
      for (let i = 0; i < numBadges && i < shuffledBadges.length; i++) {
        const badge = shuffledBadges[i];
        const earnedDate = new Date(Date.now() - Math.random() * 30 * 24 * 60 * 60 * 1000).toISOString();
        
        db.run(
          'INSERT OR IGNORE INTO user_badges (user_id, badge_id, earned_at) VALUES (?, ?, ?)',
          [userId, badge.id, earnedDate.split('T')[0]]
        );
      }
    }

    console.log('✅ Awarded badges to users');

    // Update user streaks and badge counts
    for (const userId of userIds) {
      const badgeCount = await new Promise((resolve, reject) => {
        db.get('SELECT COUNT(*) as count FROM user_badges WHERE user_id = ?', [userId], (err, row) => {
          if (err) reject(err);
          else resolve(row.count);
        });
      });

      const streakDays = Math.floor(Math.random() * 30) + 1;

      db.run(
        'UPDATE users SET streak_days = ?, total_badges = ? WHERE id = ?',
        [streakDays, badgeCount, userId]
      );
    }

    console.log('✅ Updated user statistics');
    console.log('🎉 Dummy data seeding completed successfully!');
    
    // Display summary
    console.log('\n📊 Summary:');
    console.log(`- Users: ${users.length}`);
    console.log(`- Challenges: ${challenges.length}`);
    console.log(`- Activity types: ${activityTypes.length}`);
    console.log(`- Badges: ${badges.length}`);
    console.log(`- Activity logs: 30 days of data for ${userIds.length - 1} users`);
    
    console.log('\n🔑 Login credentials:');
    console.log('- Regular users: email@greenstep.com / password123');
    console.log('- Admin: admin@greenstep.com / password123');
    
  } catch (error) {
    console.error('❌ Error seeding dummy data:', error);
  }
};

// Run if called directly
if (require.main === module) {
  seedDummyData().then(() => {
    process.exit(0);
  }).catch(err => {
    console.error(err);
    process.exit(1);
  });
}

module.exports = { seedDummyData };
