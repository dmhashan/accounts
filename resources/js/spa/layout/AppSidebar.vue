<template>
  <aside
    class="hidden md:flex md:shrink-0 md:flex-col md:pl-2 md:py-2 lg:pl-4 lg:py-4 xl:pl-5 transition-[width] duration-200"
    :class="collapsed ? 'md:w-[5.5rem] lg:w-[6.25rem]' : 'md:w-[19rem]'"
  >
    <div class="app-surface app-sidebar-panel flex h-[calc(100dvh-1rem)] lg:h-[calc(100dvh-2rem)] flex-col rounded-3xl overflow-hidden">
      <!-- Brand header -->
      <div
        class="border-b border-secondary-200/70 dark:border-secondary-700/70 shrink-0"
        :class="collapsed ? 'px-2 py-3' : 'px-5 py-5'"
      >
        <div class="flex items-center gap-3" :class="collapsed ? 'flex-col' : ''">
          <div v-if="context.tenant?.logo_url" class="app-logo-tile w-10 h-10 rounded-xl overflow-hidden shrink-0">
            <img :src="context.tenant.logo_url" :alt="context.tenant.name" class="w-full h-full object-contain" />
          </div>
          <div v-if="!collapsed" class="min-w-0 flex-1">
            <p class="text-[11px] uppercase tracking-[0.14em] text-secondary-400 dark:text-secondary-500">
              Administrator
            </p>
            <h2 class="mt-0.5 text-lg font-bold truncate" style="color: var(--text-strong)">
              {{ context.tenant?.name || 'Tenant App' }}
            </h2>
          </div>
          <button
            type="button"
            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-secondary-500 transition-colors hover:bg-secondary-100 hover:text-secondary-800 dark:text-secondary-400 dark:hover:bg-secondary-800 dark:hover:text-secondary-100"
            :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
            :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
            :aria-expanded="!collapsed"
            @click="toggleCollapsed"
          >
            <PanelLeftOpen v-if="collapsed" class="h-5 w-5" :stroke-width="2" />
            <PanelLeftClose v-else class="h-5 w-5" :stroke-width="2" />
          </button>
        </div>
      </div>

      <!-- Nav -->
      <nav class="flex-1 overflow-y-auto space-y-0.5" :class="collapsed ? 'px-2 py-3' : 'p-3'" aria-label="Main navigation">
        <template v-for="item in menuItems" :key="item.path">
          <!-- Rail mode: parents with sub-pages open a flyout so every page stays reachable -->
          <button
            v-if="collapsed && item.children?.length"
            type="button"
            class="app-nav-link app-nav-link-rail w-full"
            :class="isActive(item.path) ? 'app-nav-link-active' : ''"
            :title="item.label"
            :aria-label="item.label"
            aria-haspopup="menu"
            :aria-expanded="flyout?.path === item.path"
            @click="openFlyout(item, $event)"
          >
            <component :is="item.icon" class="h-[18px] w-[18px] flex-shrink-0" :stroke-width="isActive(item.path) ? 2.25 : 2" />
            <span class="app-nav-rail-label">{{ item.shortLabel || item.label }}</span>
          </button>

          <!-- Parent nav item -->
          <RouterLink
            v-else
            :to="item.children?.length ? item.children[0].path : item.path"
            class="app-nav-link"
            :class="[isActive(item.path) ? 'app-nav-link-active' : '', collapsed ? 'app-nav-link-rail' : '']"
            :title="collapsed ? item.label : undefined"
            :aria-label="collapsed ? item.label : undefined"
          >
            <component :is="item.icon" class="h-[18px] w-[18px] flex-shrink-0" :stroke-width="isActive(item.path) ? 2.25 : 2" />
            <span v-if="collapsed" class="app-nav-rail-label">{{ item.shortLabel || item.label }}</span>
            <template v-else>
              <span class="truncate flex-1 flex items-center gap-1.5 min-w-0">
                <span class="truncate">{{ item.label }}</span>
                <span v-if="item.badge" class="px-1.5 py-0.5 text-[9px] font-bold bg-primary-100 text-primary-700 dark:bg-primary-950/40 dark:text-primary-400 rounded-full border border-primary-200/50 dark:border-primary-800/30 shrink-0 leading-none scale-95 origin-left">
                  {{ item.badge }}
                </span>
              </span>
              <ChevronDown
                v-if="item.children?.length"
                class="h-3.5 w-3.5 flex-shrink-0 transition-transform duration-200"
                :class="isActive(item.path) ? 'rotate-180' : ''"
                :stroke-width="2"
              />
            </template>
          </RouterLink>

          <!-- Children submenu -->
          <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
          >
            <div v-if="!collapsed && item.children?.length && isActive(item.path)" class="ml-6 mt-0.5 mb-1 space-y-0.5 border-l-2 border-secondary-200 dark:border-secondary-700 pl-3">
              <RouterLink
                v-for="child in item.children"
                :key="child.path"
                :to="child.path"
                class="w-full flex items-center rounded-xl px-3 py-2 text-sm font-medium transition-colors truncate"
                :class="isChildActive(child) ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-300 font-semibold' : 'text-secondary-600 dark:text-secondary-400 hover:bg-secondary-100 dark:hover:bg-secondary-700/50'"
              >
                {{ child.label }}
              </RouterLink>
            </div>
          </Transition>
        </template>
      </nav>

      <Teleport to="body">
        <template v-if="collapsed && flyout">
          <div class="fixed inset-0 z-[70]" aria-hidden="true" @click="flyout = null" />
          <div
            class="app-overlay-panel fixed z-[71] w-60 rounded-2xl p-2"
            :style="{ top: `${flyout.top}px`, left: `${flyout.left}px` }"
            role="menu"
            :aria-label="flyout.label"
            @keydown.esc="flyout = null"
          >
            <p class="px-3 pb-1 pt-1.5 app-section-label">
              {{ flyout.label }}
            </p>
            <RouterLink
              v-for="child in flyout.children"
              :key="child.path"
              :to="child.path"
              role="menuitem"
              class="flex min-h-11 w-full items-center rounded-xl px-3 text-sm font-medium transition-colors"
              :class="isChildActive(child) ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-300 font-semibold' : 'text-secondary-700 dark:text-secondary-300 hover:bg-secondary-100 dark:hover:bg-secondary-700/50'"
              @click="flyout = null"
            >
              {{ child.label }}
            </RouterLink>
          </div>
        </template>
      </Teleport>

      <!-- Footer: profile + actions -->
      <div class="border-t border-secondary-200/70 dark:border-secondary-700/70 shrink-0" :class="collapsed ? 'p-2' : 'p-3'">
        <!-- Expanded options panel -->
        <Transition
          enter-active-class="transition-all duration-200 ease-out"
          enter-from-class="opacity-0 -translate-y-1"
          enter-to-class="opacity-100 translate-y-0"
          leave-active-class="transition-all duration-150 ease-in"
          leave-from-class="opacity-100 translate-y-0"
          leave-to-class="opacity-0 -translate-y-1"
        >
          <div v-if="profileOpen" class="mb-2 rounded-2xl overflow-hidden border border-secondary-200/70 dark:border-secondary-700/70">
            <button
              class="w-full flex items-center gap-3 px-4 py-2.5 text-sm text-secondary-700 dark:text-secondary-200 hover:bg-secondary-50 dark:hover:bg-secondary-700/50 transition-colors"
              :class="collapsed ? 'justify-center px-0 py-3' : ''"
              :aria-label="isDark ? 'Switch to Light' : 'Switch to Dark'"
              :title="collapsed ? (isDark ? 'Switch to Light' : 'Switch to Dark') : undefined"
              @click="toggleTheme"
            >
              <Sun v-if="isDark" class="h-4 w-4 text-amber-500" :stroke-width="2" />
              <Moon v-else class="h-4 w-4 text-indigo-500" :stroke-width="2" />
              <span v-if="!collapsed">{{ isDark ? 'Switch to Light' : 'Switch to Dark' }}</span>
            </button>
            <div class="border-t border-secondary-200/50 dark:border-secondary-700/50" />
            <form :action="context.legacyUrls?.logout" method="POST">
              <input type="hidden" name="_token" :value="csrfToken" />
              <button
                type="submit"
                class="w-full flex items-center gap-3 px-4 py-2.5 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors"
                :class="collapsed ? 'justify-center px-0 py-3' : ''"
                aria-label="Sign out"
                :title="collapsed ? 'Sign out' : undefined"
              >
                <LogOut class="h-4 w-4" :stroke-width="2" />
                <span v-if="!collapsed">Sign out</span>
              </button>
            </form>
          </div>
        </Transition>

        <!-- Profile button -->
        <button
          class="w-full flex items-center gap-3 rounded-2xl hover:bg-secondary-50 dark:hover:bg-secondary-700/50 transition-colors text-left group"
          :class="collapsed ? 'justify-center p-2' : 'p-3'"
          :aria-label="collapsed ? `Account: ${context.user?.name || ''}` : undefined"
          :aria-expanded="profileOpen"
          @click="profileOpen = !profileOpen"
        >
          <MemberAvatar :initials="initials" size="sm" class="flex-shrink-0" />
          <template v-if="!collapsed">
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold truncate" style="color: var(--text-strong)">
                {{ context.user?.name }}
              </p>
              <p class="text-xs truncate" style="color: var(--text-muted)">
                {{ context.user?.email }}
              </p>
            </div>
            <ChevronDown
              class="h-4 w-4 flex-shrink-0 transition-transform duration-200"
              :class="profileOpen ? 'rotate-180' : ''"
              style="color: var(--text-muted)"
              :stroke-width="2"
            />
          </template>
        </button>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import { Sun, Moon, LogOut, ChevronDown, PanelLeftClose, PanelLeftOpen } from 'lucide-vue-next';
