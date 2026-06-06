<template>
  <div class="home">
    <section class="hero">
      <div class="hero-content">
        <h1 class="hero-title">🌱 GreenStep</h1>
        <p class="hero-subtitle">Small daily steps. Measurable climate impact.</p>
        <p class="hero-description">
          Track your daily carbon footprint through transport, diet, energy choices, and recycling. 
          Get personalized tips, join challenges, and make a real difference for our planet.
        </p>
        <div class="hero-actions">
          <router-link v-if="!user" to="/register" class="btn btn-primary btn-large">
            Get Started
          </router-link>
          <router-link v-else to="/dashboard" class="btn btn-primary btn-large">
            Go to Dashboard
          </router-link>
          <router-link to="/tips" class="btn btn-outline btn-large">
            Browse Tips
          </router-link>
        </div>
      </div>
    </section>

    <section class="features">
      <h2 class="section-title">Why GreenStep?</h2>
      <div class="grid grid-cols-3">
        <div class="card feature-card">
          <div class="feature-icon">📊</div>
          <h3>Track Everything</h3>
          <p>Log your daily activities across transport, diet, energy, and recycling categories.</p>
        </div>
        <div class="card feature-card">
          <div class="feature-icon">🎯</div>
          <h3>Set Goals</h3>
          <p>Join community challenges and set personal reduction targets with progress tracking.</p>
        </div>
        <div class="card feature-card">
          <div class="feature-icon">🏆</div>
          <h3>Earn Badges</h3>
          <p>Build streaks and earn badges for consistent eco-friendly habits.</p>
        </div>
      </div>
    </section>

    <section class="how-it-works">
      <h2 class="section-title">How It Works</h2>
      <div class="steps">
        <div class="step">
          <div class="step-number">1</div>
          <div class="step-content">
            <h3>Sign Up</h3>
            <p>Create your free account and start tracking your environmental impact.</p>
          </div>
        </div>
        <div class="step">
          <div class="step-number">2</div>
          <div class="step-content">
            <h3>Log Activities</h3>
            <p>Record your daily transport, meals, energy usage, and recycling efforts.</p>
          </div>
        </div>
        <div class="step">
          <div class="step-number">3</div>
          <div class="step-content">
            <h3>Get Insights</h3>
            <p>View your carbon footprint trends and receive personalized eco-tips.</p>
          </div>
        </div>
        <div class="step">
          <div class="step-number">4</div>
          <div class="step-content">
            <h3>Make Impact</h3>
            <p>Join challenges, compete with friends, and reduce your environmental footprint.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="daily-tip" v-if="dailyTip">
      <div class="card">
        <h3>💡 Today's Eco Tip</h3>
        <h4>{{ dailyTip.title }}</h4>
        <p>{{ dailyTip.body }}</p>
        <router-link to="/tips" class="btn btn-outline">More Tips</router-link>
      </div>
    </section>

    <section class="stats">
      <h2 class="section-title">Join the Movement</h2>
      <div class="grid grid-cols-4">
        <div class="stat-card">
          <div class="stat-number">1,000+</div>
          <div class="stat-label">Active Users</div>
        </div>
        <div class="stat-card">
          <div class="stat-number">50+</div>
          <div class="stat-label">Eco Challenges</div>
        </div>
        <div class="stat-card">
          <div class="stat-number">200+</div>
          <div class="stat-label">Daily Tips</div>
        </div>
        <div class="stat-card">
          <div class="stat-number">10 tons</div>
          <div class="stat-label">CO₂ Saved</div>
        </div>
      </div>
    </section>
  </div>
</template>

