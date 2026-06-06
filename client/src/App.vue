<template>
  <div id="app">
    <!-- Top Header -->
    <header class="app-header">
      <nav class="navbar">
        <div class="nav-container">
          <router-link to="/" class="nav-brand">🌱 GreenStep</router-link>

          <!-- Desktop nav links -->
          <div class="nav-menu desktop-only">
            <router-link to="/dashboard" class="nav-link">Dashboard</router-link>
            <router-link to="/log" class="nav-link">Log Activity</router-link>
            <router-link to="/challenges" class="nav-link">Challenges</router-link>
            <router-link to="/tips" class="nav-link">Tips</router-link>
            <router-link v-if="user" to="/profile" class="nav-link">Profile</router-link>
          </div>

          <div class="nav-right">
            <div class="nav-user desktop-only" v-if="user">
              <span class="user-name">{{ user.name }}</span>
              <button @click="logout" class="btn-logout">Logout</button>
            </div>
            <div class="nav-auth desktop-only" v-else>
              <router-link to="/login" class="btn-login">Login</router-link>
              <router-link to="/register" class="btn-register">Register</router-link>
            </div>

            <!-- Mobile: show user name or login link in header -->
            <div class="mobile-header-right mobile-only">
              <router-link v-if="!user" to="/login" class="btn-login-sm">Login</router-link>
              <router-link v-if="user" to="/profile" class="mobile-avatar" aria-label="Profile">
                {{ user.name?.charAt(0).toUpperCase() }}
              </router-link>
            </div>
          </div>
        </div>
      </nav>
    </header>

    <!-- Main content -->
    <main class="app-main" :class="{ 'has-bottom-nav': user }">
      <router-view />
    </main>

    <!-- Desktop footer (hidden on mobile) -->
    <footer class="app-footer desktop-only">
      <p>&copy; 2024 GreenStep. Small daily steps, measurable climate impact.</p>
    </footer>

    <!-- Mobile Bottom Tab Navigation (authenticated users only) -->
    <nav class="bottom-nav mobile-only" v-if="user" aria-label="Main navigation">
      <router-link to="/dashboard" class="bottom-tab" :class="{ active: $route.path === '/dashboard' }">
        <span class="tab-icon">📊</span>
        <span class="tab-label">Dashboard</span>
      </router-link>
      <router-link to="/log" class="bottom-tab" :class="{ active: $route.path === '/log' }">
        <span class="tab-icon tab-icon-log">＋</span>
        <span class="tab-label">Log</span>
      </router-link>
      <router-link to="/challenges" class="bottom-tab" :class="{ active: $route.path.startsWith('/challenges') }">
        <span class="tab-icon">🏆</span>
        <span class="tab-label">Challenges</span>
      </router-link>
      <router-link to="/tips" class="bottom-tab" :class="{ active: $route.path === '/tips' }">
        <span class="tab-icon">💡</span>
        <span class="tab-label">Tips</span>
      </router-link>
      <router-link to="/profile" class="bottom-tab" :class="{ active: $route.path === '/profile' }">
        <span class="tab-icon">👤</span>
        <span class="tab-label">Profile</span>
      </router-link>
    </nav>
  </div>
</template>

<script>
import { computed, onMounted } from 'vue'
import { useAuthStore } from './stores/auth'
import { useRouter } from 'vue-router'

export default {
  name: 'App',
  setup() {
    const authStore = useAuthStore()
    const router = useRouter()

    const user = computed(() => authStore.user)

    const logout = () => {
      authStore.logout()
      router.push('/login')
    }

    onMounted(() => {
      authStore.checkAuth()
    })

    return {
      user,
      logout
    }
  }
}
</script>

<style>
/* ─── Reset & Base ─────────────────────────────────────────── */
*, *::before, *::after {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  -webkit-tap-highlight-color: transparent;
}

html {
  scroll-behavior: smooth;
  -webkit-text-size-adjust: 100%;
}

body {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  line-height: 1.6;
  color: #1f2937;
  background-color: #f8fafb;
  /* Prevent horizontal scroll on mobile */
  overflow-x: hidden;
}

#app {
  min-height: 100vh;
  min-height: 100dvh; /* Dynamic viewport height (handles mobile browser chrome) */
  display: flex;
  flex-direction: column;
}

/* ─── Responsive visibility helpers ────────────────────────── */
.desktop-only { display: none; }
.mobile-only  { display: flex; }

@media (min-width: 769px) {
  .desktop-only { display: flex; }
  .mobile-only  { display: none; }
}