import { useNavigation } from '../composables/useNavigation';
import { useTheme } from '../composables/useTheme';
import MemberAvatar from '../../components/ui/MemberAvatar.vue';

/**
 * Between 1024px and 1279px (e.g. iPad / iPad mini in landscape) the full
 * 19rem sidebar takes ~30% of the screen and squeezes POS and tables, so the
 * sidebar starts as a compact icon rail there. Staff can expand or collapse
 * it at any width; an explicit choice is remembered per browser.
 */
const STORAGE_KEY = 'spa:sidebar-collapsed';
const COMPACT_QUERY = '(max-width: 1279px)';

const route = useRoute();
const { context, menuItems } = useNavigation();

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const { isDark, toggleTheme } = useTheme();
const profileOpen = ref(false);
const flyout = ref(null);

function openFlyout(item, event) {
    if (flyout.value?.path === item.path) {
        flyout.value = null;
        return;
    }
    const rect = event.currentTarget.getBoundingClientRect();
    const estimatedHeight = 48 + item.children.length * 44;
    const top = Math.max(8, Math.min(rect.top, window.innerHeight - estimatedHeight - 8));
    flyout.value = { path: item.path, label: item.label, children: item.children, top, left: rect.right + 12 };
}

function readPreference() {
    try {
        const value = window.localStorage.getItem(STORAGE_KEY);
        return value === null ? null : value === '1';
    } catch {
        return null;
    }
}

