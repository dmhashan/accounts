<template>
  <div class="ra-empty" role="status">
    Opening this in the full app…
  </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { useRoute } from 'vue-router';

// Screens a role app does not include open in the current app (/#/) at the same path.
const route = useRoute();

onMounted(() => {
    window.location.assign(`/#${route.fullPath}`);
});
</script>
