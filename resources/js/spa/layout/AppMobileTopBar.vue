<template>
  <header class="app-mobile-topbar md:hidden" data-assistive-avoid>
    <button
      type="button"
      class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-secondary-700 transition-colors hover:bg-secondary-200/80 dark:text-secondary-200 dark:hover:bg-secondary-700/70"
      aria-label="Open menu"
      :aria-expanded="menuOpen"
      @click="$emit('open-menu')"
    >
      <Menu class="h-6 w-6" :stroke-width="2" />
    </button>

    <div class="flex min-w-0 flex-1 items-center gap-2.5">
      <div v-if="context.tenant?.logo_url" class="app-logo-tile h-8 w-8 shrink-0 overflow-hidden rounded-lg">
        <img :src="context.tenant.logo_url" :alt="context.tenant.name" class="h-full w-full object-contain" />
      </div>
      <p class="truncate text-base font-bold" style="color: var(--text-strong)">
        {{ context.tenant?.name || 'Tenant App' }}
      </p>
    </div>

    <button
      type="button"
      class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-secondary-600 transition-colors hover:bg-secondary-200/80 dark:text-secondary-300 dark:hover:bg-secondary-700/70"
      :aria-label="isDark ? 'Switch to light theme' : 'Switch to dark theme'"
      @click="toggleTheme"
    >
      <Sun v-if="isDark" class="h-5 w-5" :stroke-width="2" />
      <Moon v-else class="h-5 w-5" :stroke-width="2" />
    </button>
  </header>
</template>

<script setup>
import { Menu, Moon, Sun } from 'lucide-vue-next';
import { useAppContext } from '../composables/useAppContext';
import { useTheme } from '../composables/useTheme';

defineProps({
    menuOpen: { type: Boolean, default: false },
});

defineEmits(['open-menu']);

const context = useAppContext();
const { isDark, toggleTheme } = useTheme();
</script>
