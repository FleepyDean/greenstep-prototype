const sqlite3 = require('sqlite3').verbose();
const path = require('path');

const DB_PATH = path.join(__dirname, '../../greenstep.db');

// Create database connection
const db = new sqlite3.Database(DB_PATH, (err) => {
  if (err) {
    console.error('Error opening database:', err);
  } else {
    console.log('Connected to SQLite database');
  }
});

// Initialize database tables
const initDatabase = () => {
  return new Promise((resolve, reject) => {
    // Enable foreign keys
    db.run('PRAGMA foreign_keys = ON');

    // Create tables in order
    const tables = [
      // Users table
      `CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        password_hash TEXT NOT NULL,
        role TEXT DEFAULT 'user' CHECK(role IN ('user', 'admin')),
        joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        streak_days INTEGER DEFAULT 0,
        total_badges INTEGER DEFAULT 0
      )`,

      // Activity types table
      `CREATE TABLE IF NOT EXISTS activity_types (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category TEXT NOT NULL CHECK(category IN ('transport', 'diet', 'energy', 'recycling')),
        name TEXT NOT NULL,
        unit TEXT NOT NULL,
        kg_co2_per_unit REAL NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
      )`,

      // Activity logs table
      `CREATE TABLE IF NOT EXISTS activity_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        activity_type_id INTEGER NOT NULL,
        amount REAL NOT NULL,
        logged_on DATE NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (activity_type_id) REFERENCES activity_types(id)
      )`,

      // Tips table
      `CREATE TABLE IF NOT EXISTS tips (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        body TEXT NOT NULL,
        category TEXT NOT NULL CHECK(category IN ('transport', 'diet', 'energy', 'recycling', 'general')),
        source_url TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
      )`,

      // Challenges table
      `CREATE TABLE IF NOT EXISTS challenges (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        description TEXT NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        target_co2_reduction REAL NOT NULL,
        created_by INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id)
      )`,

      // Challenge members table
      `CREATE TABLE IF NOT EXISTS challenge_members (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        challenge_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL,
        joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE(challenge_id, user_id)
      )`,

      // Badges table
      `CREATE TABLE IF NOT EXISTS badges (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        criteria_json TEXT NOT NULL,
        image_url TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
      )`,

      // User badges table (junction table)
      `CREATE TABLE IF NOT EXISTS user_badges (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        badge_id INTEGER NOT NULL,
        earned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE,
        UNIQUE(user_id, badge_id)
      )`
    ];

    let completed = 0;
    const total = tables.length;

    tables.forEach((sql, index) => {
      db.run(sql, (err) => {
        if (err) {
          console.error(`Error creating table ${index + 1}:`, err);
          reject(err);
          return;
        }
        
        completed++;
        if (completed === total) {
          console.log('All database tables created successfully');
          insertDefaultData().then(resolve).catch(reject);
        }
      });
    });
  });
};

