<template>
  <div class="ra-hero">
    <div class="ra-hero-row">
      <slot name="lead" />
      <div style="min-width: 0">
        <h1 class="ra-hero-title">
          {{ title }}
        </h1>
        <p v-if="subtitle" class="ra-hero-sub">
          {{ subtitle }}
        </p>
      </div>
      <div v-if="$slots.actions" class="ra-hero-actions">
        <slot name="actions" />
      </div>
    </div>
    <slot />
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
});
</script>
