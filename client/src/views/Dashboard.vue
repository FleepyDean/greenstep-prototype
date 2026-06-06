<template>
  <div class="dashboard">
    <div class="dashboard-header">
      <h1>🌱 Your Carbon Dashboard</h1>
      <p>Track your environmental impact and progress</p>
    </div>

    <div v-if="loading" class="loading">
      Loading your dashboard...
    </div>

    <div v-else-if="error" class="error">
      {{ error }}
    </div>

    <div v-else class="dashboard-content">
      <!-- Quick Stats -->
      <section class="stats-section">
        <div class="grid grid-cols-4">
          <div class="card stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-value">{{ dashboardData.today_footprint }} kg</div>
            <div class="stat-label">Today's Footprint</div>
          </div>
          <div class="card stat-card">
            <div class="stat-icon">📈</div>
            <div class="stat-value">{{ dashboardData.weekly_total }} kg</div>
            <div class="stat-label">Weekly Total</div>
          </div>
          <div class="card stat-card">
            <div class="stat-icon">🔥</div>
            <div class="stat-value">{{ userStats.streak_days }}</div>
            <div class="stat-label">Day Streak</div>
          </div>
          <div class="card stat-card">
            <div class="stat-icon">🏆</div>
            <div class="stat-value">{{ userStats.total_badges }}</div>
            <div class="stat-label">Badges Earned</div>
          </div>
        </div>
      </section>

      <!-- Charts Section -->
      <section class="charts-section">
        <div class="charts-grid">
          <div class="card">
            <h3>Weekly Trend</h3>
            <WeeklyChart :data="dashboardData.weekly_data" />
          </div>
          <div class="card">
            <h3>Category Breakdown</h3>
            <CategoryChart :data="dashboardData.category_breakdown" />
          </div>
        </div>
      </section>

      <!-- Daily Tip -->
      <section class="tip-section" v-if="dailyTip">
        <div class="card tip-card">
          <div class="tip-header">
            <h3>💡 Today's Eco Tip</h3>
          </div>
          <div class="tip-content">
            <h4>{{ dailyTip.title }}</h4>
            <p>{{ dailyTip.body }}</p>
          </div>
        </div>
      </section>

      <!-- Recent Activities -->
      <section class="activities-section">
        <div class="card">
          <div class="section-header">
            <h3>Recent Activities</h3>
            <router-link to="/log" class="btn btn-primary btn-sm">Log New Activity</router-link>
          </div>
          <div v-if="recentActivities.length === 0" class="empty-state">
            <p>No activities logged yet. Start tracking your carbon footprint!</p>
            <router-link to="/log" class="btn btn-primary">Log Your First Activity</router-link>
          </div>
          <div v-else class="activities-list">
            <div v-for="activity in recentActivities.slice(0, 5)" :key="activity.id" class="activity-item">
              <div class="activity-info">
                <div class="activity-name">{{ activity.activity_name }}</div>
                <div class="activity-details">
                  {{ activity.amount }} {{ activity.unit }} • {{ activity.co2_emission }} kg CO₂
                </div>
              </div>
              <div class="activity-date">
                {{ formatDate(activity.logged_on) }}
              </div>
            </div>
          </div>
          <div v-if="recentActivities.length > 5" class="view-more">
            <router-link to="/log" class="btn btn-outline">View All Activities</router-link>
          </div>
        </div>
      </section>

      <!-- Active Challenges -->
      <section class="challenges-section" v-if="activeChallenges.length > 0">
        <div class="card">
          <div class="section-header">
            <h3>Active Challenges</h3>
            <router-link to="/challenges" class="btn btn-outline btn-sm">View All</router-link>
          </div>
          <div class="challenges-list">
            <div v-for="challenge in activeChallenges.slice(0, 3)" :key="challenge.id" class="challenge-item">
              <div class="challenge-info">
                <div class="challenge-name">{{ challenge.name }}</div>
                <div class="challenge-progress">
                  <div class="progress-bar">
                    <div class="progress-fill" :style="{ width: challenge.progress + '%' }"></div>
                  </div>
                  <span class="progress-text">{{ challenge.progress }}% Complete</span>
                </div>
              </div>
              <router-link :to="'/challenges/' + challenge.id" class="btn btn-sm btn-outline">View</router-link>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, computed } from 'vue'
import { useAuthStore } from '../stores/auth'
import axios from 'axios'
import WeeklyChart from '../components/WeeklyChart.vue'
import CategoryChart from '../components/CategoryChart.vue'

