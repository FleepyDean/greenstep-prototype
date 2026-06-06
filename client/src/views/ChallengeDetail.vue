<template>
  <div class="challenge-detail">
    <div v-if="loading" class="loading">
      Loading challenge details...
    </div>

    <div v-else-if="error" class="error">
      {{ error }}
    </div>

    <div v-else-if="challenge" class="challenge-content">
      <!-- Challenge Header -->
      <section class="challenge-header-section">
        <div class="card">
          <div class="challenge-header">
            <div class="challenge-info">
              <h1>{{ challenge.name }}</h1>
              <p>{{ challenge.description }}</p>
              <div class="challenge-meta">
                <span class="challenge-status" :class="challenge.status">
                  {{ getStatusIcon(challenge.status) }} {{ challenge.status }}
                </span>
                <span class="challenge-dates">
                  📅 {{ formatDate(challenge.start_date) }} - {{ formatDate(challenge.end_date) }}
                </span>
                <span class="challenge-target">
                  🎯 Target: {{ challenge.target_co2_reduction }} kg CO₂ reduction
                </span>
              </div>
            </div>
            <div class="challenge-actions">
              <button
                v-if="!challenge.is_member && challenge.status === 'active'"
                @click="joinChallenge"
                class="btn btn-primary"
                :disabled="joining"
              >
                {{ joining ? 'Joining...' : 'Join Challenge' }}
              </button>
              <button
                v-if="challenge.is_member && challenge.status === 'active'"
                @click="leaveChallenge"
                class="btn btn-secondary"
                :disabled="leaving"
              >
                {{ leaving ? 'Leaving...' : 'Leave Challenge' }}
              </button>
              <span v-if="challenge.is_member" class="member-badge">
                ✅ You're a member
              </span>
            </div>
          </div>
        </div>
      </section>

      <!-- Progress Section -->
      <section class="progress-section" v-if="challenge.is_member">
        <div class="card">
          <h3>📊 Your Progress</h3>
          <div v-if="progressLoading" class="loading">
            Loading your progress...
          </div>
          <div v-else-if="progress" class="progress-content">
            <div class="progress-overview">
              <div class="progress-item">
                <div class="progress-label">Current Reduction</div>
                <div class="progress-value">{{ progress.current_reduction }} kg CO₂</div>
              </div>
              <div class="progress-item">
                <div class="progress-label">Target</div>
                <div class="progress-value">{{ progress.target_reduction }} kg CO₂</div>
              </div>
              <div class="progress-item">
                <div class="progress-label">Progress</div>
                <div class="progress-value">{{ progress.percentage_complete }}%</div>
              </div>
            </div>
            
            <div class="progress-bar-container">
              <div class="progress-bar">
                <div 
                  class="progress-fill" 
                  :class="{ 'target-met': progress.target_met }"
                  :style="{ width: Math.min(progress.percentage_complete, 100) + '%' }"
                ></div>
              </div>
              <div class="progress-status" :class="{ 'success': progress.target_met }">
                {{ progress.target_met ? '🎉 Target Achieved!' : 'Keep going!' }}
              </div>
            </div>

            <div class="progress-stats">
              <div class="stat">
                <span class="stat-label">Active Days:</span>
                <span class="stat-value">{{ progress.active_days }}</span>
              </div>
              <div class="stat">
                <span class="stat-label">Total Activities:</span>
                <span class="stat-value">{{ progress.total_activities }}</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Leaderboard -->
      <section class="leaderboard-section">
        <div class="card">
          <h3>🏆 Leaderboard</h3>
          <div v-if="leaderboardLoading" class="loading">
            Loading leaderboard...
          </div>
          <div v-else-if="leaderboard.length === 0" class="empty-state">
            <p>No participants yet. Be the first to join!</p>
          </div>
          <div v-else class="leaderboard-list">
            <div
              v-for="(participant, index) in leaderboard"
              :key="participant.id"
              class="leaderboard-item"
              :class="{ 'current-user': participant.id === currentUserId }"
            >
              <div class="rank">
                <span v-if="index === 0" class="rank-medal gold">🥇</span>
                <span v-else-if="index === 1" class="rank-medal silver">🥈</span>
                <span v-else-if="index === 2" class="rank-medal bronze">🥉</span>
                <span v-else class="rank-number">{{ index + 1 }}</span>
              </div>
              <div class="participant-info">
                <div class="participant-name">{{ participant.name }}</div>
                <div class="participant-stats">
                  {{ participant.total_co2_saved }} kg CO₂ • {{ participant.active_days }} days
                </div>
              </div>
              <div class="participant-score">
                {{ participant.total_co2_saved }} kg
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Members -->
      <section class="members-section">
        <div class="card">
          <h3>👥 Members ({{ challenge.members.length }})</h3>
          <div v-if="challenge.members.length === 0" class="empty-state">
            <p>No members yet. Join this challenge to get started!</p>
          </div>
          <div v-else class="members-grid">
            <div
              v-for="member in challenge.members"
              :key="member.id"
              class="member-item"
            >
              <div class="member-avatar">
                {{ member.name.charAt(0).toUpperCase() }}
              </div>
              <div class="member-info">
                <div class="member-name">{{ member.name }}</div>
                <div class="member-joined">Joined {{ formatDate(member.joined_at) }}</div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import axios from 'axios'

