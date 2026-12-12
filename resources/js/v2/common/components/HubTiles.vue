<template>
  <div class="v2-stack">
    <template v-for="group in groups" :key="group.label">
      <section v-if="group.items.length" :aria-label="group.label">
        <div class="v2-section-label" style="margin-top: 0">
          {{ group.label }}
        </div>
        <div class="v2-tiles">
          <component
            :is="item.href ? 'a' : 'RouterLink'"
            v-for="item in group.items"
            :key="item.to || item.href"
            :to="item.href ? undefined : item.to"
            :href="item.href || undefined"
            class="v2-tile"
          >
            <span class="v2-action-icon" :class="item.tone"><component :is="item.icon" :size="20" aria-hidden="true" /></span>
            <span style="min-width: 0">
              <span class="v2-tile-title" style="display: block">{{ item.label }}</span>
              <span v-if="item.note" class="v2-tile-sub" style="display: block">{{ item.note }}</span>
            </span>
          </component>
        </div>
      </section>
    </template>
    <p v-if="!groups.some((group) => group.items.length)" class="v2-empty">
      {{ emptyText }}
    </p>
  </div>
</template>

<script setup>
// Groups of link tiles, used by hub screens (settings home, reports, people).
// Each item: { label, note, to | href, icon, tone }.
defineProps({
  groups: { type: Array, required: true },
  emptyText: { type: String, default: 'Nothing here for your role.' },
});
</script>
