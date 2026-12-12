<template>
  <span class="v2-lead" :class="`v2-tone-${tone}`" :style="size !== 40 ? `width:${size}px;height:${size}px` : ''">
    <component :is="icon" :size="Math.round(size / 2)" aria-hidden="true" />
  </span>
</template>

<script setup>
// Tinted icon box (design: lead). Tones: ac, ok, warn, bad, info, new, nu.
defineProps({
  icon: { type: [Object, Function], required: true },
  tone: { type: String, default: 'nu' },
  size: { type: Number, default: 40 },
});
</script>
