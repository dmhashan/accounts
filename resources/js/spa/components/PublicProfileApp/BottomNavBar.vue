<template>
  <nav class="member-bottom-nav fixed bottom-0 inset-x-0 z-30 select-none">
    <div class="max-w-lg mx-auto px-3 py-1.5 flex items-center justify-around">
      <button
        v-for="tab in navTabs"
        :key="tab.key"
        type="button"
        class="relative flex-1 flex flex-col items-center justify-center py-1.5 px-1 rounded-2xl transition-all duration-200 focus:outline-none active:scale-90"
        :class="isActive(tab)
          ? 'text-red-600 dark:text-red-400 font-bold'
          : 'text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 font-medium'"
        :aria-label="tab.label"
        @click="navigate(tab.path)"
      >
        <!-- Active Background Glow Pill -->
        <div
          v-if="isActive(tab)"
          class="absolute inset-x-1.5 inset-y-1 rounded-2xl bg-red-500/10 dark:bg-red-500/20 -z-10 animate-in fade-in zoom-in-90 duration-150"
        />

        <!-- Icon -->
        <span class="relative">
          <component
            :is="tab.icon"
            class="w-5 h-5 transition-transform duration-200"
            :class="isActive(tab) ? 'scale-110' : 'scale-100'"
            :stroke-width="isActive(tab) ? 2.3 : 1.8"
          />
          <span
            v-if="tab.key === 'wallet' && hasDues"
            class="absolute -top-0.5 -right-1 w-2 h-2 rounded-full bg-red-500 ring-2 ring-white dark:ring-zinc-900"
          />
        </span>

        <!-- Label -->
        <span class="text-[11px] tracking-tight leading-tight mt-1 truncate max-w-full">
          {{ tab.label }}
        </span>

        <!-- Active Dot -->
        <span
          v-if="isActive(tab)"
          class="w-1 h-1 rounded-full bg-red-500 mt-0.5"
        />
        <span v-else class="w-1 h-1 mt-0.5 opacity-0" />
      </button>
    </div>
  </nav>
</template>

<script setup>
import { useRoute, useRouter } from 'vue-router';
import { Home, Dumbbell, TrendingUp, Wallet, User } from 'lucide-vue-next';

defineProps({
    hasDues: { type: Boolean, default: false },
});

const route  = useRoute();
const router = useRouter();

function isActive(tab) {
    if (tab.path === '/') {
        return route.path === '/';
    }
    return route.path.startsWith(tab.path);
}

function navigate(path) {
    if (route.path !== path) {
        router.push(path);
    }
}

const navTabs = [
    { key: 'home',         path: '/',             label: 'Home',              icon: Home },
    { key: 'workout',      path: '/workout',      label: 'Workouts',          icon: Dumbbell },
    { key: 'progress',     path: '/progress',     label: 'Progress',          icon: TrendingUp },
    { key: 'wallet',       path: '/wallet',       label: 'Wallet',            icon: Wallet },
    { key: 'profile',      path: '/profile',      label: 'Profile',           icon: User },
];
</script>
