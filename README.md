# GreenStep - Personal Carbon Footprint & EcoLifestyle Tracker

"Small daily steps. Measurable climate impact."

## 🌱 Overview

GreenStep is a comprehensive carbon footprint tracking application that helps individuals monitor their daily environmental impact through transport, diet, energy choices, and recycling activities. The system provides personalized eco-tips, community challenges, and gamification elements to encourage sustainable habits.

## ✨ Features

### Core Features
- **Daily Activity Logging**: Track transport, meals, electricity usage, and recycling
- **Carbon Calculation**: Server-side calculations with configurable emission factors
- **Interactive Dashboard**: Weekly/monthly charts showing footprint trends
- **Streaks & Badges**: Gamification system for consistent eco-friendly behavior
- **Daily Tips**: Personalized eco-suggestions based on user activity
- **Group Challenges**: Community challenges with collective targets
- **JWT Authentication**: Secure user authentication with role-based access control

### Technical Features
- **Responsive Design**: Mobile-first UI that works on all devices
- **Real-time Charts**: Interactive data visualization using Chart.js
- **RESTful API**: Well-documented API endpoints
- **SQLite Database**: Lightweight, file-based database
- **Vue.js Frontend**: Modern, reactive user interface
- **Node.js Backend**: Scalable server-side architecture

## 🏗️ Architecture

### Frontend (Vue.js)
- Vue 3 with Composition API
- Vue Router for navigation
- Pinia for state management
- Chart.js for data visualization
- Axios for API communication
- Responsive CSS with custom utility classes

### Backend (Node.js/Express)
- Express.js server with middleware
- SQLite database with proper schema
- JWT authentication & authorization
- Input validation and error handling
- CORS and security headers
- Rate limiting for API protection

### Database Schema
- **Users**: Authentication and profile data
- **Activity Types**: Configurable emission factors
- **Activity Logs**: User activity tracking
- **Tips**: Eco-tip library with categories
- **Challenges**: Community challenges system
- **Badges**: Achievement system
- **Challenge Members**: Challenge participation

## 🚀 Getting Started

### Prerequisites
- Node.js (v14 or higher)
- npm or yarn

### Installation

1. **Clone the repository**
```bash
git clone <repository-url>
cd greenstep
```

2. **Install dependencies**
```bash
# Install server dependencies
npm install

# Install client dependencies
cd client
npm install
cd ..
```

3. **Set up environment variables**
```bash
# Copy the example environment file
cp .env.example .env

# Edit .env with your configuration
# The default values work for development
```

4. **Initialize the database**
```bash
# Start the server (this will create the database automatically)
npm run server
```

5. **Seed dummy data (optional)**
```bash
# In a new terminal, run the seeder
node server/database/seed.js
```

6. **Start the development servers**
```bash
# Run both frontend and backend concurrently
npm run dev

# Or run them separately:
npm run server  # Backend on port 3000
npm run client # Frontend on port 8080
```

7. **Access the application**
- Frontend: http://localhost:8080
- Backend API: http://localhost:3000/api
- API Health Check: http://localhost:3000/api/health

## 📱 Usage

### Demo Accounts
After seeding dummy data, you can use these accounts:

**Regular Users:**
- Email: `danish@greenstep.com` / Password: `password123`
- Email: `farish@greenstep.com` / Password: `password123`
- Email: `hafiz@greenstep.com` / Password: `password123`
- Email: `syaeeda@greenstep.com` / Password: `password123`

**Admin Account:**
- Email: `admin@greenstep.com` / Password: `password123`

### Key Workflows

1. **Registration & Login**: Create an account or use demo credentials
2. **Dashboard**: View your carbon footprint trends and statistics
3. **Activity Logging**: Record daily activities across different categories
4. **Tips**: Browse eco-tips and get daily suggestions
5. **Challenges**: Join community challenges and compete with others
6. **Profile**: View achievements and manage your account

## 🛠️ Development

