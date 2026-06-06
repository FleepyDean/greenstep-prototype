<template>
  <div class="profile">
    <div class="profile-header">
      <h1>👤 My Profile</h1>
      <p>Manage your account and view your achievements</p>
    </div>

    <div class="profile-content">
      <div class="profile-top-grid">
        <!-- Profile Information -->
        <div class="card">
          <h3>Profile Information</h3>
          <form @submit.prevent="updateProfile" class="profile-form">
            <div class="form-group">
              <label for="name" class="form-label">Full Name</label>
              <input
                id="name"
                v-model="profileForm.name"
                type="text"
                class="form-input"
                required
              />
            </div>

            <div class="form-group">
              <label for="email" class="form-label">Email</label>
              <input
                id="email"
                v-model="profileForm.email"
                type="email"
                class="form-input"
                disabled
              />
              <small class="form-help">Email cannot be changed</small>
            </div>

            <div class="form-group">
              <label for="role" class="form-label">Account Type</label>
              <input
                id="role"
                v-model="profileForm.role"
                type="text"
                class="form-input"
                disabled
              />
            </div>

            <div class="form-group">
              <label for="joined_at" class="form-label">Member Since</label>
              <input
                id="joined_at"
                :value="formatDate(profileForm.joined_at)"
                type="text"
                class="form-input"
                disabled
              />
            </div>

            <div v-if="profileError" class="error">
              {{ profileError }}
            </div>

            <div v-if="profileSuccess" class="success">
              {{ profileSuccess }}
            </div>

            <button
              type="submit"
              class="btn btn-primary"
              :disabled="profileLoading"
            >
              {{ profileLoading ? 'Updating...' : 'Update Profile' }}
            </button>
          </form>
        </div>

        <!-- Statistics -->
        <div class="card">
          <h3>📊 Your Statistics</h3>
          <div class="stats-grid">
            <div class="stat-item">
              <div class="stat-icon">🔥</div>
              <div class="stat-value">{{ userStats.streak_days }}</div>
              <div class="stat-label">Current Streak</div>
            </div>
            <div class="stat-item">
              <div class="stat-icon">🏆</div>
              <div class="stat-value">{{ userStats.total_badges }}</div>
              <div class="stat-label">Badges Earned</div>
            </div>
            <div class="stat-item">
              <div class="stat-icon">📝</div>
              <div class="stat-value">{{ totalActivities }}</div>
              <div class="stat-label">Activities Logged</div>
            </div>
            <div class="stat-item">
              <div class="stat-icon">🌱</div>
              <div class="stat-value">{{ totalCO2Saved }} kg</div>
              <div class="stat-label">CO₂ Saved</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Achievements -->
      <section class="achievements-section">
        <div class="card">
          <h3>🏆 Your Achievements</h3>
          <div v-if="achievementsLoading" class="loading">
            Loading achievements...
          </div>
          <div v-else-if="earnedBadges.length === 0" class="empty-state">
            <p>No badges earned yet. Start logging activities to earn your first badge!</p>
          </div>
          <div v-else class="badges-grid">
            <div
              v-for="badge in earnedBadges"
              :key="badge.id"
              class="badge-item earned"
            >
              <div class="badge-icon">🏆</div>
              <div class="badge-name">{{ badge.name }}</div>
              <div class="badge-date">Earned {{ formatDate(badge.earned_at) }}</div>
            </div>
          </div>

          <div v-if="availableBadges.length > 0" class="available-badges">
            <h4>🎯 Available Badges</h4>
            <div class="badges-grid">
              <div
                v-for="badge in availableBadges.filter(b => !b.earned)"
                :key="badge.id"
                class="badge-item"
              >
                <div class="badge-icon locked">🔒</div>
                <div class="badge-name">{{ badge.name }}</div>
                <div class="badge-requirement">Keep going to unlock!</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Recent Activity -->
      <section class="recent-activity-section">
        <div class="card">
          <h3>📝 Recent Activity</h3>
          <div v-if="recentActivitiesLoading" class="loading">
            Loading recent activities...
          </div>
          <div v-else-if="recentActivities.length === 0" class="empty-state">
            <p>No activities logged yet. Start tracking your carbon footprint!</p>
            <router-link to="/log" class="btn btn-primary">Log First Activity</router-link>
          </div>
          <div v-else class="activity-timeline">
            <div
              v-for="activity in recentActivities.slice(0, 10)"
              :key="activity.id"
              class="timeline-item"
            >
              <div class="timeline-dot"></div>
              <div class="timeline-content">
                <div class="activity-header">
                  <span class="activity-name">{{ activity.activity_name }}</span>
                  <span class="activity-date">{{ formatDate(activity.logged_on) }}</span>
                </div>
                <div class="activity-details">
                  {{ activity.amount }} {{ activity.unit }} • {{ activity.co2_emission }} kg CO₂
                </div>
              </div>
            </div>
          </div>
          <div v-if="recentActivities.length > 10" class="view-more">
            <router-link to="/log" class="btn btn-outline">View All Activities</router-link>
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