<script>
import { computed, onMounted, ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import axios from 'axios'

export default {
  name: 'Home',
  setup() {
    const authStore = useAuthStore()
    const dailyTip = ref(null)

    const user = computed(() => authStore.user)

    const fetchDailyTip = async () => {
      try {
        const response = await axios.get(`${process.env.VUE_APP_API_URL || 'http://localhost:3000/api'}/tips/daily`)
        dailyTip.value = response.data.tip
      } catch (error) {
        console.error('Failed to fetch daily tip:', error)
      }
    }

    onMounted(() => {
      fetchDailyTip()
    })

    return {
      user,
      dailyTip
    }
  }
}
</script>

<style scoped>
.home {
  max-width: none;
  padding: 0;
}

/* ── Hero ── */
.hero {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  color: white;
  padding: 2.5rem 1.25rem 3rem;
  text-align: center;
}

.hero-content {
  max-width: 800px;
  margin: 0 auto;
}

.hero-title {
  font-size: 2.25rem;
  font-weight: 700;
  margin-bottom: 0.75rem;
}

.hero-subtitle {
  font-size: 1.1rem;
  margin-bottom: 1rem;
  opacity: 0.92;
}

.hero-description {
  font-size: 0.95rem;
  margin-bottom: 2rem;
  opacity: 0.85;
  line-height: 1.7;
}

.hero-actions {
  display: flex;
  gap: 0.875rem;
  justify-content: center;
  flex-wrap: wrap;
}

.btn-large {
  padding: 0.875rem 1.75rem;
  font-size: 1rem;
  min-height: 52px;
  width: 100%;
  max-width: 260px;
}

/* ── Features ── */
.features {
  padding: 2.5rem 1.25rem;
  background: white;
}

.section-title {
  text-align: center;
  font-size: 1.5rem;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 1.5rem;
}

.feature-card {
  text-align: center;
  padding: 1.25rem;
}

.feature-icon {
  font-size: 2rem;
  margin-bottom: 0.75rem;
}

.feature-card h3 {
  font-size: 1.1rem;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 0.5rem;
}

.feature-card p {
  color: #6b7280;
  line-height: 1.6;
  font-size: 0.9rem;
}

/* ── How it works ── */
.how-it-works {
  padding: 2.5rem 1.25rem;
  background: #f8fafb;
}

.steps {
  max-width: 700px;
  margin: 0 auto;
  display: grid;
  gap: 1.25rem;
}

.step {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
}

.step-number {
  width: 2.5rem;
  height: 2.5rem;
  background: #10b981;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 1rem;
  flex-shrink: 0;
}

.step-content h3 {
  font-size: 1.05rem;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.step-content p {
  color: #6b7280;
  line-height: 1.6;
  font-size: 0.9rem;
}

/* ── Daily tip ── */
.daily-tip {
  padding: 2.5rem 1.25rem;
  background: white;
}

.daily-tip .card {
  max-width: 560px;
  margin: 0 auto;
  text-align: center;
  padding: 1.5rem;
  border: 2px solid #10b981;
}

.daily-tip h3 {
  font-size: 1.1rem;
  color: #10b981;
  margin-bottom: 0.75rem;
}

.daily-tip h4 {
  font-size: 1rem;
  color: #1f2937;
  margin-bottom: 0.75rem;
}

.daily-tip p {
  color: #6b7280;
  line-height: 1.6;
  margin-bottom: 1.25rem;
  font-size: 0.9rem;
}

/* ── Stats ── */
.stats {
  padding: 2.5rem 1.25rem;
  background: #f8fafb;
}

.stat-card {
  text-align: center;
  padding: 1rem 0.5rem;
}

.stat-number {
  font-size: 1.75rem;
  font-weight: 700;
  color: #10b981;
  margin-bottom: 0.25rem;
}

.stat-label {
  font-size: 0.85rem;
  color: #6b7280;
  font-weight: 500;
}

/* ── Desktop upgrades ── */
@media (min-width: 769px) {
  .hero { padding: 5rem 2rem; }
  .hero-title { font-size: 3.5rem; }
  .hero-subtitle { font-size: 1.5rem; margin-bottom: 1.5rem; }
  .hero-description { font-size: 1.1rem; margin-bottom: 2.5rem; }
  .btn-large { width: auto; max-width: none; }

  .features, .how-it-works, .daily-tip, .stats { padding: 4rem 2rem; }
  .section-title { font-size: 2.25rem; margin-bottom: 2.5rem; }
  .feature-card { padding: 2rem; }
  .feature-icon { font-size: 3rem; }
  .feature-card h3 { font-size: 1.4rem; margin-bottom: 1rem; }
  .stat-number { font-size: 2.5rem; }
  .stat-label { font-size: 1rem; }
}
</style>
