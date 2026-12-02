<template>
  <div class="ra-sheet-backdrop" @click.self="$emit('close')">
    <section
      ref="sheetRef"
      class="ra-sheet"
      role="dialog"
      aria-modal="true"
      aria-labelledby="ra-sheet-title"
      tabindex="-1"
      @keydown.esc="$emit('close')"
    >
      <div class="ra-card-head" style="margin-bottom: 4px">
        <div>
          <h2 id="ra-sheet-title" class="ra-card-title">
            {{ userName }}
          </h2>
          <p class="ra-card-sub">
            {{ tenantName }}
          </p>
        </div>
        <button
          type="button"
          class="ra-icon-btn"
          aria-label="Close"
          @click="$emit('close')"
        >
          <X :size="20" />
        </button>
      </div>

      <template v-if="moreNav.length">
        <div class="ra-stat-label" style="margin-top: 14px">
          More in {{ roleApp.name }}
        </div>
        <RouterLink
          v-for="item in moreNav"
          :key="item.to"
          :to="item.to"
          class="ra-app-link"
          :class="{ 'is-current': isActive(item) }"
        >
          <component :is="item.icon" :size="20" aria-hidden="true" />
          <span class="ra-strong">{{ item.label }}</span>
        </RouterLink>
      </template>

      <div class="ra-stat-label" style="margin-top: 18px">
        Apps
      </div>
      <a
        v-for="app in apps"
        :key="app.key"
        :href="app.url"
        class="ra-app-link"
        :class="{ 'is-current': app.key === roleApp.key }"
        :aria-current="app.key === roleApp.key ? 'page' : undefined"
      >
        <span class="ra-app-dot" :style="{ background: APP_COLORS[app.key] || '#64748b' }" />
        <span class="ra-list-main">
          <span class="ra-list-title" style="display: block">{{ app.label }}</span>
          <span class="ra-list-sub" style="display: block">{{ app.description }}</span>
        </span>
        <span v-if="app.key === roleApp.key" class="ra-chip">Current</span>
      </a>

      <button
        type="button"
        class="ra-btn block"
        style="margin-top: 18px"
        :disabled="signingOut"
        @click="signOut"
      >
        <LogOut :size="18" aria-hidden="true" /> {{ signingOut ? 'Signing out…' : 'Sign out' }}
      </button>
    </section>
  </div>
</template>

<script setup>
import { computed, inject, nextTick, onMounted, ref } from 'vue';
import { LogOut, X } from 'lucide-vue-next';
import { apiRequest } from '../../spa/composables/useApiClient';
import { useAppContext } from '../../spa/composables/useAppContext';

defineProps({
  moreNav: { type: Array, default: () => [] },
  isActive: { type: Function, required: true },
});
defineEmits(['close']);

const APP_COLORS = { staff: '#b91c1c', admin: '#4338ca', coach: '#047857', classic: '#0f172a' };

const roleApp = inject('roleApp');
const ctx = useAppContext();
const sheetRef = ref(null);
const signingOut = ref(false);

const userName = computed(() => ctx.user?.name || '');
const tenantName = computed(() => ctx.tenant?.name || '');
const apps = computed(() => (Array.isArray(ctx.apps) ? ctx.apps : []));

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
