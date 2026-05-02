<template>
  <div class="app-shell">
    <!-- Background grid decoration -->
    <div class="bg-grid" aria-hidden="true"></div>

    <header class="site-header">
      <div class="header-inner">
        <div class="logo">
          <span class="logo-icon">◎</span>
          <span class="logo-text">UptimeWatch</span>
        </div>
        <div class="header-meta">
          <span class="pulse-dot" :class="{ active: clients.length > 0 }"></span>
          <span class="meta-text">{{ clients.length }} clients monitored</span>
        </div>
      </div>
    </header>

    <main class="main-content">
      <div class="card">
        <!-- Title -->
        <div class="card-header">
          <h1 class="card-title">Website Monitor</h1>
          <p class="card-subtitle">Select a client to view their monitored websites.</p>
        </div>

        <!-- Client selector -->
        <div class="field-group">
          <label for="client-select" class="field-label">Client Email</label>
          <div class="select-wrapper">
            <select
              id="client-select"
              v-model="selectedClientId"
              @change="onClientChange"
              class="select-input"
              :disabled="loadingClients"
            >
              <option value="" disabled>
                {{ loadingClients ? 'Loading clients…' : '— Select a client —' }}
              </option>
              <option
                v-for="client in clients"
                :key="client.id"
                :value="client.id"
              >
                {{ client.email }}
              </option>
            </select>
            <span class="select-arrow">▾</span>
          </div>
          <p v-if="clientsError" class="error-msg">{{ clientsError }}</p>
        </div>

        <!-- Websites list -->
        <transition name="fade-slide">
          <div v-if="selectedClientId" class="websites-section">
            <div v-if="loadingWebsites" class="loading-row">
              <span class="spinner"></span> Loading websites…
            </div>

            <div v-else-if="websitesError" class="error-msg">{{ websitesError }}</div>

            <div v-else-if="websites.length === 0" class="empty-msg">
              No websites configured for this client.
            </div>

            <ul v-else class="website-list">
              <li
                v-for="site in websites"
                :key="site.id"
                class="website-item"
              >
                <span class="status-dot" :class="site.is_up ? 'up' : 'down'" :title="site.is_up ? 'Up' : 'Down'"></span>
                <a
                  href="#"
                  class="website-link"
                  @click.prevent="openDialog(site)"
                >
                  {{ site.url }}
                </a>
                <span class="status-badge" :class="site.is_up ? 'badge-up' : 'badge-down'">
                  {{ site.is_up ? 'UP' : 'DOWN' }}
                </span>
              </li>
            </ul>
          </div>
        </transition>
      </div>
    </main>

    <!-- Confirmation Dialog -->
    <transition name="dialog-fade">
      <div
        v-if="dialog.visible"
        class="dialog-backdrop"
        @click.self="cancelDialog"
        role="dialog"
        aria-modal="true"
        :aria-label="`Confirm visit to ${dialog.website?.url}`"
      >
        <div class="dialog-box">
          <div class="dialog-icon">🔗</div>
          <p class="dialog-body">
            You are about to visit
            <strong class="dialog-url">{{ dialog.website?.url }}</strong>.
            Do you want to continue?
          </p>
          <div class="dialog-actions">
            <button class="btn btn-secondary" @click="cancelDialog">Cancel</button>
            <button class="btn btn-primary" @click="confirmDialog">Continue</button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'

// ── State ──────────────────────────────────────────────────────────────────
const clients        = ref([])
const loadingClients = ref(false)
const clientsError   = ref(null)

const selectedClientId = ref('')
const websites         = ref([])
const loadingWebsites  = ref(false)
const websitesError    = ref(null)

const dialog = ref({ visible: false, website: null })

// ── Lifecycle ──────────────────────────────────────────────────────────────
onMounted(fetchClients)

// ── Methods ────────────────────────────────────────────────────────────────
async function fetchClients() {
  loadingClients.value = true
  clientsError.value   = null
  try {
    const { data } = await axios.get('/api/clients')
    clients.value = data
  } catch {
    clientsError.value = 'Failed to load clients. Please refresh the page.'
  } finally {
    loadingClients.value = false
  }
}

async function onClientChange() {
  if (!selectedClientId.value) return
  websites.value      = []
  websitesError.value = null
  loadingWebsites.value = true
  try {
    const { data } = await axios.get(`/api/clients/${selectedClientId.value}/websites`)
    websites.value = data
  } catch {
    websitesError.value = 'Failed to load websites for this client.'
  } finally {
    loadingWebsites.value = false
  }
}