export default {
  name: 'ChallengeDetail',
  setup() {
    const route = useRoute()
    const router = useRouter()
    const authStore = useAuthStore()
    
    const loading = ref(true)
    const joining = ref(false)
    const leaving = ref(false)
    const progressLoading = ref(false)
    const leaderboardLoading = ref(false)
    const error = ref(null)
    const challenge = ref(null)
    const progress = ref(null)
    const leaderboard = ref([])

    const currentUserId = computed(() => authStore.user?.id)

    const fetchChallengeDetail = async () => {
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/challenges/${route.params.id}`)
        challenge.value = response.data.challenge
        leaderboard.value = response.data.leaderboard || []
      } catch (err) {
        error.value = 'Failed to load challenge details'
        console.error('Challenge detail error:', err)
      } finally {
        loading.value = false
      }
    }

    const fetchProgress = async () => {
      if (!challenge.value?.is_member) return
      
      progressLoading.value = true
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/challenges/${route.params.id}/progress`)
        progress.value = response.data
      } catch (err) {
        console.error('Progress error:', err)
      } finally {
        progressLoading.value = false
      }
    }

    const joinChallenge = async () => {
      joining.value = true
      try {
        await axios.post(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/challenges/${route.params.id}/join`)
        await fetchChallengeDetail()
        await fetchProgress()
      } catch (err) {
        console.error('Failed to join challenge:', err)
        alert('Failed to join challenge')
      } finally {
        joining.value = false
      }
    }

    const leaveChallenge = async () => {
      if (!confirm('Are you sure you want to leave this challenge?')) {
        return
      }

      leaving.value = true
      try {
        await axios.delete(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/challenges/${route.params.id}/leave`)
        await fetchChallengeDetail()
        progress.value = null
      } catch (err) {
        console.error('Failed to leave challenge:', err)
        alert('Failed to leave challenge')
      } finally {
        leaving.value = false
      }
    }

    const getStatusIcon = (status) => {
      const icons = {
        active: '🟢',
        upcoming: '🟡',
        completed: '🔵'
      }
      return icons[status] || '⚪'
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
      await fetchChallengeDetail()
      if (challenge.value?.is_member) {
        await fetchProgress()
      }
    })

    return {
      loading,
      joining,
      leaving,
      progressLoading,
      leaderboardLoading,
      error,
      challenge,
      progress,
      leaderboard,
      currentUserId,
      joinChallenge,
      leaveChallenge,
      getStatusIcon,
      formatDate
    }
  }
}
</script>

<style scoped>
.challenge-detail {
  max-width: none;
}

.challenge-header-section {
  margin-bottom: 2rem;
}

.challenge-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 2rem;
}