// Insert default data
const insertDefaultData = () => {
  return new Promise((resolve, reject) => {
    // Default activity types with realistic CO2 emission factors
    const activityTypes = [
      // Transport
      ['transport', 'Walking', 'km', 0.0],
      ['transport', 'Cycling', 'km', 0.0],
      ['transport', 'Public Bus', 'km', 0.089],
      ['transport', 'Train', 'km', 0.041],
      ['transport', 'Car (Petrol)', 'km', 0.192],
      ['transport', 'Car (Electric)', 'km', 0.053],
      ['transport', 'Motorcycle', 'km', 0.103],
      ['transport', 'Domestic Flight', 'km', 0.255],
      
      // Diet
      ['diet', 'Vegetarian Meal', 'meal', 1.7],
      ['diet', 'Mixed Diet Meal', 'meal', 2.5],
      ['diet', 'Red Meat Meal', 'meal', 5.9],
      ['diet', 'Local Produce', 'meal', 1.2],
      ['diet', 'Imported Food', 'meal', 3.8],
      
      // Energy
      ['energy', 'Electricity', 'kWh', 0.233],
      ['energy', 'Natural Gas', 'cubic_meter', 2.1],
      ['energy', 'Heating Oil', 'liter', 2.68],
      ['energy', 'Solar Energy', 'kWh', 0.045],
      
      // Recycling
      ['recycling', 'Plastic Recycled', 'kg', 2.5],
      ['recycling', 'Paper Recycled', 'kg', 1.3],
      ['recycling', 'Glass Recycled', 'kg', 0.3],
      ['recycling', 'Metal Recycled', 'kg', 6.0],
      ['recycling', 'Compost Created', 'kg', 0.8]
    ];

    // Default tips
    const tips = [
      ['Use a reusable water bottle', 'Save approximately 156 plastic bottles per year by using a reusable water bottle instead of disposable ones.', 'general', 'https://www.banthebottle.net'],
      ['Take shorter showers', 'Reducing shower time by 2 minutes can save up to 150 gallons of water per month.', 'energy', 'https://www.epa.gov'],
      ['Bike for short trips', 'Replace car trips under 3 miles with biking to reduce CO2 emissions by 75%.', 'transport', 'https://www.bikeleague.org'],
      ['Meatless Mondays', 'Going meat-free one day per week can save 1,000 lbs of CO2 emissions per year.', 'diet', 'https://www.meatlessmonday.com'],
      ['Unplug devices', 'Unplug electronics when not in use to eliminate phantom energy waste (up to 10% of home energy use).', 'energy', 'https://www.energy.gov'],
      ['Buy local produce', 'Reduce food transportation emissions by buying from local farmers markets.', 'diet', 'https://www.localharvest.org'],
      ['Use public transport', 'Taking public transportation instead of driving can reduce individual CO2 emissions by 4,800 lbs annually.', 'transport', 'https://www.apta.com'],
      ['Recycle properly', 'Proper recycling can reduce household waste by 75% and save significant energy.', 'recycling', 'https://www.epa.gov/recycle']
    ];

    // Default badges
    const badges = [
      ['Eco Warrior', '{"type": "streak", "value": 7}', '/badges/eco-warrior.png'],
      ['Green Champion', '{"type": "streak", "value": 30}', '/badges/green-champion.png'],
      ['Carbon Saver', '{"type": "total_reduction", "value": 100}', '/badges/carbon-saver.png'],
      ['Transport Hero', '{"type": "category_days", "category": "transport", "value": 14}', '/badges/transport-hero.png'],
      ['Diet Conscious', '{"type": "category_days", "category": "diet", "value": 14}', '/badges/diet-conscious.png'],
      ['Energy Expert', '{"type": "category_days", "category": "energy", "value": 14}', '/badges/energy-expert.png'],
      ['Recycling Pro', '{"type": "category_days", "category": "recycling", "value": 14}', '/badges/recycling-pro.png']
    ];

    let completed = 0;
    const total = 3; // activity types, tips, badges

    // Insert activity types
    const insertActivityTypes = () => {
      return new Promise((res, rej) => {
        let inserted = 0;
        activityTypes.forEach(([category, name, unit, co2]) => {
          db.run(
            'INSERT OR IGNORE INTO activity_types (category, name, unit, kg_co2_per_unit) VALUES (?, ?, ?, ?)',
            [category, name, unit, co2],
            (err) => {
              if (err) rej(err);
              inserted++;
              if (inserted === activityTypes.length) {
                console.log('Activity types inserted');
                res();
              }
            }
          );
        });
      });
    };

    // Insert tips
    const insertTips = () => {
      return new Promise((res, rej) => {
        let inserted = 0;
        tips.forEach(([title, body, category, url]) => {
          db.run(
            'INSERT OR IGNORE INTO tips (title, body, category, source_url) VALUES (?, ?, ?, ?)',
            [title, body, category, url],
            (err) => {
              if (err) rej(err);
              inserted++;
              if (inserted === tips.length) {
                console.log('Tips inserted');
                res();
              }
            }
          );
        });
      });
    };

    // Insert badges
    const insertBadges = () => {
      return new Promise((res, rej) => {
        let inserted = 0;
        badges.forEach(([name, criteria, image]) => {
          db.run(
            'INSERT OR IGNORE INTO badges (name, criteria_json, image_url) VALUES (?, ?, ?)',
            [name, criteria, image],
            (err) => {
              if (err) rej(err);
              inserted++;
              if (inserted === badges.length) {
                console.log('Badges inserted');
                res();
              }
            }
          );
        });
      });
    };

    // Execute all inserts
    Promise.all([
      insertActivityTypes(),
      insertTips(),
      insertBadges()
    ]).then(() => {
      console.log('Default data inserted successfully');
      resolve();
    }).catch(reject);
  });
};

module.exports = { db, initDatabase };
