<template>
  <Teleport to="body">
    <Transition name="app-drawer">
      <div
        v-if="open"
        class="app-drawer fixed inset-0 z-[60] flex justify-end"
      >
        <div class="app-drawer-backdrop absolute inset-0" aria-hidden="true" @click="requestClose" />

        <div
          ref="panelRef"
          class="app-drawer-panel relative flex min-h-0 flex-col"
          :data-size="size"
          role="dialog"
          aria-modal="true"
          :aria-label="label || undefined"
          tabindex="-1"
          @input="markDirty"
          @change="markDirty"
        >
          <slot :close="requestClose" />
        </div>
      </div>
    </Transition>

    <AppConfirmModal
      v-if="confirmOpen"
      title="Discard changes?"
      confirm-label="Discard"
      cancel-label="Keep editing"
      variant="danger"
      @confirm="discard"
      @cancel="confirmOpen = false"
    >
      <p class="text-sm text-secondary-700 dark:text-secondary-300">
        You have changes that are not saved yet.
      </p>
    </AppConfirmModal>
  </Teleport>
</template>

<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import AppConfirmModal from './AppConfirmModal.vue';

/**
 * Shared side drawer for add/edit forms.
 * - Phone (<640px): full-height sheet.
 * - Tablet and desktop: right-hand panel, 480px ('md') or 640px ('lg') wide.
 * Closing with the backdrop, Esc or the close button asks first when the form was edited.
 */
const props = defineProps({
    open: { type: Boolean, default: false },
    size: { type: String, default: 'md', validator: (v) => ['md', 'lg'].includes(v) },
    label: { type: String, default: '' },
    /** Ask before closing when an input inside the drawer changed. */
    guard: { type: Boolean, default: true },
});

const emit = defineEmits(['close']);

const panelRef = ref(null);
const dirty = ref(false);
const confirmOpen = ref(false);
let lastFocused = null;

function markDirty(event) {
    // Search boxes inside dropdowns are not form edits.
    if (event?.target?.closest?.('[data-drawer-ignore-dirty]')) return;
    dirty.value = true;
}

function requestClose() {
    if (props.guard && dirty.value) {
        confirmOpen.value = true;
        return;
    }
    emit('close');
}

function discard() {
    confirmOpen.value = false;
    dirty.value = false;
    emit('close');
}

function onKeydown(event) {
    if (event.key === 'Escape' && props.open && !confirmOpen.value) requestClose();
}

watch(() => props.open, async (isOpen) => {
    if (isOpen) {
        dirty.value = false;
        lastFocused = document.activeElement;
        document.documentElement.classList.add('app-drawer-open');
        window.addEventListener('keydown', onKeydown);
        await nextTick();
        panelRef.value?.focus({ preventScroll: true });
    } else {
        document.documentElement.classList.remove('app-drawer-open');
        window.removeEventListener('keydown', onKeydown);
        lastFocused?.focus?.({ preventScroll: true });
    }
}, { immediate: true });

onBeforeUnmount(() => {
    document.documentElement.classList.remove('app-drawer-open');
    window.removeEventListener('keydown', onKeydown);
});

defineExpose({ requestClose, markClean: () => { dirty.value = false; } });
</script>
