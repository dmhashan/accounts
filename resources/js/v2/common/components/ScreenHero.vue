<template>
  <div class="v2-hero">
    <div class="v2-hero-row">
      <slot name="lead" />
      <div style="min-width: 0">
        <h1 class="v2-hero-title">
          {{ title }}
        </h1>
        <p v-if="subtitle" class="v2-hero-sub">
          {{ subtitle }}
        </p>
      </div>
      <div v-if="$slots.actions" class="v2-hero-actions">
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