export default {
  name: 'Dashboard',
  components: {
    WeeklyChart,
    CategoryChart
  },
  setup() {
    const authStore = useAuthStore()
    const loading = ref(true)
    const error = ref(null)
    const dashboardData = ref({})
    const dailyTip = ref(null)
    const recentActivities = ref([])
    const activeChallenges = ref([])

    const userStats = computed(() => authStore.user || { streak_days: 0, total_badges: 0 })

    const fetchDashboardData = async () => {
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/dashboard/overview`)
        dashboardData.value = response.data
      } catch (err) {
        error.value = 'Failed to load dashboard data'
        console.error('Dashboard error:', err)
      }
    }

    const fetchDailyTip = async () => {
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/tips/daily`)
        dailyTip.value = response.data.tip
      } catch (err) {
        console.error('Failed to fetch daily tip:', err)
      }
    }

    const fetchRecentActivities = async () => {
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/activities/today`)
        recentActivities.value = response.data.logs || []
      } catch (err) {
        console.error('Failed to fetch recent activities:', err)
      }
    }

    const fetchActiveChallenges = async () => {
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/challenges?status=active`)
        activeChallenges.value = response.data.challenges.filter(c => c.is_member).map(challenge => ({
          ...challenge,
          progress: Math.floor(Math.random() * 100) // Mock progress for demo
        }))
      } catch (err) {
        console.error('Failed to fetch active challenges:', err)
      }
    }

    const formatDate = (dateString) => {
      const date = new Date(dateString)
      return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
    }

    onMounted(async () => {
      await Promise.all([
        fetchDashboardData(),
        fetchDailyTip(),
        fetchRecentActivities(),
        fetchActiveChallenges()
      ])
      loading.value = false
    })

    return {
      loading,
      error,
      dashboardData,
      dailyTip,
      recentActivities,
      activeChallenges,
      userStats,
      formatDate
    }
  }
}
</script>

<style scoped>
.dashboard {
  max-width: none;
}

.dashboard-header {
  text-align: center;
  margin-bottom: 1.5rem;
}

.dashboard-header h1 {
  font-size: 1.75rem;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.dashboard-header p {
  color: #6b7280;
  font-size: 0.95rem;
}

@media (min-width: 769px) {
  .dashboard-header { margin-bottom: 2.5rem; }
  .dashboard-header h1 { font-size: 2.5rem; }
  .dashboard-header p { font-size: 1.1rem; }
}

.stats-section {
  margin-bottom: 1.25rem;
}

.stat-card {
  text-align: center;
  padding: 1rem 0.75rem;
}

.stat-icon {
  font-size: 1.5rem;
  margin-bottom: 0.25rem;
}

.stat-value {
  font-size: 1.4rem;
  font-weight: 700;
  color: #10b981;
  margin-bottom: 0.125rem;
}

.stat-label {
  color: #6b7280;
  font-size: 0.75rem;
  font-weight: 500;
}

@media (min-width: 769px) {
  .stats-section { margin-bottom: 2rem; }
  .stat-card { padding: 1.5rem; }
  .stat-icon { font-size: 2rem; margin-bottom: 0.5rem; }
  .stat-value { font-size: 2rem; margin-bottom: 0.25rem; }
  .stat-label { font-size: 0.875rem; }
}

.charts-section {
  margin-bottom: 1.25rem;
}

.charts-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
}

@media (min-width: 769px) {
  .charts-section { margin-bottom: 2rem; }
  .charts-grid { grid-template-columns: repeat(2, 1fr); gap: 1.5rem; }
}

.charts-section .card {
  padding: 1rem;
}

.charts-section h3 {
  margin-bottom: 0.75rem;
  color: #1f2937;
  font-weight: 600;
  font-size: 1rem;
}

.tip-section {
  margin-bottom: 2rem;
}

.tip-card {
  border-left: 4px solid #10b981;
}

.tip-header h3 {
  color: #10b981;
  margin-bottom: 1rem;
}

.tip-content h4 {
  color: #1f2937;
  margin-bottom: 0.5rem;
}

.tip-content p {
  color: #6b7280;
  line-height: 1.6;
}

.activities-section {
  margin-bottom: 2rem;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1.5rem;
}

.section-header h3 {
  color: #1f2937;
  font-weight: 600;
}

.btn-sm {
  padding: 0.5rem 1rem;
  font-size: 0.875rem;
}

.empty-state {
  text-align: center;
  padding: 2rem;
  color: #6b7280;
}

.empty-state p {
  margin-bottom: 1rem;
}

.activities-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.activity-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  background: #f9fafb;
  border-radius: 0.5rem;
  border: 1px solid #e5e7eb;
}

.activity-name {
  font-weight: 600;
  color: #1f2937;
}

.activity-details {
  font-size: 0.875rem;
  color: #6b7280;
  margin-top: 0.25rem;
}

.activity-date {
  font-size: 0.875rem;
  color: #6b7280;
}

.view-more {
  text-align: center;
  margin-top: 1rem;
}

.challenges-section {
  margin-bottom: 2rem;
}

.challenges-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.challenge-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  background: #f9fafb;
  border-radius: 0.5rem;
  border: 1px solid #e5e7eb;
}

.challenge-name {
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 0.5rem;
}

.challenge-progress {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.progress-bar {
  flex: 1;
  height: 8px;
  background: #e5e7eb;
  border-radius: 4px;
  overflow: hidden;
  min-width: 100px;
}

.progress-fill {
  height: 100%;
  background: #10b981;
  transition: width 0.3s ease;
}

.progress-text {
  font-size: 0.875rem;
  color: #6b7280;
  font-weight: 500;
}

@media (max-width: 768px) {
  .section-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
  }

  .activity-item,
  .challenge-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }

  .activity-date {
    font-size: 0.8rem;
  }

  .challenge-progress {
    flex-wrap: wrap;
  }

  .progress-bar {
    min-width: 80px;
  }
}
</style>
