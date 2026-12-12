<template>
  <div class="v2-shell">
    <!-- Side menu: icons on tablets, icons and labels on desktops -->
    <nav class="v2-side" :aria-label="`${roleApp.name} menu`">
      <RouterLink to="/" class="v2-brand" :aria-label="`${roleApp.name} home`">
        <span class="v2-brand-mark">
          <img v-if="logoUrl" :src="logoUrl" alt="" />
          <Dumbbell v-else :size="20" aria-hidden="true" />
        </span>
        <span class="v2-brand-text">
          <span class="v2-brand-name" style="display: block">{{ tenantName }}</span>
          <span class="v2-brand-app" style="display: block">{{ roleApp.name }}</span>
        </span>
      </RouterLink>

      <template v-for="group in navGroups" :key="group.label || 'main'">
        <div v-if="group.label" class="v2-side-label">
          {{ group.label }}
        </div>
        <RouterLink
          v-for="item in group.items"
          :key="item.to"
          :to="item.to"
          class="v2-side-item"
          :class="{ 'is-active': isActive(item) }"
          :aria-current="isActive(item) ? 'page' : undefined"
        >
          <component :is="item.icon" :size="20" aria-hidden="true" />
          <span>{{ item.label }}</span>
          <span v-if="item.badge" class="v2-badge v2-tone-ac">{{ item.badge }}</span>
        </RouterLink>
      </template>

      <div class="v2-side-foot">
        <button
          type="button"
          class="v2-me"
          :aria-label="`${userName}: switch app, dark mode or sign out`"
          @click="accountOpen = true"
        >
          <span class="v2-avatar sm v2-tone-ac" style="width: 28px; height: 28px; font-size: 11px">{{ userInitials }}</span>
          <span class="v2-me-text">
            <span class="v2-list-title" style="display: block; font-size: 14px">{{ userName }}</span>
            <span class="v2-list-sub" style="display: block">{{ roleLabel }} · switch app</span>
          </span>
          <ChevronDown
            :size="16"
            class="v2-me-text"
            style="flex: none"
            aria-hidden="true"
          />
        </button>
      </div>
    </nav>

    <div class="v2-viewport">
      <header v-if="!baseRoute.meta?.screen" class="v2-topbar">
        <span class="v2-topbar-title">{{ topbarTitle }}</span>
        <button
          type="button"
          class="v2-icon-btn"
          :aria-label="`${userName}: switch app, dark mode or sign out`"
          @click="accountOpen = true"
        >
          <span class="v2-avatar sm">{{ userInitials }}</span>
        </button>
      </header>
      <div v-if="routeLoader.loading" class="app-progress-bar shrink-0" />

      <div v-if="baseRoute.meta?.screen" ref="scrollRef" class="v2-scroll">
        <AppBaseRouteView :route="baseRoute" :view-key="baseKey" />
      </div>
      <div v-else class="v2-legacy">
        <main class="app-main">
          <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
            <AppBaseRouteView :route="baseRoute" :view-key="baseKey" />
          </div>
        </main>
      </div>
    </div>

    <!-- Phone tab bar -->
    <nav class="v2-tabs" :aria-label="`${roleApp.name} menu`">
      <RouterLink
        v-for="item in phoneTabs"
        :key="item.to"
        :to="item.to"
        class="v2-tab"
        :class="{ 'is-active': isActive(item) }"
        :aria-current="isActive(item) ? 'page' : undefined"
      >
        <span class="v2-tab-pill"><component :is="item.icon" :size="22" aria-hidden="true" /></span>
        {{ item.label }}
      </RouterLink>
      <button
        v-if="overflowNav.length"
        type="button"
        class="v2-tab"
        :class="{ 'is-active': overflowActive }"
        @click="accountOpen = true"
      >
        <span class="v2-tab-pill"><LayoutGrid :size="22" aria-hidden="true" /></span>
        More
      </button>
    </nav>

    <button
      v-if="hasQuickSheet && !drawerOpen"
      type="button"
      class="v2-fab"
      aria-label="Quick actions"
      @click="quickOpen = true"
    >
      <Plus :size="26" aria-hidden="true" />
    </button>

    <AppRouteDrawer :open="drawerOpen" @close="closeRouteDrawer" />

    <QuickSheet v-if="quickOpen" @close="quickOpen = false" />

    <AccountSheet
      v-if="accountOpen"
      :more-nav="overflowNav"
      :is-active="isActive"
      @close="accountOpen = false"
    />
  </div>
