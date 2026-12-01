<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[90] flex items-end justify-center sm:items-center sm:p-4">
      <div class="absolute inset-0 bg-black/50" @click="$emit('cancel')" />
      <div
        class="app-sheet relative z-10 w-full max-w-sm rounded-t-2xl border border-secondary-200 dark:border-secondary-700 bg-white dark:bg-secondary-900 shadow-xl sm:rounded-2xl"
        role="alertdialog"
        aria-modal="true"
        :aria-label="title"
      >
        <div class="flex items-center justify-between p-5 border-b border-secondary-200 dark:border-secondary-700">
          <h3 class="text-base font-semibold text-secondary-900 dark:text-white">
            {{ title }}
          </h3>
          <button
            type="button"
            class="-mr-2 inline-flex h-10 w-10 items-center justify-center rounded-lg text-secondary-400 hover:bg-secondary-100 hover:text-secondary-600 dark:hover:bg-secondary-800 dark:hover:text-secondary-200"
            aria-label="Close"
            :disabled="loading"
            @click="$emit('cancel')"
          >
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="px-5 py-4">
          <slot>
            <p class="text-sm text-secondary-700 dark:text-secondary-300">
              {{ message }}
            </p>
          </slot>
        </div>

        <div class="grid grid-cols-2 gap-3 px-5 pb-5 sm:flex sm:justify-end">
          <button
            type="button"
            class="h-12 px-4 border border-secondary-300 dark:border-secondary-700 rounded-lg text-sm text-secondary-700 dark:text-secondary-300 hover:bg-secondary-50 dark:hover:bg-secondary-800 disabled:opacity-50 sm:h-10"
            :disabled="loading"
            @click="$emit('cancel')"
          >
            {{ cancelLabel }}
          </button>
          <button
            type="button"
            class="h-12 px-4 rounded-lg text-sm font-medium text-white disabled:opacity-50 sm:h-10"
            :class="variantClass"
            :disabled="loading"
            @click="$emit('confirm')"
          >
            {{ loading ? loadingLabel : confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    title: { type: String, required: true },
    message: { type: String, default: '' },
    confirmLabel: { type: String, default: 'Confirm' },
    cancelLabel: { type: String, default: 'Cancel' },
    loadingLabel: { type: String, default: 'Please wait...' },
    variant: { type: String, default: 'danger' }, // 'danger' | 'warning' | 'primary'
    loading: { type: Boolean, default: false },
});

defineEmits(['confirm', 'cancel']);

const variantClass = computed(() => ({
    danger:  'bg-red-700 hover:bg-red-800',
    warning: 'bg-amber-600 hover:bg-amber-700',
    primary: 'bg-primary-600 hover:bg-primary-700',
}[props.variant] ?? 'bg-red-700 hover:bg-red-800'));
</script>
