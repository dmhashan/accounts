<template>
  <header class="v2-page-head">
    <div style="min-width: 0">
      <RouterLink v-if="back" :to="back" class="v2-back">
        <ChevronLeft :size="18" aria-hidden="true" /> {{ backLabel }}
      </RouterLink>
      <h1 class="v2-page-title">
        {{ title }}
      </h1>
      <p v-if="subtitle" class="v2-page-sub">
        {{ subtitle }}
      </p>
    </div>
    <div v-if="$slots.default" class="v2-page-actions">
      <slot />
    </div>
  </header>
</template>

<script setup>
// Page title, optional back link and action buttons (v2 design: page header).
import { ChevronLeft } from 'lucide-vue-next';

defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  back: { type: [String, Object], default: null },
  backLabel: { type: String, default: 'Back' },
});
</script>