</template>

<script setup>
// v2 app frame. Copied from resources/js/apps/shared/RoleAppShell.vue and changed
// to the v2 design: side menu with sections, white top bar, tab bar with a pill,
// a + button for the quick sheet, and the account sheet.
import { computed, inject, provide, ref, shallowRef, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ChevronDown, Dumbbell, LayoutGrid, Plus } from 'lucide-vue-next';
import AppRouteDrawer from '../../spa/layout/AppRouteDrawer.vue';
import AppBaseRouteView from '../../spa/layout/AppBaseRouteView.vue';
import { apiMutationCount } from '../../spa/composables/useApiClient';
import { useAppContext } from '../../spa/composables/useAppContext';
import { routeLoader } from '../../spa/routeLoader';
import AccountSheet from './AccountSheet.vue';
import QuickSheet from './QuickSheet.vue';
import { initials } from './format';

const PHONE_TABS = 4;

const roleApp = inject('roleApp');
const ctx = useAppContext();
const route = useRoute();
const router = useRouter();
const accountOpen = ref(false);
const quickOpen = ref(false);
const scrollRef = ref(null);

// Pages open the quick sheet (doors, calculator) with inject('v2OpenQuick').
provide('v2OpenQuick', () => { quickOpen.value = true; });
provide('v2OpenAccount', () => { accountOpen.value = true; });

const userName = computed(() => ctx.user?.name || 'Me');
const userInitials = computed(() => initials(userName.value));
const roleLabel = computed(() => `${roleApp.name} app`);
const tenantName = computed(() => ctx.tenant?.name || roleApp.name);
const logoUrl = computed(() => ctx.tenant?.logo_url || null);
const hasQuickSheet = computed(() => roleApp.quickActions.length > 0 || roleApp.quickExtras?.calculator);

const navGroups = computed(() => {
  const groups = [];
  roleApp.nav.filter((item) => !item.phoneOnly).forEach((item) => {
    const label = item.section || '';
    let group = groups.find((entry) => entry.label === label);
    if (!group) {
      group = { label, items: [] };
      groups.push(group);
    }
    group.items.push(item);
  });
  return groups;
});

function matchesPath(path, prefix) {
  if (prefix === '/') return path === '/';
  return path === prefix || path.startsWith(`${prefix}/`);
}

function isActive(item) {
  const path = baseRoute.value.path;
  const prefixes = item.match || [item.to];
  return prefixes.some((prefix) => matchesPath(path, prefix));
}

// Items with a tab number come first on the phone tab bar, in that order.
const tabItems = computed(() => roleApp.nav
  .filter((item) => !item.desktopOnly)
  .map((item, index) => ({ item, index }))
  .sort((a, b) => (a.item.tab ?? 99) - (b.item.tab ?? 99) || a.index - b.index)
  .map(({ item }) => item));
const phoneTabs = computed(() => tabItems.value.slice(0, tabItems.value.length > PHONE_TABS + 1 ? PHONE_TABS : PHONE_TABS + 1));
const overflowNav = computed(() => tabItems.value.slice(phoneTabs.value.length));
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

const topbarTitle = computed(() => (baseRoute.value.path === '/' ? tenantName.value : baseRoute.value.meta?.title || roleApp.name));

watch(() => route.fullPath, () => {
  if (!route.meta?.drawer && route.matched.length) lastBaseRoute.value = router.currentRoute.value;
  accountOpen.value = false;
  quickOpen.value = false;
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