function openDialog(site) {
  dialog.value = { visible: true, website: site }
}

function cancelDialog() {
  dialog.value = { visible: false, website: null }
}

function confirmDialog() {
  if (dialog.value.website) {
    window.open(dialog.value.website.url, '_blank', 'noopener,noreferrer')
  }
  cancelDialog()
}
</script>

<style>
/* ── Reset & base ─────────────────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg:          #0d0f14;
  --surface:     #161b27;
  --border:      #252d3d;
  --accent:      #3b82f6;
  --accent-glow: rgba(59,130,246,.25);
  --green:       #22c55e;
  --red:         #ef4444;
  --text-1:      #f1f5f9;
  --text-2:      #94a3b8;
  --text-3:      #475569;
  --font-mono:   'Space Mono', monospace;
  --font-sans:   'DM Sans', sans-serif;
  --radius:      12px;
  --shadow:      0 8px 40px rgba(0,0,0,.5);
  --transition:  .18s ease;
}

body {
  font-family: var(--font-sans);
  background: var(--bg);
  color: var(--text-1);
  min-height: 100vh;
  -webkit-font-smoothing: antialiased;
}

/* ── Background grid ─────────────────────────────────────────────────────── */
.bg-grid {
  position: fixed;
  inset: 0;
  background-image:
    linear-gradient(rgba(59,130,246,.04) 1px, transparent 1px),
    linear-gradient(90deg, rgba(59,130,246,.04) 1px, transparent 1px);
  background-size: 40px 40px;
  pointer-events: none;
  z-index: 0;
}

/* ── App shell ───────────────────────────────────────────────────────────── */
.app-shell {
  position: relative;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  z-index: 1;
}

/* ── Header ──────────────────────────────────────────────────────────────── */
.site-header {
  border-bottom: 1px solid var(--border);
  backdrop-filter: blur(12px);
  background: rgba(13,15,20,.8);
  position: sticky;
  top: 0;
  z-index: 10;
}
.header-inner {
  max-width: 760px;
  margin: 0 auto;
  padding: 16px 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.logo {
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: var(--font-mono);
  font-size: 15px;
  font-weight: 700;
  color: var(--text-1);
  letter-spacing: -.02em;
}
.logo-icon { color: var(--accent); font-size: 20px; }
.header-meta {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: var(--text-2);
}
.pulse-dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  background: var(--text-3);
  transition: background var(--transition);
}
.pulse-dot.active {
  background: var(--green);
  box-shadow: 0 0 0 3px rgba(34,197,94,.2);
  animation: pulse 2s infinite;
}
@keyframes pulse {
  0%, 100% { box-shadow: 0 0 0 3px rgba(34,197,94,.2); }
  50%       { box-shadow: 0 0 0 6px rgba(34,197,94,.0); }
}

/* ── Main ────────────────────────────────────────────────────────────────── */
.main-content {
  flex: 1;
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 48px 24px 80px;
}

/* ── Card ────────────────────────────────────────────────────────────────── */
.card {
  width: 100%;
  max-width: 640px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  overflow: hidden;
}
.card-header {
  padding: 32px 32px 0;
  border-bottom: 1px solid var(--border);
  padding-bottom: 24px;
}
.card-title {
  font-family: var(--font-mono);
  font-size: 22px;
  font-weight: 700;
  color: var(--text-1);
  letter-spacing: -.03em;
}
.card-subtitle {
  margin-top: 6px;
  font-size: 14px;
  color: var(--text-2);
}

/* ── Field ───────────────────────────────────────────────────────────────── */
.field-group { padding: 28px 32px 24px; }
.field-label {
  display: block;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: var(--text-2);
  margin-bottom: 10px;
}
.select-wrapper { position: relative; }
.select-input {
  width: 100%;
  appearance: none;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text-1);
  font-family: var(--font-sans);
  font-size: 15px;
  padding: 12px 40px 12px 14px;
  cursor: pointer;
  transition: border-color var(--transition), box-shadow var(--transition);
  outline: none;
}
.select-input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px var(--accent-glow);
}
.select-input:disabled { opacity: .5; cursor: not-allowed; }
.select-arrow {
  position: absolute;
  right: 14px; top: 50%;
  transform: translateY(-50%);
  pointer-events: none;
  color: var(--text-3);
  font-size: 12px;
}

