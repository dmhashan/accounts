<template>
  <div class="v2-sheet-backdrop" @click.self="$emit('close')">
    <section
      ref="sheetRef"
      class="v2-sheet"
      role="dialog"
      aria-modal="true"
      aria-labelledby="v2-account-title"
      tabindex="-1"
      @keydown.esc="$emit('close')"
    >
      <div class="v2-sheet-handle" />
      <div class="v2-card-head" style="margin-bottom: 4px">
        <div class="v2-row" style="flex-wrap: nowrap">
          <span class="v2-avatar">{{ userInitials }}</span>
          <div>
            <h2 id="v2-account-title" class="v2-sheet-title">
              {{ userName }}
            </h2>
            <p class="v2-card-sub">
              {{ tenantName }}
            </p>
          </div>
        </div>
        <button
          type="button"
          class="v2-icon-btn"
          aria-label="Close"
          @click="$emit('close')"
        >
          <X :size="20" />
        </button>
      </div>

      <!-- Phones only: tablets and desktops show these in the side menu -->
      <div v-if="moreNav.length" class="v2-sheet-more">
        <div class="v2-section-label">
          More in {{ roleApp.name }}
        </div>
        <RouterLink
          v-for="item in moreNav"
          :key="item.to"
          :to="item.to"
          class="v2-app-link"
          :class="{ 'is-current': isActive(item) }"
        >
          <component :is="item.icon" :size="20" aria-hidden="true" />
          <span class="v2-strong">{{ item.label }}</span>
        </RouterLink>
      </div>

      <div class="v2-section-label">
        Switch app
      </div>
      <a
        v-for="app in apps"
        :key="app.key"
        :href="app.url"
        class="v2-app-link"
        :class="{ 'is-current': app.key === roleApp.key }"
        :aria-current="app.key === roleApp.key ? 'page' : undefined"
      >
        <span class="v2-app-dot" :style="{ background: APP_COLORS[app.key] || '#64748b' }" />
        <span class="v2-list-main">
          <span class="v2-list-title" style="display: block">{{ app.label }}</span>
          <span class="v2-list-sub" style="display: block">{{ app.description }}</span>
        </span>
        <span v-if="app.key === roleApp.key" class="v2-badge accent">Current</span>
      </a>

      <div class="v2-section-label">
        Account
      </div>
      <div class="v2-app-link" style="cursor: default">
        <Moon :size="20" aria-hidden="true" />
        <span id="v2-dark-label" class="v2-list-main v2-strong">Dark mode</span>
        <button
          type="button"
          class="v2-switch"
          :class="{ 'is-on': isDark }"
          role="switch"
          :aria-checked="isDark ? 'true' : 'false'"
          aria-labelledby="v2-dark-label"
          @click="toggleTheme"
        />
      </div>
      <button
        type="button"
        class="v2-app-link"
        :disabled="signingOut"
        @click="signOut"
      >
        <LogOut :size="20" aria-hidden="true" />
        <span class="v2-strong">{{ signingOut ? 'Signing out…' : 'Sign out' }}</span>
      </button>
    </section>
  </div>
</template>

<script setup>
// v2 copy of resources/js/apps/shared/AppSwitcherSheet.vue. Changed: links go to
// the v2 apps, and it adds the light/dark switch that the first role apps had no
// place for.
import { computed, inject, nextTick, onMounted, ref } from 'vue';
import { LogOut, Moon, X } from 'lucide-vue-next';
import { apiRequest } from '../../spa/composables/useApiClient';
import { useAppContext } from '../../spa/composables/useAppContext';
import { useTheme } from '../../spa/composables/useTheme';
import { initials } from './format';

defineProps({
  moreNav: { type: Array, default: () => [] },
  isActive: { type: Function, required: true },
});
defineEmits(['close']);

const APP_COLORS = { staff: '#b91c1c', admin: '#4338ca', coach: '#047857', classic: '#0f172a' };
const V2_APPS = ['staff', 'admin', 'coach'];

const roleApp = inject('roleApp');
const ctx = useAppContext();
const { isDark, toggleTheme } = useTheme();
const sheetRef = ref(null);
const signingOut = ref(false);

const userName = computed(() => ctx.user?.name || '');
const userInitials = computed(() => initials(userName.value));
const tenantName = computed(() => ctx.tenant?.name || '');
const apps = computed(() => (Array.isArray(ctx.apps) ? ctx.apps : []).map((app) => (
  V2_APPS.includes(app.key) ? { ...app, url: `/v2/${app.key}` } : app
)));

onMounted(() => nextTick(() => sheetRef.value?.focus()));

async function signOut() {
  signingOut.value = true;
  try {
    await apiRequest('/api/auth/logout', { method: 'post' });
  } catch {
    // Go to the login page either way.
  }
  window.location.assign('/login');
}
</script>
