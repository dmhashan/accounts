<template>
  <div
    class="grid p-1 rounded-2xl bg-gray-100 dark:bg-zinc-800/80"
    :style="{ gridTemplateColumns: `repeat(${options.length}, minmax(0, 1fr))` }"
    role="tablist"
  >
    <button
      v-for="opt in options"
      :key="opt.value"
      type="button"
      role="tab"
      :aria-selected="modelValue === opt.value"
      class="min-h-[36px] px-2 py-1.5 text-xs font-bold rounded-xl truncate transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/50"
      :class="modelValue === opt.value
        ? 'bg-white dark:bg-zinc-700 text-gray-900 dark:text-white shadow-sm'
        : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200'"
      @click="$emit('update:modelValue', opt.value)"
    >
      {{ opt.label }}<span v-if="opt.count !== undefined" class="ml-1 opacity-70">({{ opt.count }})</span>
    </button>
  </div>
</template>

<script setup>
defineProps({
    modelValue: { type: [String, Number], default: '' },
    options:    { type: Array, required: true },
});
defineEmits(['update:modelValue']);
</script>