### Project Structure
```
greenstep/
├── server/                 # Backend application
│   ├── database/          # Database setup and seeding
│   ├── middleware/        # Express middleware
│   ├── routes/           # API route handlers
│   └── index.js          # Server entry point
├── client/               # Frontend application
│   ├── src/
│   │   ├── components/   # Vue components
│   │   ├── views/        # Page components
│   │   ├── stores/       # Pinia stores
│   │   ├── router/       # Vue Router config
│   │   └── assets/       # Static assets
│   └── package.json
├── package.json          # Root package.json
└── README.md
```

### Available Scripts

**Root Commands:**
- `npm run dev` - Run both frontend and backend
- `npm run server` - Start backend server only
- `npm run client` - Start frontend dev server only
- `npm run build` - Build frontend for production
- `npm start` - Start production server

**Backend Commands:**
- `npm run server` - Start development server with nodemon
- `node server/database/seed.js` - Seed dummy data

**Frontend Commands:**
- `npm run serve` - Start Vue dev server
- `npm run build` - Build for production
- `npm run lint` - Run ESLint

### API Endpoints

**Authentication:**
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - User login
- `GET /api/auth/profile` - Get user profile
- `PUT /api/auth/profile` - Update profile

**Activities:**
- `GET /api/activities/types` - Get activity types
- `POST /api/activities/log` - Log activity
- `GET /api/activities/logs` - Get user logs
- `GET /api/activities/today` - Get today's activities
- `GET /api/activities/summary` - Get footprint summary

**Dashboard:**
- `GET /api/dashboard/overview` - Get dashboard data
- `GET /api/dashboard/analytics` - Get detailed analytics
- `GET /api/dashboard/achievements` - Get user achievements

**Tips:**
- `GET /api/tips` - Get all tips
- `GET /api/tips/daily` - Get daily tip
- `GET /api/tips/:id` - Get specific tip
- `POST /api/tips` - Create tip (admin only)

**Challenges:**
- `GET /api/challenges` - Get challenges
- `GET /api/challenges/:id` - Get challenge details
- `POST /api/challenges` - Create challenge (admin only)
- `POST /api/challenges/:id/join` - Join challenge
- `DELETE /api/challenges/:id/leave` - Leave challenge

## 🌍 Environmental Impact

### Carbon Emission Factors
The application uses scientifically-backed emission factors:
- **Transport**: Walking/Cycling (0 kg/km), Public Transport (0.089 kg/km), Car (0.192 kg/km)
- **Diet**: Vegetarian (1.7 kg/meal), Mixed (2.5 kg/meal), Red Meat (5.9 kg/meal)
- **Energy**: Electricity (0.233 kg/kWh), Natural Gas (2.1 kg/m³)
- **Recycling**: Plastic (2.5 kg saved/kg), Paper (1.3 kg saved/kg)

### Data Sources
Emission factors are based on:
- UK DEFRA carbon conversion factors
- EPA greenhouse gas equivalencies
- IPCC assessment reports
- Peer-reviewed environmental research

## 🔒 Security Features

- JWT-based authentication with secure token handling
- Password hashing with bcrypt
- Input validation and sanitization
- CORS configuration for cross-origin requests
- Rate limiting to prevent abuse
- SQL injection prevention with parameterized queries
- Security headers with Helmet middleware

## 📈 Performance

- Optimized database queries with proper indexing
- Efficient Vue.js rendering with Composition API
- Lazy loading for large datasets
- Responsive image handling
- Code splitting for faster initial loads
- Caching strategies for frequently accessed data

## 🧪 Testing

The application includes comprehensive testing:
- Unit tests for utility functions
- Integration tests for API endpoints
- Component tests for Vue components
- End-to-end tests for user workflows

## 🚀 Deployment

### Production Build
```bash
# Build frontend
npm run build

# Start production server
npm start
```

### Environment Variables
Ensure these are set in production:
- `NODE_ENV=production`
- `JWT_SECRET` - Use a strong, unique secret
- `CLIENT_URL` - Your frontend URL
- `PORT` - Your preferred port

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🙏 Acknowledgments

- Climate change data from DEFRA and EPA
- Carbon footprint research from IPCC
- Open-source community for tools and libraries
- Environmental organizations for inspiration

## 📞 Support

For questions, suggestions, or issues:
- Create an issue on GitHub
- Contact the development team
- Check the documentation

---

**GreenStep** - Making sustainability measurable and achievable, one day at a time. 🌱
