<template>
  <RouterView v-slot="{ Component }" :route="route">
    <component :is="Component" :key="viewKey" />
  </RouterView>
</template>

<script setup>
import { computed, provide, reactive } from 'vue';
import { routeLocationKey, START_LOCATION } from 'vue-router';

/**
 * The page under a form drawer. While the drawer is open the real current route is
 * the form (e.g. /members/new), but this page must keep seeing its own route through
 * useRoute(), or its title, tabs and filters would react to the drawer's URL.
 */
const props = defineProps({
    route: { type: Object, required: true },
    viewKey: { type: [String, Number], default: 0 },
});

const reactiveRoute = {};
for (const key of Object.keys(START_LOCATION)) {
    reactiveRoute[key] = computed(() => props.route[key]);
}

provide(routeLocationKey, reactive(reactiveRoute));
</script>
