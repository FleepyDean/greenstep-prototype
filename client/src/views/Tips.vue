<template>
  <div class="tips">
    <div class="tips-header">
      <h1>💡 Eco Tips</h1>
      <p>Discover ways to reduce your carbon footprint</p>
    </div>

    <!-- Daily Tip -->
    <section class="daily-tip-section" v-if="dailyTip">
      <div class="card daily-tip-card">
        <div class="tip-header">
          <h2>🌟 Today's Featured Tip</h2>
        </div>
        <div class="tip-content">
          <h3>{{ dailyTip.title }}</h3>
          <p>{{ dailyTip.body }}</p>
          <div class="tip-meta">
            <span class="tip-category">{{ dailyTip.category }}</span>
            <a v-if="dailyTip.source_url" :href="dailyTip.source_url" target="_blank" class="tip-source">
              Learn More →
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- Category Filter -->
    <section class="filter-section">
      <div class="card">
        <h3>Browse by Category</h3>
        <div class="category-filters">
          <button
            v-for="category in categories"
            :key="category.value"
            @click="selectedCategory = selectedCategory === category.value ? '' : category.value"
            :class="['category-btn', { active: selectedCategory === category.value }]"
          >
            {{ category.icon }} {{ category.label }}
          </button>
        </div>
      </div>
    </section>

    <!-- Tips List -->
    <section class="tips-list-section">
      <div class="card">
        <div class="section-header">
          <h3>All Tips</h3>
          <span class="tips-count">{{ filteredTips.length }} tips</span>
        </div>

        <div v-if="loading" class="loading">
          Loading tips...
        </div>

        <div v-else-if="filteredTips.length === 0" class="empty-state">
          <p>No tips found for this category.</p>
        </div>

        <div v-else class="tips-grid">
          <div
            v-for="tip in filteredTips"
            :key="tip.id"
            class="tip-card"
          >
            <div class="tip-category-badge">{{ tip.category }}</div>
            <h4>{{ tip.title }}</h4>
            <p>{{ tip.body }}</p>
            <div class="tip-footer">
              <span class="tip-date">{{ formatDate(tip.created_at) }}</span>
              <a v-if="tip.source_url" :href="tip.source_url" target="_blank" class="tip-link">
                Source →
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Tips Stats -->
    <section class="stats-section">
      <div class="card">
        <h3>🌱 Impact Statistics</h3>
        <div class="grid grid-cols-3">
          <div class="stat-item">
            <div class="stat-number">{{ totalTips }}</div>
            <div class="stat-label">Total Tips</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">{{ categories.length }}</div>
            <div class="stat-label">Categories</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">1M+</div>
            <div class="stat-label">Lives Impacted</div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script>
import { ref, onMounted, computed } from 'vue'
import axios from 'axios'