/* ─── Top Header ────────────────────────────────────────────── */
.app-header {
  background: white;
  border-bottom: 1px solid #e5e7eb;
  box-shadow: 0 1px 3px rgba(0,0,0,0.08);
  position: sticky;
  top: 0;
  z-index: 200;
  /* Safe area for notched phones */
  padding-top: env(safe-area-inset-top);
}

.nav-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0.75rem 1rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.nav-brand {
  font-size: 1.25rem;
  font-weight: 700;
  color: #10b981;
  text-decoration: none;
  white-space: nowrap;
  flex-shrink: 0;
}

.nav-right {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

/* Desktop nav */
.nav-menu {
  gap: 0.25rem;
  align-items: center;
  flex: 1;
  justify-content: center;
}

.nav-link {
  color: #6b7280;
  text-decoration: none;
  font-weight: 500;
  padding: 0.5rem 0.875rem;
  border-radius: 0.5rem;
  transition: color 0.15s, background 0.15s;
  white-space: nowrap;
  font-size: 0.9rem;
}

.nav-link:hover,
.nav-link.router-link-active {
  color: #10b981;
  background-color: #f0fdf4;
}

.nav-user {
  align-items: center;
  gap: 0.75rem;
}

.user-name {
  font-weight: 600;
  color: #374151;
  font-size: 0.9rem;
}

.nav-auth {
  align-items: center;
  gap: 0.75rem;
}

.btn-login, .btn-register, .btn-logout {
  padding: 0.5rem 1rem;
  border-radius: 0.5rem;
  font-weight: 500;
  font-size: 0.875rem;
  text-decoration: none;
  border: none;
  cursor: pointer;
  transition: all 0.15s;
  min-height: 40px;
  display: inline-flex;
  align-items: center;
}

.btn-login {
  color: #10b981;
  background: transparent;
  border: 1px solid #10b981;
}
.btn-login:hover { background: #10b981; color: white; }

.btn-register { background: #10b981; color: white; }
.btn-register:hover { background: #059669; }

.btn-logout { background: #fee2e2; color: #ef4444; }
.btn-logout:hover { background: #ef4444; color: white; }

/* Mobile header elements */
.mobile-header-right {
  align-items: center;
}

.mobile-avatar {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: #10b981;
  color: white;
  font-weight: 700;
  font-size: 1rem;
  display: flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  flex-shrink: 0;
}

.btn-login-sm {
  padding: 0.5rem 1rem;
  background: #10b981;
  color: white;
  border-radius: 2rem;
  font-weight: 600;
  font-size: 0.875rem;
  text-decoration: none;
  min-height: 38px;
  display: flex;
  align-items: center;
}

/* ─── Main Content ──────────────────────────────────────────── */
.app-main {
  flex: 1;
  max-width: 1200px;
  margin: 0 auto;
  padding: 1.25rem 1rem;
  width: 100%;
}

/* When bottom nav is visible, add padding so content isn't hidden */
@media (max-width: 768px) {
  .app-main.has-bottom-nav {
    padding-bottom: calc(72px + env(safe-area-inset-bottom));
  }
}

@media (min-width: 769px) {
  .app-main {
    padding: 2rem;
  }
}

/* ─── Desktop Footer ────────────────────────────────────────── */
.app-footer {
  background: #f3f4f6;
  border-top: 1px solid #e5e7eb;
  padding: 1.5rem;
  text-align: center;
  color: #6b7280;
  font-size: 0.875rem;
}

/* ─── Mobile Bottom Tab Navigation ─────────────────────────── */
.bottom-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  background: white;
  border-top: 1px solid #e5e7eb;
  box-shadow: 0 -2px 12px rgba(0,0,0,0.08);
  display: flex;
  justify-content: space-around;
  align-items: stretch;
  z-index: 200;
  /* Safe area for iPhone home bar */
  padding-bottom: env(safe-area-inset-bottom);
}

.bottom-tab {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 0.6rem 0.25rem 0.5rem;
  text-decoration: none;
  color: #9ca3af;
  transition: color 0.15s;
  min-height: 56px;
  gap: 0.2rem;
  position: relative;
}

.bottom-tab.active,
.bottom-tab.router-link-active {
  color: #10b981;
}

.bottom-tab.active::before,
.bottom-tab.router-link-active::before {
  content: '';
  position: absolute;
  top: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 24px;
  height: 3px;
  background: #10b981;
  border-radius: 0 0 3px 3px;
}

.tab-icon {
  font-size: 1.4rem;
  line-height: 1;
}

.tab-icon-log {
  width: 32px;
  height: 32px;
  background: #10b981;
  color: white;
  border-radius: 50%;
  font-size: 1.4rem;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 300;
  margin-top: -4px;
}

.bottom-tab.active .tab-icon-log,
.bottom-tab.router-link-active .tab-icon-log {
  background: #059669;
}

.tab-label {
  font-size: 0.65rem;
  font-weight: 500;
  line-height: 1;
}

/* ─── Global Utility Classes ────────────────────────────────── */
.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 1rem;
}

.card {
  background: white;
  border-radius: 0.75rem;
  padding: 1.25rem;
  box-shadow: 0 1px 3px rgba(0,0,0,0.08);
  border: 1px solid #e5e7eb;
}

@media (min-width: 769px) {
  .card { padding: 1.5rem; }
}

/* Buttons — minimum 48px touch target on mobile */
.btn {
  padding: 0.75rem 1.25rem;
  min-height: 48px;
  border-radius: 0.5rem;
  font-weight: 500;
  font-size: 0.9375rem;
  border: none;
  cursor: pointer;
  transition: all 0.15s;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  -webkit-user-select: none;
  user-select: none;
}

.btn:active { transform: scale(0.97); }

.btn-primary { background: #10b981; color: white; }
.btn-primary:hover { background: #059669; }

.btn-secondary { background: #6b7280; color: white; }
.btn-secondary:hover { background: #4b5563; }

.btn-outline {
  background: transparent;
  border: 1.5px solid #d1d5db;
  color: #374151;
}
.btn-outline:hover { background: #f9fafb; border-color: #9ca3af; }

.btn-sm {
  padding: 0.5rem 1rem;
  min-height: 40px;
  font-size: 0.875rem;
}

/* Forms — 16px minimum to prevent iOS auto-zoom */
.form-group { margin-bottom: 1.25rem; }

.form-label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 500;
  font-size: 0.9rem;
  color: #374151;
}

.form-input,
.form-select,
textarea.form-input {
  width: 100%;
  padding: 0.875rem 1rem;
  border: 1.5px solid #d1d5db;
  border-radius: 0.625rem;
  font-size: 1rem; /* ≥16px prevents iOS zoom */
  font-family: inherit;
  color: #1f2937;
  background: white;
  transition: border-color 0.15s, box-shadow 0.15s;
  -webkit-appearance: none;
  appearance: none;
  min-height: 52px;
}

.form-input:focus,
.form-select:focus {
  outline: none;
  border-color: #10b981;
  box-shadow: 0 0 0 3px rgba(16,185,129,0.12);
}

/* Feedback messages */
.error {
  color: #ef4444;
  font-size: 0.875rem;
  margin-top: 0.375rem;
  padding: 0.625rem 0.875rem;
  background: #fef2f2;
  border-radius: 0.5rem;
  border-left: 3px solid #ef4444;
}

.success {
  color: #059669;
  font-size: 0.875rem;
  margin-top: 0.375rem;
  padding: 0.625rem 0.875rem;
  background: #f0fdf4;
  border-radius: 0.5rem;
  border-left: 3px solid #10b981;
}

.loading {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 3rem 1rem;
  color: #6b7280;
  font-size: 0.95rem;
}

/* Grid — mobile-first */
.grid {
  display: grid;
  gap: 1rem;
}

/* Mobile: 1 column by default */
.grid-cols-1 { grid-template-columns: 1fr; }
.grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
.grid-cols-3 { grid-template-columns: repeat(2, 1fr); } /* 2-col on mobile */
.grid-cols-4 { grid-template-columns: repeat(2, 1fr); } /* 2-col on mobile */

/* Tablet/Desktop upgrades */
@media (min-width: 600px) {
  .grid { gap: 1.25rem; }
  .grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
}

@media (min-width: 769px) {
  .grid { gap: 1.5rem; }
  .grid-cols-4 { grid-template-columns: repeat(4, 1fr); }
}

/* Spacing utilities */
.text-center { text-align: center; }
.text-left   { text-align: left; }
.text-right  { text-align: right; }

.mb-2 { margin-bottom: 0.5rem; }
.mb-4 { margin-bottom: 1rem; }
.mb-6 { margin-bottom: 1.5rem; }
.mb-8 { margin-bottom: 2rem; }

.mt-2 { margin-top: 0.5rem; }
.mt-4 { margin-top: 1rem; }
.mt-6 { margin-top: 1.5rem; }
.mt-8 { margin-top: 2rem; }

.p-2 { padding: 0.5rem; }
.p-4 { padding: 1rem; }
.p-6 { padding: 1.5rem; }
.p-8 { padding: 2rem; }

/* Empty state */
.empty-state {
  text-align: center;
  padding: 3rem 1rem;
  color: #6b7280;
}

.empty-state p { margin-bottom: 1rem; }
</style>