/* ── Websites section ────────────────────────────────────────────────────── */
.websites-section {
  border-top: 1px solid var(--border);
  padding: 24px 32px 32px;
}
.website-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.website-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border-radius: 8px;
  border: 1px solid transparent;
  transition: background var(--transition), border-color var(--transition);
}
.website-item:hover {
  background: rgba(255,255,255,.03);
  border-color: var(--border);
}
.status-dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}
.status-dot.up   { background: var(--green); box-shadow: 0 0 6px rgba(34,197,94,.5); }
.status-dot.down { background: var(--red);   box-shadow: 0 0 6px rgba(239,68,68,.5); }

.website-link {
  font-family: var(--font-mono);
  font-size: 13px;
  color: var(--accent);
  text-decoration: none;
  word-break: break-all;
  flex: 1;
  transition: color var(--transition);
}
.website-link:hover { color: #93c5fd; text-decoration: underline; }

.status-badge {
  font-family: var(--font-mono);
  font-size: 10px;
  font-weight: 700;
  letter-spacing: .08em;
  padding: 2px 7px;
  border-radius: 4px;
  flex-shrink: 0;
}
.badge-up   { background: rgba(34,197,94,.12);  color: var(--green); border: 1px solid rgba(34,197,94,.3); }
.badge-down { background: rgba(239,68,68,.12);  color: var(--red);   border: 1px solid rgba(239,68,68,.3); }

/* ── Utility states ──────────────────────────────────────────────────────── */
.loading-row {
  display: flex;
  align-items: center;
  gap: 10px;
  color: var(--text-2);
  font-size: 14px;
  padding: 8px 0;
}
.spinner {
  width: 16px; height: 16px;
  border: 2px solid var(--border);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: spin .7s linear infinite;
  display: inline-block;
}
@keyframes spin { to { transform: rotate(360deg); } }

.error-msg { color: var(--red); font-size: 13px; margin-top: 8px; }
.empty-msg { color: var(--text-2); font-size: 14px; padding: 8px 0; }

/* ── Dialog ──────────────────────────────────────────────────────────────── */
.dialog-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.65);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
  padding: 24px;
}
.dialog-box {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  box-shadow: 0 24px 80px rgba(0,0,0,.7);
  padding: 36px 32px 28px;
  max-width: 420px;
  width: 100%;
  text-align: center;
}
.dialog-icon { font-size: 32px; margin-bottom: 16px; }
.dialog-body {
  font-size: 15px;
  line-height: 1.65;
  color: var(--text-1);
  margin-bottom: 28px;
}
.dialog-url {
  font-family: var(--font-mono);
  font-size: 13px;
  color: var(--accent);
  word-break: break-all;
  display: block;
  margin-top: 8px;
}
.dialog-actions {
  display: flex;
  gap: 12px;
  justify-content: center;
}
.btn {
  font-family: var(--font-sans);
  font-size: 14px;
  font-weight: 600;
  padding: 10px 24px;
  border-radius: 8px;
  border: 1px solid transparent;
  cursor: pointer;
  transition: all var(--transition);
  outline: none;
}
.btn-secondary {
  background: transparent;
  border-color: var(--border);
  color: var(--text-2);
}
.btn-secondary:hover { border-color: var(--text-2); color: var(--text-1); }
.btn-primary {
  background: var(--accent);
  color: #fff;
  border-color: var(--accent);
}
.btn-primary:hover { background: #2563eb; box-shadow: 0 0 16px var(--accent-glow); }

/* ── Transitions ─────────────────────────────────────────────────────────── */
.fade-slide-enter-active, .fade-slide-leave-active { transition: opacity .25s, transform .25s; }
.fade-slide-enter-from { opacity: 0; transform: translateY(-8px); }
.fade-slide-leave-to   { opacity: 0; transform: translateY(-8px); }

.dialog-fade-enter-active, .dialog-fade-leave-active { transition: opacity .2s; }
.dialog-fade-enter-from, .dialog-fade-leave-to { opacity: 0; }
.dialog-fade-enter-active .dialog-box, .dialog-fade-leave-active .dialog-box { transition: transform .2s; }
.dialog-fade-enter-from .dialog-box { transform: scale(.95); }
.dialog-fade-leave-to .dialog-box   { transform: scale(.95); }

/* ── Responsive ──────────────────────────────────────────────────────────── */
@media (max-width: 520px) {
  .card-header, .field-group, .websites-section { padding-left: 20px; padding-right: 20px; }
  .dialog-box { padding: 28px 20px 22px; }
  .dialog-actions { flex-direction: column-reverse; }
  .btn { width: 100%; }
}
</style>