const preference = ref(readPreference());
const isCompactViewport = ref(typeof window !== 'undefined' && typeof window.matchMedia === 'function'
    ? window.matchMedia(COMPACT_QUERY).matches
    : false);

const collapsed = computed(() => (preference.value === null ? isCompactViewport.value : preference.value));

function toggleCollapsed() {
    preference.value = !collapsed.value;
    profileOpen.value = false;
    flyout.value = null;
    try {
        window.localStorage.setItem(STORAGE_KEY, preference.value ? '1' : '0');
    } catch {
        // Storage unavailable (private mode): keep the choice for this session only.
    }
}

let mediaQuery = null;
function handleViewportChange(event) {
    isCompactViewport.value = event.matches;
}

onMounted(() => {
    if (typeof window.matchMedia !== 'function') return;
    mediaQuery = window.matchMedia(COMPACT_QUERY);
    isCompactViewport.value = mediaQuery.matches;
    mediaQuery.addEventListener?.('change', handleViewportChange);
});

onBeforeUnmount(() => {
    mediaQuery?.removeEventListener?.('change', handleViewportChange);
});

const initials = computed(() => {
    const name = context.user?.name || '';
    return name.split(' ').slice(0, 2).map(w => w[0]?.toUpperCase() || '').join('') || '?';
});

function isChildActive(child) {
    return route.path === child.path || (child.activePrefix && route.path.startsWith(child.activePrefix + '/'));
}

function isActive(path) {
    if (path === '/settings') {
        return route.path.startsWith('/settings') || route.path.startsWith('/users') || route.path.startsWith('/roles');
    }
    if (path === '/reports') {
        return route.path === '/reports' || route.path.startsWith('/reports/') || route.path === '/stats';
    }
    return route.path === path || route.path.startsWith(path + '/');
}
</script>
