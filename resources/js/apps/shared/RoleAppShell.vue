<template>
  <div class="ra-shell">
    <nav class="ra-rail" :aria-label="`${roleApp.name} app`">
      <RouterLink to="/" class="ra-logo" :aria-label="`${roleApp.name} home`">
        <img v-if="logoUrl" :src="logoUrl" alt="" />
        <span v-else>{{ roleApp.name.charAt(0) }}</span>
      </RouterLink>
      <RouterLink
        v-for="item in roleApp.nav"
        :key="item.to"
        :to="item.to"
        class="ra-rail-item"
        :class="{ 'is-active': isActive(item) }"
        :aria-current="isActive(item) ? 'page' : undefined"
      >
        <component :is="item.icon" :size="22" aria-hidden="true" />
        {{ item.label }}
      </RouterLink>
      <button
        type="button"
        class="ra-avatar-btn"
        :aria-label="`${userName}: switch app or sign out`"
        @click="sheetOpen = true"
      >
        {{ userInitials }}
      </button>
    </nav>

    <div class="ra-viewport">
      <header class="ra-topbar">
        <span class="ra-topbar-title">{{ topbarTitle }}</span>
        <button
          type="button"
          class="ra-icon-btn"
          :aria-label="`${userName}: switch app or sign out`"
          @click="sheetOpen = true"
        >
          <span class="ra-mini-avatar" style="width: 34px; height: 34px; background: #fff;">{{ userInitials }}</span>
        </button>
      </header>
      <div v-if="routeLoader.loading" class="app-progress-bar shrink-0" />

      <div v-if="baseRoute.meta?.screen" ref="scrollRef" class="ra-scroll">
        <AppBaseRouteView :route="baseRoute" :view-key="baseKey" />
      </div>
      <div v-else class="ra-legacy">
        <main class="app-main">
          <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
            <AppBaseRouteView :route="baseRoute" :view-key="baseKey" />
          </div>
        </main>
      </div>
    </div>

    <nav class="ra-tabs" :aria-label="`${roleApp.name} app`">
      <RouterLink
        v-for="item in phoneTabs"
        :key="item.to"
        :to="item.to"
        class="ra-tab"
        :class="{ 'is-active': isActive(item) }"
        :aria-current="isActive(item) ? 'page' : undefined"
      >
        <component :is="item.icon" :size="22" aria-hidden="true" />
        {{ item.label }}
      </RouterLink>
      <button
        type="button"
        class="ra-tab"
        :class="{ 'is-active': overflowActive }"
        @click="sheetOpen = true"
      >
        <Menu :size="22" aria-hidden="true" />
        More
      </button>
    </nav>

    <AppRouteDrawer :open="drawerOpen" @close="closeRouteDrawer" />

    <AssistiveTouchButton
      v-if="roleApp.quickActions.length"
      :hidden="drawerOpen || sheetOpen"
      :actions="roleApp.quickActions"
    />

    <AppSwitcherSheet
      v-if="sheetOpen"
      :more-nav="overflowNav"
      :is-active="isActive"
      @close="sheetOpen = false"
    />
  </div>
</template>

<script setup>
import { computed, inject, ref, shallowRef, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Menu } from 'lucide-vue-next';
import AppRouteDrawer from '../../spa/layout/AppRouteDrawer.vue';
import AppBaseRouteView from '../../spa/layout/AppBaseRouteView.vue';
import AssistiveTouchButton from '../../spa/components/AssistiveTouchButton.vue';
import { apiMutationCount } from '../../spa/composables/useApiClient';
import { useAppContext } from '../../spa/composables/useAppContext';
import { routeLoader } from '../../spa/routeLoader';
import AppSwitcherSheet from './AppSwitcherSheet.vue';
import { initials } from './format';

const PHONE_TABS = 4;

const roleApp = inject('roleApp');
const ctx = useAppContext();
const route = useRoute();
const router = useRouter();
const sheetOpen = ref(false);
const scrollRef = ref(null);

const userName = computed(() => ctx.user?.name || 'Me');
const userInitials = computed(() => initials(userName.value));
const logoUrl = computed(() => ctx.tenant?.logo_url || null);

function matchesPath(path, prefix) {
  if (prefix === '/') return path === '/';
  return path === prefix || path.startsWith(`${prefix}/`);
}

function isActive(item) {
  const path = baseRoute.value.path;
  const prefixes = item.match || [item.to];
  return prefixes.some((prefix) => matchesPath(path, prefix));
}

const phoneTabs = computed(() => roleApp.nav.slice(0, roleApp.nav.length > PHONE_TABS + 1 ? PHONE_TABS : PHONE_TABS + 1));
const overflowNav = computed(() => roleApp.nav.slice(phoneTabs.value.length));
const overflowActive = computed(() => overflowNav.value.some(isActive));

// ── Form drawers: same behaviour as the current app ─────────────────────────
const lastBaseRoute = shallowRef(null);
const baseKey = ref(0);
const drawerOpen = computed(() => Boolean(route.meta?.drawer));
let mutationsAtOpen = 0;

const baseRoute = computed(() => {
  if (!drawerOpen.value) return router.currentRoute.value;
  return lastBaseRoute.value ?? router.resolve(roleApp.drawerParentPath(route));
});

const topbarTitle = computed(() => (baseRoute.value.path === '/' ? roleApp.name : baseRoute.value.meta?.title || roleApp.name));

watch(() => route.fullPath, () => {
  if (!route.meta?.drawer && route.matched.length) lastBaseRoute.value = router.currentRoute.value;
  sheetOpen.value = false;
}, { immediate: true });

watch(drawerOpen, (open) => {
  if (open) {
    mutationsAtOpen = apiMutationCount.value;
  } else if (apiMutationCount.value !== mutationsAtOpen) {
    baseKey.value += 1;
  }
}, { immediate: true });

watch(() => baseRoute.value.path, () => {
  if (scrollRef.value) scrollRef.value.scrollTop = 0;
});

function closeRouteDrawer() {
  const target = baseRoute.value.fullPath;
  if (window.history.state?.back === target) router.back();
  else router.replace(target);
}
</script>
