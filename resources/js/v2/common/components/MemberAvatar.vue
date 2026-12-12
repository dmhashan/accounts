<template>
  <span class="v2-avatar" :class="[size, toneClass]" :style="px ? `width:${px}px;height:${px}px;font-size:${Math.max(10, Math.round(px * 0.36))}px` : ''">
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
// Round avatar with initials. Without a photo the colour follows the name, as in
// the v2 design's member lists.
import { computed } from 'vue';
import { initials } from '../format';

const props = defineProps({
  name: { type: String, default: '' },
  photo: { type: String, default: null },
  size: { type: String, default: '' },
  px: { type: Number, default: 0 },
  tone: { type: String, default: '' },
});

const TONES = ['ac', 'ok', 'info', 'new', 'nu'];

const toneClass = computed(() => {
  const tone = props.tone || TONES[[...String(props.name)].reduce((sum, ch) => sum + ch.charCodeAt(0), 0) % TONES.length];
  return `v2-tone-${tone}`;
});
</script>