.challenge-info h1 {
  font-size: 2rem;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 0.75rem;
}

.challenge-info p {
  color: #6b7280;
  font-size: 1.1rem;
  line-height: 1.6;
  margin-bottom: 1rem;
}

.challenge-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
}

.challenge-status {
  padding: 0.25rem 0.75rem;
  border-radius: 1rem;
  font-size: 0.875rem;
  font-weight: 500;
}

.challenge-status.active {
  background: #dcfce7;
  color: #166534;
}

.challenge-status.upcoming {
  background: #fef3c7;
  color: #92400e;
}

.challenge-status.completed {
  background: #dbeafe;
  color: #1e40af;
}

.challenge-dates,
.challenge-target {
  color: #6b7280;
  font-size: 0.875rem;
}

.challenge-actions {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  align-items: flex-end;
}

.member-badge {
  background: #10b981;
  color: white;
  padding: 0.5rem 1rem;
  border-radius: 2rem;
  font-size: 0.875rem;
  font-weight: 500;
}

.progress-section {
  margin-bottom: 2rem;
}

.progress-content {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.progress-overview {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
}

.progress-item {
  text-align: center;
  padding: 1rem;
  background: #f9fafb;
  border-radius: 0.5rem;
}

.progress-label {
  color: #6b7280;
  font-size: 0.875rem;
  margin-bottom: 0.25rem;
}

.progress-value {
  color: #1f2937;
  font-size: 1.5rem;
  font-weight: 700;
}

.progress-bar-container {
  text-align: center;
}

.progress-bar {
  width: 100%;
  height: 1.5rem;
  background: #e5e7eb;
  border-radius: 0.75rem;
  overflow: hidden;
  margin-bottom: 0.75rem;
}

.progress-fill {
  height: 100%;
  background: #10b981;
  transition: width 0.3s ease;
}

.progress-fill.target-met {
  background: #059669;
}

.progress-status {
  font-weight: 600;
  color: #6b7280;
}

.progress-status.success {
  color: #10b981;
}

.progress-stats {
  display: flex;
  justify-content: center;
  gap: 2rem;
}

.stat {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.stat-label {
  color: #6b7280;
  font-size: 0.875rem;
}

.stat-value {
  color: #1f2937;
  font-weight: 600;
}

.leaderboard-section {
  margin-bottom: 2rem;
}

.leaderboard-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.leaderboard-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
  background: #f9fafb;
  border-radius: 0.5rem;
  border: 1px solid #e5e7eb;
}

.leaderboard-item.current-user {
  background: #ecfdf5;
  border-color: #10b981;
}

.rank {
  width: 3rem;
  text-align: center;
  font-weight: 700;
}

.rank-medal {
  font-size: 1.5rem;
}

.rank-number {
  color: #6b7280;
  font-size: 1.1rem;
}

.participant-info {
  flex: 1;
}

.participant-name {
  font-weight: 600;
  color: #1f2937;
}

.participant-stats {
  font-size: 0.875rem;
  color: #6b7280;
}

.participant-score {
  font-weight: 700;
  color: #10b981;
  font-size: 1.1rem;
}

.members-section {
  margin-bottom: 2rem;
}

.members-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 1rem;
}

.member-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem;
  background: #f9fafb;
  border-radius: 0.5rem;
}

.member-avatar {
  width: 2.5rem;
  height: 2.5rem;
  background: #10b981;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
}

.member-name {
  font-weight: 600;
  color: #1f2937;
}

.member-joined {
  font-size: 0.75rem;
  color: #6b7280;
}

@media (max-width: 768px) {
  .challenge-header {
    flex-direction: column;
    align-items: stretch;
  }

  .challenge-actions {
    align-items: stretch;
  }

  .progress-overview {
    grid-template-columns: 1fr;
  }

  .progress-stats {
    flex-direction: column;
    gap: 0.5rem;
  }

  .leaderboard-item {
    flex-wrap: wrap;
  }

  .members-grid {
    grid-template-columns: 1fr;
  }
}
</style>