export default {
  name: 'Profile',
  setup() {
    const authStore = useAuthStore()
    const profileLoading = ref(false)
    const achievementsLoading = ref(false)
    const recentActivitiesLoading = ref(false)
    const profileError = ref(null)
    const profileSuccess = ref(null)
    const earnedBadges = ref([])
    const availableBadges = ref([])
    const recentActivities = ref([])
    const totalActivities = ref(0)
    const totalCO2Saved = ref(0)

    const userStats = computed(() => authStore.user || { streak_days: 0, total_badges: 0 })

    const profileForm = ref({
      name: '',
      email: '',
      role: '',
      joined_at: ''
    })

    const updateProfile = async () => {
      profileLoading.value = true
      profileError.value = null
      profileSuccess.value = null

      try {
        await axios.put(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/auth/profile`, {
          name: profileForm.value.name
        })
        
        profileSuccess.value = 'Profile updated successfully!'
        
        // Update user in store
        authStore.user.name = profileForm.value.name
        
        // Clear success message after 3 seconds
        setTimeout(() => {
          profileSuccess.value = null
        }, 3000)
        
      } catch (err) {
        profileError.value = err.response?.data?.error || 'Failed to update profile'
      } finally {
        profileLoading.value = false
      }
    }

    const fetchAchievements = async () => {
      achievementsLoading.value = true
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/dashboard/achievements`)
        earnedBadges.value = response.data.earned_badges
        availableBadges.value = response.data.available_badges
      } catch (err) {
        console.error('Failed to fetch achievements:', err)
      } finally {
        achievementsLoading.value = false
      }
    }

    const fetchRecentActivities = async () => {
      recentActivitiesLoading.value = true
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/activities/logs?limit=50`)
        recentActivities.value = response.data.logs || []
        
        // Calculate totals
        totalActivities.value = recentActivities.value.length
        totalCO2Saved.value = recentActivities.value.reduce((sum, activity) => sum + activity.co2_emission, 0).toFixed(2)
      } catch (err) {
        console.error('Failed to fetch recent activities:', err)
      } finally {
        recentActivitiesLoading.value = false
      }
    }

    const formatDate = (dateString) => {
      const date = new Date(dateString)
      return date.toLocaleDateString('en-US', { 
        month: 'short', 
        day: 'numeric',
        year: 'numeric'
      })
    }

    onMounted(async () => {
      // Initialize profile form
      if (authStore.user) {
        profileForm.value = {
          name: authStore.user.name,
          email: authStore.user.email,
          role: authStore.user.role,
          joined_at: authStore.user.joined_at
        }
      }

      await Promise.all([
        fetchAchievements(),
        fetchRecentActivities()
      ])
    })

    return {
      profileLoading,
      achievementsLoading,
      recentActivitiesLoading,
      profileError,
      profileSuccess,
      profileForm,
      earnedBadges,
      availableBadges,
      recentActivities,
      totalActivities,
      totalCO2Saved,
      userStats,
      updateProfile,
      formatDate
    }
  }
}
</script>

<style scoped>
.profile-header {
  text-align: center;
  margin-bottom: 1.25rem;
}

.profile-header h1 {
  font-size: 1.75rem;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.profile-header p {
  color: #6b7280;
  font-size: 0.9rem;
}

@media (min-width: 769px) {
  .profile-header { margin-bottom: 2rem; }
  .profile-header h1 { font-size: 2.5rem; }
  .profile-header p { font-size: 1.1rem; }
}

.profile-content {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.profile-top-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1.25rem;
}

@media (min-width: 769px) {
  .profile-content { gap: 2rem; }
  .profile-top-grid { grid-template-columns: repeat(2, 1fr); gap: 1.5rem; }
}

.profile-form {
  margin-top: 1rem;
}

.form-help {
  display: block;
  margin-top: 0.25rem;
  color: #6b7280;
  font-size: 0.875rem;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem;
  margin-top: 0.75rem;
}

.stat-item {
  text-align: center;
  padding: 1rem 0.5rem;
  background: #f9fafb;
  border-radius: 0.75rem;
  border: 1px solid #e5e7eb;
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

.achievements-section {
  margin-bottom: 2rem;
}

.badges-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem;
  margin-top: 0.75rem;
}

@media (min-width: 500px) {
  .badges-grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); }
}

.badge-item {
  text-align: center;
  padding: 1rem 0.75rem;
  border: 2px solid #e5e7eb;
  border-radius: 0.75rem;
  background: white;
  transition: all 0.2s;
}

.badge-item.earned {
  border-color: #10b981;
  background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
}

.badge-icon {
  font-size: 2.5rem;
  margin-bottom: 0.75rem;
}

.badge-icon.locked {
  opacity: 0.5;
}

.badge-name {
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.badge-date,
.badge-requirement {
  font-size: 0.875rem;
  color: #6b7280;
}

.available-badges {
  margin-top: 2rem;
  padding-top: 2rem;
  border-top: 1px solid #e5e7eb;
}

.available-badges h4 {
  color: #1f2937;
  margin-bottom: 1rem;
}

.activity-timeline {
  position: relative;
  padding-left: 2rem;
  margin-top: 1rem;
}

.activity-timeline::before {
  content: '';
  position: absolute;
  left: 0.5rem;
  top: 0;
  bottom: 0;
  width: 2px;
  background: #e5e7eb;
}

.timeline-item {
  position: relative;
  margin-bottom: 1.5rem;
}

.timeline-dot {
  position: absolute;
  left: -1.5rem;
  top: 0.25rem;
  width: 0.75rem;
  height: 0.75rem;
  background: #10b981;
  border-radius: 50%;
  border: 2px solid white;
  box-shadow: 0 0 0 2px #10b981;
}

.timeline-content {
  background: #f9fafb;
  padding: 1rem;
  border-radius: 0.5rem;
  border: 1px solid #e5e7eb;
}

.activity-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.5rem;
}

.activity-name {
  font-weight: 600;
  color: #1f2937;
}

.activity-date {
  font-size: 0.875rem;
  color: #6b7280;
}

.activity-details {
  font-size: 0.875rem;
  color: #6b7280;
}

.view-more {
  text-align: center;
  margin-top: 1.5rem;
}

@media (max-width: 768px) {
  .activity-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.2rem;
  }

  .timeline-item {
    margin-bottom: 1rem;
  }
}
</style>
