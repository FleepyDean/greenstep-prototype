const sqlite3 = require('sqlite3').verbose();
const path = require('path');

const dbPath = path.join(__dirname, 'greenstep.db');
const db = new sqlite3.Database(dbPath);

function viewUsers() {
    console.log('\n📋 Current Users:');
    console.log('ID | Name      | Email                | Role  | Streak | Badges');
    console.log('---|-----------|----------------------|-------|--------|-------');
    
    db.all("SELECT id, name, email, role, streak_days, total_badges FROM users", (err, rows) => {
        if (err) {
            console.error('Error:', err);
            return;
        }
        
        rows.forEach(row => {
            console.log(`${row.id.toString().padEnd(2)} | ${row.name.padEnd(9)} | ${row.email.padEnd(20)} | ${row.role.padEnd(5)} | ${row.streak_days.toString().padEnd(6)} | ${row.total_badges}`);
        });
        
        console.log('\n💡 To modify users, use these SQL commands:');
        console.log('UPDATE users SET name = "New Name" WHERE email = "danish@greenstep.com";');
        console.log('UPDATE users SET email = "newemail@example.com" WHERE id = 1;');
        console.log('UPDATE users SET role = "admin" WHERE email = "danish@greenstep.com";');
        
        db.close();
    });
}

function updateUser(userId, field, newValue) {
    const validFields = ['name', 'email', 'role'];
    
    if (!validFields.includes(field)) {
        console.error('Invalid field. Use: name, email, or role');
        return;
    }
    
    const sql = `UPDATE users SET ${field} = ? WHERE id = ?`;
    db.run(sql, [newValue, userId], function(err) {
        if (err) {
            console.error('Error:', err);
        } else {
            console.log(`✅ Updated user ${userId}: ${field} = ${newValue}`);
            viewUsers();
        }
    });
}

// Command line interface
const args = process.argv.slice(2);

if (args.length === 0) {
    viewUsers();
} else if (args.length === 3) {
    const [userId, field, newValue] = args;
    updateUser(userId, field, newValue);
} else {
    console.log('Usage:');
    console.log('  node manage_users.js                    # View all users');
    console.log('  node manage_users.js <id> <field> <value> # Update user');
    console.log('');
    console.log('Examples:');
    console.log('  node manage_users.js 1 name "Danish Khan"');
    console.log('  node manage_users.js 1 email "danish@new.com"');
    console.log('  node manage_users.js 1 role "admin"');
}
