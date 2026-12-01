<template>
  <AppDrawer
    ref="drawerRef"
    :open="open"
    :size="size"
    :label="String(route.meta?.title || '')"
    @close="close()"
  >
    <RouterView v-slot="{ Component }">
      <component :is="Component" v-if="open && Component" :key="route.fullPath" />
    </RouterView>
  </AppDrawer>
</template>

<script setup>
import { computed, provide, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AppDrawer from '../components/AppDrawer.vue';
import { FORM_DRAWER_KEY } from '../composables/useFormDrawer';

/**
 * Renders the current route inside the side drawer when the route is marked
 * `meta.drawer` (see router.js). The page you came from stays mounted underneath.
 */
const props = defineProps({
    open: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const route = useRoute();
const drawerRef = ref(null);
const size = computed(() => route.meta?.drawer?.size || 'md');

function close(options = {}) {
    if (!props.open) return;
    drawerRef.value?.markClean?.();
    emit('close', options);
}

// Moving from one drawer form to the next (e.g. "Save & take payment") starts clean.
watch(() => route.fullPath, () => drawerRef.value?.markClean?.());

provide(FORM_DRAWER_KEY, {
    // Form close buttons skip the unsaved-changes prompt only after a save.
    close: (options = {}) => (options.saved ? close(options) : drawerRef.value?.requestClose?.()),
});
</script>