export default {
  name: 'Tips',
  setup() {
    const loading = ref(true)
    const tips = ref([])
    const dailyTip = ref(null)
    const selectedCategory = ref('')

    const categories = [
      { value: 'transport', label: 'Transport', icon: '🚗' },
      { value: 'diet', label: 'Diet', icon: '🍽️' },
      { value: 'energy', label: 'Energy', icon: '⚡' },
      { value: 'recycling', label: 'Recycling', icon: '♻️' },
      { value: 'general', label: 'General', icon: '🌱' }
    ]

    const filteredTips = computed(() => {
      if (!selectedCategory.value) return tips.value
      return tips.value.filter(tip => tip.category === selectedCategory.value)
    })

    const totalTips = computed(() => tips.value.length)

    const fetchTips = async () => {
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/tips`)
        tips.value = response.data.tips
      } catch (err) {
        console.error('Failed to fetch tips:', err)
      } finally {
        loading.value = false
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

    const formatDate = (dateString) => {
      const date = new Date(dateString)
      return date.toLocaleDateString('en-US', { 
        month: 'short', 
        day: 'numeric', 
        year: 'numeric' 
      })
    }

    onMounted(async () => {
      await Promise.all([
        fetchTips(),
        fetchDailyTip()
      ])
    })

    return {
      loading,
      tips,
      dailyTip,
      selectedCategory,
      categories,
      filteredTips,
      totalTips,
      formatDate
    }
  }
}
</script>

<style scoped>
.tips-header {
  text-align: center;
  margin-bottom: 1.25rem;
}

.tips-header h1 {
  font-size: 1.75rem;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.tips-header p {
  color: #6b7280;
  font-size: 0.9rem;
}

@media (min-width: 769px) {
  .tips-header { margin-bottom: 2rem; }
  .tips-header h1 { font-size: 2.5rem; }
  .tips-header p { font-size: 1.1rem; }
}

.daily-tip-section {
  margin-bottom: 2rem;
}

.daily-tip-card {
  border-left: 4px solid #10b981;
  background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
}

.tip-header {
  margin-bottom: 1rem;
}

.tip-header h2 {
  color: #10b981;
  font-size: 1.1rem;
}

.tip-content h3 {
  color: #1f2937;
  margin-bottom: 0.75rem;
  font-size: 1rem;
}

.tip-content p {
  color: #374151;
  line-height: 1.6;
  margin-bottom: 0.75rem;
  font-size: 0.95rem;
}

@media (min-width: 769px) {
  .tip-header h2 { font-size: 1.5rem; }
  .tip-content h3 { font-size: 1.3rem; margin-bottom: 1rem; }
  .tip-content p { font-size: 1.1rem; margin-bottom: 1rem; }
}

.tip-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.tip-category {
  background: #10b981;
  color: white;
  padding: 0.25rem 0.75rem;
  border-radius: 1rem;
  font-size: 0.875rem;
  font-weight: 500;
  text-transform: capitalize;
}

.tip-source {
  color: #10b981;
  text-decoration: none;
  font-weight: 500;
}

.tip-source:hover {
  text-decoration: underline;
}

.filter-section {
  margin-bottom: 2rem;
}

.filter-section h3 {
  color: #1f2937;
  margin-bottom: 1rem;
}

.category-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.category-btn {
  padding: 0.625rem 1rem;
  min-height: 44px;
  border: 1.5px solid #d1d5db;
  background: white;
  border-radius: 2rem;
  cursor: pointer;
  transition: all 0.15s;
  font-weight: 500;
  font-size: 0.875rem;
  color: #6b7280;
}

.category-btn:hover {
  border-color: #10b981;
  color: #10b981;
}

.category-btn.active {
  background: #10b981;
  border-color: #10b981;
  color: white;
}

.tips-list-section {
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

.tips-count {
  color: #6b7280;
  font-size: 0.875rem;
}

.tips-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
}

@media (min-width: 600px) {
  .tips-grid {
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.25rem;
  }
}

.tip-card {
  padding: 1.5rem;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  background: white;
  position: relative;
  transition: transform 0.2s, box-shadow 0.2s;
}

.tip-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.tip-category-badge {
  position: absolute;
  top: 1rem;
  right: 1rem;
  background: #f3f4f6;
  color: #6b7280;
  padding: 0.25rem 0.5rem;
  border-radius: 0.25rem;
  font-size: 0.75rem;
  font-weight: 500;
  text-transform: capitalize;
}

.tip-card h4 {
  color: #1f2937;
  margin-bottom: 0.75rem;
  margin-right: 4rem;
  font-weight: 600;
}

.tip-card p {
  color: #6b7280;
  line-height: 1.5;
  margin-bottom: 1rem;
  font-size: 0.95rem;
}

.tip-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.875rem;
}

.tip-date {
  color: #9ca3af;
}

.tip-link {
  color: #10b981;
  text-decoration: none;
  font-weight: 500;
}

.tip-link:hover {
  text-decoration: underline;
}

.stats-section {
  margin-bottom: 2rem;
}

.stats-section h3 {
  color: #1f2937;
  margin-bottom: 1.5rem;
}

.stat-item {
  text-align: center;
  padding: 1rem;
}

.stat-number {
  font-size: 2rem;
  font-weight: 700;
  color: #10b981;
  margin-bottom: 0.5rem;
}

.stat-label {
  color: #6b7280;
  font-weight: 500;
}

@media (max-width: 768px) {
  .category-filters {
    gap: 0.5rem;
  }

  .tip-meta {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
  }
}
</style>
