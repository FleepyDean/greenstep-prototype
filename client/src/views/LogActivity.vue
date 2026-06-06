<template>
  <div class="log-activity">
    <div class="log-header">
      <h1>📝 Log Your Activity</h1>
      <p>Track your daily carbon footprint</p>
    </div>

    <div class="log-content">
      <div class="log-grid">
        <!-- Activity Form -->
        <div class="card">
          <h3>Add New Activity</h3>
          <form @submit.prevent="handleLogActivity" class="activity-form">
            <div class="form-group">
              <label for="category" class="form-label">Category</label>
              <select
                id="category"
                v-model="selectedCategory"
                class="form-select"
                @change="filterActivityTypes"
                required
              >
                <option value="">Select a category</option>
                <option value="transport">🚗 Transport</option>
                <option value="diet">🍽️ Diet</option>
                <option value="energy">⚡ Energy</option>
                <option value="recycling">♻️ Recycling</option>
              </select>
            </div>

            <div class="form-group">
              <label for="activity_type" class="form-label">Activity Type</label>
              <select
                id="activity_type"
                v-model="form.activity_type_id"
                class="form-select"
                :disabled="!selectedCategory"
                required
              >
                <option value="">Select an activity</option>
                <option
                  v-for="type in filteredActivityTypes"
                  :key="type.id"
                  :value="type.id"
                >
                  {{ type.name }}
                </option>
              </select>
            </div>

            <div class="form-group">
              <label for="amount" class="form-label">
                Amount ({{ selectedActivityType?.unit || 'units' }})
              </label>
              <input
                id="amount"
                v-model.number="form.amount"
                type="number"
                step="0.1"
                min="0"
                class="form-input"
                placeholder="Enter amount"
                required
              />
              <small class="form-help">
                {{ getCO2Estimate() }}
              </small>
            </div>

            <div class="form-group">
              <label for="logged_on" class="form-label">Date</label>
              <input
                id="logged_on"
                v-model="form.logged_on"
                type="date"
                class="form-input"
                :max="today"
                required
              />
            </div>

            <div v-if="error" class="error">
              {{ error }}
            </div>

            <div v-if="success" class="success">
              {{ success }}
            </div>

            <button
              type="submit"
              class="btn btn-primary btn-full"
              :disabled="loading"
            >
              {{ loading ? 'Logging...' : 'Log Activity' }}
            </button>
          </form>
        </div>

        <!-- Today's Activities -->
        <div class="card">
          <div class="section-header">
            <h3>Today's Activities</h3>
            <button @click="refreshActivities" class="btn btn-sm btn-outline">Refresh</button>
          </div>

          <div v-if="todayLoading" class="loading">
            Loading today's activities...
          </div>

          <div v-else-if="todayActivities.length === 0" class="empty-state">
            <p>No activities logged today.</p>
            <p>Start tracking your carbon footprint!</p>
          </div>

          <div v-else class="activities-list">
            <div v-for="activity in todayActivities" :key="activity.id" class="activity-item">
              <div class="activity-info">
                <div class="activity-header">
                  <span class="activity-name">{{ activity.activity_name }}</span>
                  <span class="activity-category">{{ activity.category }}</span>
                </div>
                <div class="activity-details">
                  {{ activity.amount }} {{ activity.unit }} • 
                  <span class="co2-impact">{{ activity.co2_emission }} kg CO₂</span>
                </div>
              </div>
              <div class="activity-actions">
                <button @click="deleteActivity(activity.id)" class="btn btn-sm btn-danger">
                  Delete
                </button>
              </div>
            </div>
          </div>

          <div v-if="todayActivities.length > 0" class="today-summary">
            <div class="summary-item">
              <span class="summary-label">Today's Total:</span>
              <span class="summary-value">{{ todayTotal }} kg CO₂</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Activity Guidelines -->
      <div class="card guidelines-card">
        <h3>🌱 Activity Guidelines</h3>
        <div class="grid grid-cols-4">
          <div class="guideline">
            <h4>🚗 Transport</h4>
            <p>Log your daily travel distance in different transport modes. Walking and cycling have zero emissions!</p>
          </div>
          <div class="guideline">
            <h4>🍽️ Diet</h4>
            <p>Track your meals. Vegetarian options typically have lower carbon footprints than red meat.</p>
          </div>
          <div class="guideline">
            <h4>⚡ Energy</h4>
            <p>Record your electricity and energy consumption. Consider renewable energy sources.</p>
          </div>
          <div class="guideline">
            <h4>♻️ Recycling</h4>
            <p>Log your recycling efforts. Recycling materials saves significant CO₂ emissions.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, computed } from 'vue'
import axios from 'axios'

