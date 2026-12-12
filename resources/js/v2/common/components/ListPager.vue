<template>
  <div v-if="meta && meta.last_page > 1" class="v2-pager">
    <span>Page {{ meta.current_page }} of {{ meta.last_page }} · {{ meta.total }} in all</span>
    <span class="v2-row">
      <button
        type="button"
        class="v2-btn sm"
        :disabled="meta.current_page <= 1 || loading"
        @click="$emit('page', meta.current_page - 1)"
      >
        Previous
      </button>
      <button
        type="button"
        class="v2-btn sm"
        :disabled="meta.current_page >= meta.last_page || loading"
        @click="$emit('page', meta.current_page + 1)"
      >
        Next
      </button>
    </span>
  </div>
</template>

<script setup>
defineProps({
  meta: { type: Object, default: null },
  loading: { type: Boolean, default: false },
});
defineEmits(['page']);
</script>
