<template>
  <div class="v2-empty" role="status">
    Opening this in the full app…
  </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { useRoute } from 'vue-router';

// v2 copy. Screens a v2 app does not include open in the current app (/#/) at the same path.
const route = useRoute();

onMounted(() => {
    window.location.assign(`/#${route.fullPath}`);
});
</script>