export default {
  name: 'LogActivity',
  setup() {
    const loading = ref(false)
    const todayLoading = ref(false)
    const error = ref(null)
    const success = ref(null)
    const activityTypes = ref([])
    const todayActivities = ref([])
    const selectedCategory = ref('')
    
    const form = ref({
      activity_type_id: '',
      amount: '',
      logged_on: new Date().toISOString().split('T')[0]
    })

    const today = computed(() => new Date().toISOString().split('T')[0])

    const filteredActivityTypes = computed(() => {
      if (!selectedCategory.value) return []
      return activityTypes.value.filter(type => type.category === selectedCategory.value)
    })

    const selectedActivityType = computed(() => {
      if (!form.value.activity_type_id) return null
      return activityTypes.value.find(type => type.id === form.value.activity_type_id)
    })

    const todayTotal = computed(() => {
      return todayActivities.value.reduce((sum, activity) => sum + activity.co2_emission, 0).toFixed(2)
    })

    const fetchActivityTypes = async () => {
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/activities/types`)
        activityTypes.value = response.data.types
      } catch (err) {
        error.value = 'Failed to load activity types'
        console.error('Activity types error:', err)
      }
    }

    const fetchTodayActivities = async () => {
      todayLoading.value = true
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/activities/today`)
        todayActivities.value = response.data.logs || []
      } catch (err) {
        console.error('Today activities error:', err)
      } finally {
        todayLoading.value = false
      }
    }

    const filterActivityTypes = () => {
      form.value.activity_type_id = ''
    }

    const getCO2Estimate = () => {
      if (!selectedActivityType.value || !form.value.amount) {
        return ''
      }
      const co2 = (form.value.amount * selectedActivityType.value.kg_co2_per_unit).toFixed(2)
      return `Estimated CO₂: ${co2} kg`
    }

    const handleLogActivity = async () => {
      loading.value = true
      error.value = null
      success.value = null

      try {
        const response = await axios.post(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/activities/log`, form.value)
        
        success.value = 'Activity logged successfully!'
        
        // Reset form
        form.value = {
          activity_type_id: '',
          amount: '',
          logged_on: new Date().toISOString().split('T')[0]
        }
        selectedCategory.value = ''
        
        // Refresh today's activities
        await fetchTodayActivities()
        
        // Clear success message after 3 seconds
        setTimeout(() => {
          success.value = null
        }, 3000)
        
      } catch (err) {
        error.value = err.response?.data?.error || 'Failed to log activity'
        console.error('Log activity error:', err)
      } finally {
        loading.value = false
      }
    }

    const deleteActivity = async (activityId) => {
      if (!confirm('Are you sure you want to delete this activity?')) {
        return
      }

      try {
        await axios.delete(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/activities/logs/${activityId}`)
        await fetchTodayActivities()
      } catch (err) {
        error.value = 'Failed to delete activity'
        console.error('Delete activity error:', err)
      }
    }

    const refreshActivities = () => {
      fetchTodayActivities()
    }

    onMounted(() => {
      fetchActivityTypes()
      fetchTodayActivities()
    })

    return {
      loading,
      todayLoading,
      error,
      success,
      activityTypes,
      todayActivities,
      selectedCategory,
      form,
      today,
      filteredActivityTypes,
      selectedActivityType,
      todayTotal,
      filterActivityTypes,
      getCO2Estimate,
      handleLogActivity,
      deleteActivity,
      refreshActivities
    }
  }
}
</script>

<style scoped>
.log-header {
  text-align: center;
  margin-bottom: 2rem;
}

.log-header h1 {
  font-size: 2.5rem;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 0.5rem;
}

.log-header p {
  color: #6b7280;
  font-size: 1.1rem;
}

.log-content {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.log-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1.25rem;
}

@media (min-width: 900px) {
  .log-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

.activity-form {
  margin-top: 1rem;
}

.form-help {
  display: block;
  margin-top: 0.25rem;
  color: #10b981;
  font-size: 0.875rem;
  font-weight: 500;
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

.empty-state {
  text-align: center;
  padding: 2rem;
  color: #6b7280;
}

.activities-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  max-height: 400px;
  overflow-y: auto;
}

.activity-item {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 1rem;
  background: #f9fafb;
  border-radius: 0.5rem;
  border: 1px solid #e5e7eb;
}

.activity-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.25rem;
}

.activity-name {
  font-weight: 600;
  color: #1f2937;
}

.activity-category {
  font-size: 0.75rem;
  padding: 0.125rem 0.5rem;
  background: #e5e7eb;
  border-radius: 0.25rem;
  color: #6b7280;
  text-transform: capitalize;
}

.activity-details {
  font-size: 0.875rem;
  color: #6b7280;
}

.co2-impact {
  font-weight: 600;
  color: #ef4444;
}

.activity-actions {
  display: flex;
  gap: 0.5rem;
}

.btn-danger {
  background: #ef4444;
  color: white;
}

.btn-danger:hover {
  background: #dc2626;
}

.today-summary {
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid #e5e7eb;
}

.summary-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-weight: 600;
}

.summary-label {
  color: #6b7280;
}

.summary-value {
  color: #ef4444;
  font-size: 1.1rem;
}

.guidelines-card {
  margin-top: 1rem;
}

.guidelines-card h3 {
  color: #1f2937;
  margin-bottom: 1.5rem;
}

.guideline {
  text-align: center;
  padding: 1rem;
}

.guideline h4 {
  color: #10b981;
  margin-bottom: 0.5rem;
  font-size: 1.1rem;
}

.guideline p {
  color: #6b7280;
  font-size: 0.875rem;
  line-height: 1.5;
}

@media (max-width: 768px) {
  .log-header h1 {
    font-size: 2rem;
  }

  .activity-item {
    flex-direction: column;
    gap: 0.5rem;
  }

  .activity-actions {
    align-self: flex-end;
  }
}
</style>
