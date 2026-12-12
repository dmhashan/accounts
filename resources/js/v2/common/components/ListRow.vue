<template>
  <component
    :is="to ? 'RouterLink' : 'div'"
    :to="to || undefined"
    class="v2-list-item"
    :style="to ? 'color: inherit; text-decoration: none' : ''"
  >
    <slot name="lead" />
    <span class="v2-list-main">
      <span class="v2-list-title" style="display: block">{{ title }}</span>
      <span v-if="sub" class="v2-list-sub" style="display: block">{{ sub }}</span>
    </span>
    <slot />
    <ChevronRight
      v-if="chevron && to"
      :size="18"
      class="v2-list-chev"
      aria-hidden="true"
    />
  </component>
</template>

<script setup>
// List row from the v2 design: lead, title and caption, an end slot and a chevron.
import { ChevronRight } from 'lucide-vue-next';

defineProps({
  title: { type: String, required: true },
  sub: { type: String, default: '' },
  to: { type: [String, Object], default: null },
  chevron: { type: Boolean, default: true },
});
</script>
