<template>
  <div class="challenges">
    <div class="challenges-header">
      <h1>🏆 Eco Challenges</h1>
      <p>Join community challenges and reduce your carbon footprint together</p>
    </div>

    <!-- Challenge Status Tabs -->
    <section class="tabs-section">
      <div class="tabs">
        <button
          v-for="tab in tabs"
          :key="tab.value"
          @click="activeTab = tab.value"
          :class="['tab-btn', { active: activeTab === tab.value }]"
        >
          {{ tab.label }}
        </button>
      </div>
    </section>

    <!-- Challenges List -->
    <section class="challenges-list-section">
      <div v-if="loading" class="loading">
        Loading challenges...
      </div>

      <div v-else-if="filteredChallenges.length === 0" class="empty-state">
        <div class="empty-icon">🌱</div>
        <h3>No {{ activeTab }} challenges</h3>
        <p>{{ getEmptyMessage() }}</p>
        <button v-if="activeTab === 'upcoming'" @click="activeTab = 'active'" class="btn btn-primary">
          View Active Challenges
        </button>
      </div>

      <div v-else class="challenges-grid">
        <div
          v-for="challenge in filteredChallenges"
          :key="challenge.id"
          class="challenge-card"
        >
          <div class="challenge-header">
            <div class="challenge-status" :class="challenge.status">
              {{ getStatusIcon(challenge.status) }} {{ challenge.status }}
            </div>
            <div class="challenge-members">
              👥 {{ challenge.member_count }} members
            </div>
          </div>

          <h3>{{ challenge.name }}</h3>
          <p>{{ challenge.description }}</p>

          <div class="challenge-details">
            <div class="detail-item">
              <span class="detail-label">Target:</span>
              <span class="detail-value">{{ challenge.target_co2_reduction }} kg CO₂</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">Duration:</span>
              <span class="detail-value">{{ getDuration(challenge.start_date, challenge.end_date) }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">Dates:</span>
              <span class="detail-value">{{ formatDate(challenge.start_date) }} - {{ formatDate(challenge.end_date) }}</span>
            </div>
          </div>

          <div class="challenge-actions">
            <router-link :to="'/challenges/' + challenge.id" class="btn btn-outline">
              View Details
            </router-link>
            <button
              v-if="!challenge.is_member && challenge.status === 'active'"
              @click="joinChallenge(challenge.id)"
              class="btn btn-primary"
              :disabled="joining"
            >
              {{ joining ? 'Joining...' : 'Join Challenge' }}
            </button>
            <button
              v-if="challenge.is_member && challenge.status === 'active'"
              @click="leaveChallenge(challenge.id)"
              class="btn btn-secondary"
              :disabled="leaving"
            >
              {{ leaving ? 'Leaving...' : 'Leave Challenge' }}
            </button>
            <span v-if="challenge.is_member" class="member-badge">
              ✅ Joined
            </span>
          </div>
        </div>
      </div>
    </section>

    <!-- Create Challenge (Admin only) -->
    <section class="create-section" v-if="isAdmin">
      <div class="card">
        <h3>🎯 Create New Challenge</h3>
        <form @submit.prevent="createChallenge" class="create-form">
          <div class="form-group">
            <label for="name" class="form-label">Challenge Name</label>
            <input
              id="name"
              v-model="createForm.name"
              type="text"
              class="form-input"
              placeholder="Enter challenge name"
              required
            />
          </div>

          <div class="form-group">
            <label for="description" class="form-label">Description</label>
            <textarea
              id="description"
              v-model="createForm.description"
              class="form-input"
              placeholder="Describe the challenge"
              rows="3"
              required
            ></textarea>
          </div>

          <div class="create-dates-grid">
            <div class="form-group">
              <label for="start_date" class="form-label">Start Date</label>
              <input
                id="start_date"
                v-model="createForm.start_date"
                type="date"
                class="form-input"
                required
              />
            </div>

            <div class="form-group">
              <label for="end_date" class="form-label">End Date</label>
              <input
                id="end_date"
                v-model="createForm.end_date"
                type="date"
                class="form-input"
                :min="createForm.start_date"
                required
              />
            </div>

            <div class="form-group">
              <label for="target_co2_reduction" class="form-label">Target CO₂ Reduction (kg)</label>
              <input
                id="target_co2_reduction"
                v-model.number="createForm.target_co2_reduction"
                type="number"
                step="0.1"
                min="0"
                class="form-input"
                placeholder="0.0"
                required
              />
            </div>
          </div>

          <div v-if="createError" class="error">
            {{ createError }}
          </div>

          <div v-if="createSuccess" class="success">
            {{ createSuccess }}
          </div>

          <button
            type="submit"
            class="btn btn-primary"
            :disabled="creating"
          >
            {{ creating ? 'Creating...' : 'Create Challenge' }}
          </button>
        </form>
      </div>
    </section>
  </div>
</template>

<script>
import { ref, onMounted, computed } from 'vue'
import { useAuthStore } from '../stores/auth'
import axios from 'axios'

export default {
  name: 'Challenges',
  setup() {
    const authStore = useAuthStore()
    const loading = ref(true)
    const joining = ref(false)
    const leaving = ref(false)
    const creating = ref(false)
    const challenges = ref([])
    const activeTab = ref('active')
    const createError = ref(null)
    const createSuccess = ref(null)

    const isAdmin = computed(() => authStore.isAdmin)

    const tabs = [
      { value: 'active', label: 'Active Challenges' },
      { value: 'upcoming', label: 'Upcoming' },
      { value: 'completed', label: 'Completed' }
    ]

    const filteredChallenges = computed(() => {
      return challenges.value.filter(challenge => challenge.status === activeTab.value)
    })

    const createForm = ref({
      name: '',
      description: '',
      start_date: '',
      end_date: '',
      target_co2_reduction: ''
    })

    const fetchChallenges = async () => {
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/challenges`)
        challenges.value = response.data.challenges
      } catch (err) {
        console.error('Failed to fetch challenges:', err)
      } finally {
        loading.value = false
      }
    }

    const joinChallenge = async (challengeId) => {
      joining.value = true
      try {
        await axios.post(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/challenges/${challengeId}/join`)
        await fetchChallenges()
      } catch (err) {
        console.error('Failed to join challenge:', err)
        alert('Failed to join challenge')
      } finally {
        joining.value = false
      }
    }

    const leaveChallenge = async (challengeId) => {
      if (!confirm('Are you sure you want to leave this challenge?')) {
        return
      }

      leaving.value = true
      try {
        await axios.delete(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/challenges/${challengeId}/leave`)
        await fetchChallenges()
      } catch (err) {
        console.error('Failed to leave challenge:', err)
        alert('Failed to leave challenge')
      } finally {
        leaving.value = false
      }
    }

    const createChallenge = async () => {
      creating.value = true
      createError.value = null
      createSuccess.value = null

      try {
        await axios.post(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/challenges`, createForm.value)
        
        createSuccess.value = 'Challenge created successfully!'
        
        // Reset form
        createForm.value = {
          name: '',
          description: '',
          start_date: '',
          end_date: '',
          target_co2_reduction: ''
        }
        
        // Refresh challenges
        await fetchChallenges()
        
        // Clear success message after 3 seconds
        setTimeout(() => {
          createSuccess.value = null
        }, 3000)
        
      } catch (err) {
        createError.value = err.response?.data?.error || 'Failed to create challenge'
      } finally {
        creating.value = false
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

    const getDuration = (startDate, endDate) => {
      const start = new Date(startDate)
      const end = new Date(endDate)
      const days = Math.ceil((end - start) / (1000 * 60 * 60 * 24))
      return `${days} days`
    }

    const formatDate = (dateString) => {
      const date = new Date(dateString)
      return date.toLocaleDateString('en-US', { 
        month: 'short', 
        day: 'numeric',
        year: 'numeric'
      })
    }

    const getEmptyMessage = () => {
      const messages = {
        active: 'No active challenges at the moment. Check back soon!',
        upcoming: 'No upcoming challenges. Join an active challenge in the meantime!',
        completed: 'No completed challenges yet. Complete your first challenge to see it here!'
      }
      return messages[activeTab.value] || 'No challenges found.'
    }

    onMounted(() => {
      fetchChallenges()
    })

    return {
      loading,
      joining,
      leaving,
      creating,
      challenges,
      activeTab,
      filteredChallenges,
      isAdmin,
      tabs,
      createForm,
      createError,
      createSuccess,
      joinChallenge,
      leaveChallenge,
      createChallenge,
      getStatusIcon,
      getDuration,
      formatDate,
      getEmptyMessage
    }
  }
}
</script>

<style scoped>
.challenges-header {
  text-align: center;
  margin-bottom: 1.25rem;
}

.challenges-header h1 {
  font-size: 1.75rem;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.challenges-header p {
  color: #6b7280;
  font-size: 0.9rem;
}

@media (min-width: 769px) {
  .challenges-header { margin-bottom: 2rem; }
  .challenges-header h1 { font-size: 2.5rem; }
  .challenges-header p { font-size: 1.1rem; }
}

.tabs-section {
  margin-bottom: 1.25rem;
}

.tabs {
  display: flex;
  justify-content: center;
  gap: 0.25rem;
  background: #f3f4f6;
  padding: 0.25rem;
  border-radius: 0.75rem;
}

.tab-btn {
  flex: 1;
  padding: 0.625rem 0.75rem;
  min-height: 44px;
  border: none;
  background: transparent;
  border-radius: 0.5rem;
  cursor: pointer;
  font-weight: 500;
  font-size: 0.875rem;
  color: #6b7280;
  transition: all 0.15s;
  white-space: nowrap;
}

.tab-btn:hover {
  color: #374151;
}

.tab-btn.active {
  background: white;
  color: #10b981;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.empty-state {
  text-align: center;
  padding: 4rem 2rem;
}

.empty-icon {
  font-size: 4rem;
  margin-bottom: 1rem;
}

.empty-state h3 {
  color: #1f2937;
  margin-bottom: 0.5rem;
}

.empty-state p {
  color: #6b7280;
  margin-bottom: 1.5rem;
}

.challenges-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
}

@media (min-width: 700px) {
  .challenges-grid {
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1.25rem;
  }
}

.challenge-card {
  padding: 1.5rem;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  background: white;
  transition: transform 0.2s, box-shadow 0.2s;
}

.challenge-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.challenge-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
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

.challenge-members {
  color: #6b7280;
  font-size: 0.875rem;
}

.challenge-card h3 {
  color: #1f2937;
  margin-bottom: 0.75rem;
  font-weight: 600;
}

.challenge-card p {
  color: #6b7280;
  line-height: 1.5;
  margin-bottom: 1rem;
}

.challenge-details {
  margin-bottom: 1.5rem;
}

.detail-item {
  display: flex;
  justify-content: space-between;
  margin-bottom: 0.5rem;
  font-size: 0.875rem;
}

.detail-label {
  color: #6b7280;
}

.detail-value {
  color: #1f2937;
  font-weight: 500;
}

.challenge-actions {
  display: flex;
  gap: 0.75rem;
  align-items: center;
  flex-wrap: wrap;
}

.member-badge {
  background: #10b981;
  color: white;
  padding: 0.25rem 0.75rem;
  border-radius: 1rem;
  font-size: 0.875rem;
  font-weight: 500;
}

.create-section {
  margin-top: 3rem;
}

.create-section h3 {
  color: #1f2937;
  margin-bottom: 1.5rem;
}

.create-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.create-dates-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0;
}

@media (min-width: 600px) {
  .create-dates-grid {
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
  }
}

@media (max-width: 768px) {
  .challenge-actions {
    flex-direction: column;
    align-items: stretch;
  }

  .challenge-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }

  .challenge-card {
    padding: 1rem;
  }
}
</style>
