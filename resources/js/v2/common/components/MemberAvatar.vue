<template>
  <span class="v2-avatar" :class="size">
    <img
      v-if="photo"
      :src="photo"
      alt=""
      loading="lazy"
    />
    <span v-else>{{ initials(name) }}</span>
  </span>
</template>

<script setup>
import { initials } from '../format';

defineProps({
  name: { type: String, default: '' },
  photo: { type: String, default: null },
  size: { type: String, default: '' },
});
</script>
