<template>
  <div class="app-page-header-compact">
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
      <div class="flex min-w-0 flex-1 items-center gap-3">
        <!-- Back button -->
        <button
          v-if="showBack && !drawer.inDrawer"
          type="button"
          class="shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-full border transition-colors"
          aria-label="Go back"
          style="border-color: var(--surface-border); color: var(--text-muted);"
          onmouseover="this.style.background='var(--surface-muted)'"
          onmouseout="this.style.background=''"
          @click="goBack"
        >
          <ArrowLeft class="w-4 h-4" :stroke-width="2.25" />
        </button>

        <!-- Title -->
        <h2 class="text-xl md:text-2xl font-bold truncate app-gradient-title flex items-center gap-2">
          <slot name="title-slot">
            <span>{{ resolvedTitle }}</span>
          </slot>
        </h2>
      </div>

      <!-- CTAs slot -->
      <div v-if="$slots['cta-slot']" class="flex min-w-0 flex-wrap items-center justify-end gap-2 sm:shrink-0">
        <slot name="cta-slot" />
      </div>

      <!-- In a drawer, the back arrow becomes a close button on the right -->
      <button
        v-if="drawer.inDrawer"
        type="button"
        class="shrink-0 inline-flex h-11 w-11 items-center justify-center rounded-full text-secondary-500 transition-colors hover:bg-secondary-100 hover:text-secondary-800 dark:text-secondary-400 dark:hover:bg-secondary-800 dark:hover:text-secondary-100"
        aria-label="Close"
        @click="drawer.close()"
      >
        <X class="h-5 w-5" :stroke-width="2.25" />
      </button>
    </div>

    <!-- Extra slot: search bar, tabs, etc. -->
    <div v-if="$slots['extra-slot']" class="mt-3">
      <slot name="extra-slot" />
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ArrowLeft, X } from 'lucide-vue-next';
import { useFormDrawer } from '../composables/useFormDrawer';

const props = defineProps({
    title: { type: String, default: null },
    showBack: { type: Boolean, default: false },
});

const route = useRoute();
const router = useRouter();
const drawer = useFormDrawer();

const resolvedTitle = computed(() => {
    if (props.title) return props.title;
    if (route.meta?.title) return route.meta.title;
    const segment = route.path.split('/').filter(Boolean).pop() || '';
    return segment.replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()) || 'Page';
});

function goBack() {
    router.back();
}
</script>
