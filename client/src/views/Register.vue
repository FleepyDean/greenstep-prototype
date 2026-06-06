<template>
  <div class="register">
    <div class="register-container">
      <div class="register-card">
        <div class="register-header">
          <h1>Join GreenStep</h1>
          <p>Start tracking your carbon footprint today</p>
        </div>

        <form @submit.prevent="handleRegister" class="register-form">
          <div class="form-group">
            <label for="name" class="form-label">Full Name</label>
            <input
              id="name"
              v-model="form.name"
              type="text"
              class="form-input"
              placeholder="Enter your full name"
              required
            />
          </div>

          <div class="form-group">
            <label for="email" class="form-label">Email</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              class="form-input"
              placeholder="Enter your email"
              required
            />
          </div>

          <div class="form-group">
            <label for="password" class="form-label">Password</label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              class="form-input"
              placeholder="Create a password (min 6 characters)"
              required
              minlength="6"
            />
          </div>

          <div class="form-group">
            <label for="confirmPassword" class="form-label">Confirm Password</label>
            <input
              id="confirmPassword"
              v-model="form.confirmPassword"
              type="password"
              class="form-input"
              placeholder="Confirm your password"
              required
            />
            <div v-if="passwordMismatch" class="error">
              Passwords do not match
            </div>
          </div>

          <div v-if="error" class="error">
            {{ error }}
          </div>

          <button
            type="submit"
            class="btn btn-primary btn-full"
            :disabled="loading || passwordMismatch"
          >
            {{ loading ? 'Creating account...' : 'Create Account' }}
          </button>
        </form>

        <div class="register-footer">
          <p>
            Already have an account?
            <router-link to="/login" class="link">Sign in</router-link>
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

export default {
  name: 'Register',
  setup() {
    const router = useRouter()
    const authStore = useAuthStore()

    const form = ref({
      name: '',
      email: '',
      password: '',
      confirmPassword: ''
    })

    const loading = computed(() => authStore.loading)
    const error = computed(() => authStore.error)
    const passwordMismatch = computed(() => 
      form.value.password && form.value.confirmPassword && 
      form.value.password !== form.value.confirmPassword
    )

    const handleRegister = async () => {
      if (passwordMismatch.value) {
        return
      }

      authStore.clearError()
      const result = await authStore.register(form.value.name, form.value.email, form.value.password)
      
      if (result.success) {
        router.push('/dashboard')
      }
    }

    return {
      form,
      loading,
      error,
      passwordMismatch,
      handleRegister
    }
  }
}
</script>

<style scoped>
.register {
  min-height: calc(100vh - 200px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
}

.register-container {
  width: 100%;
  max-width: 400px;
}

.register-card {
  background: white;
  border-radius: 1rem;
  padding: 2.5rem;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
  border: 1px solid #e5e7eb;
}

.register-header {
  text-align: center;
  margin-bottom: 2rem;
}

.register-header h1 {
  font-size: 2rem;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 0.5rem;
}

.register-header p {
  color: #6b7280;
  font-size: 1rem;
}

.register-form {
  margin-bottom: 1.5rem;
}

.btn-full {
  width: 100%;
  justify-content: center;
  padding: 0.875rem;
  font-size: 1rem;
}

.register-footer {
  text-align: center;
  padding-top: 1.5rem;
  border-top: 1px solid #e5e7eb;
}

.register-footer p {
  color: #6b7280;
  font-size: 0.875rem;
}

.link {
  color: #10b981;
  text-decoration: none;
  font-weight: 500;
}

.link:hover {
  text-decoration: underline;
}

@media (max-width: 480px) {
  .register-card {
    padding: 2rem 1.5rem;
  }

  .register-header h1 {
    font-size: 1.75rem;
  }
}
</style>
