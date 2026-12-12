<template>
  <header ref="headRef" class="v2-ptop" :class="{ 'v2-ptop-home': home }">
    <RouterLink
      v-if="back"
      :to="back"
      class="v2-ib v2-ptop-back"
      :aria-label="backLabel"
    >
      <ArrowLeft :size="18" aria-hidden="true" />
    </RouterLink>
    <div class="v2-ptop-main">
      <small v-if="home && subtitle" class="v2-ptop-sub">{{ subtitle }}</small>
      <h1 class="v2-ptop-title">
        {{ title }}
      </h1>
      <small v-if="!home && subtitle" class="v2-ptop-sub">{{ subtitle }}</small>
    </div>
    <form
      v-if="search"
      class="v2-search v2-dtop-search"
      role="search"
      @submit.prevent="runSearch"
    >
      <Search :size="18" aria-hidden="true" />
      <label :for="searchId" class="v2-sr-only">Search members</label>
      <input
        :id="searchId"
        v-model="term"
        type="search"
        placeholder="Search members, phone or card no."
      />
    </form>
    <div v-if="$slots.default" class="v2-ptop-actions">
      <slot />
    </div>
  </header>
</template>

<script setup>
// Page top from the v2 design. On phones: back arrow, 19px title and actions.
// From 700px: the desktop top bar with a 24px title, a member search and actions.
import { inject, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { ArrowLeft, Search } from 'lucide-vue-next';

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  back: { type: [String, Object], default: null },
  backLabel: { type: String, default: 'Back' },
  home: { type: Boolean, default: false },
  search: { type: Boolean, default: false },
});

const router = useRouter();
const headRef = ref(null);

// Tell the app frame where this title is, so phones can show a thin title strip
// once it has scrolled away.
const registerHead = inject('v2PageHead', null);
let unregister = null;
onMounted(() => {
  if (!registerHead || !headRef.value) return;
  unregister = registerHead({
    el: headRef.value,
    get title() { return props.title; },
    get back() { return props.back; },
    get backLabel() { return props.backLabel; },
  });
});
onBeforeUnmount(() => unregister?.());
const term = ref('');
const searchId = `v2-top-search-${Math.random().toString(36).slice(2, 8)}`;

function runSearch() {
  const value = term.value.trim();
  router.push({ path: '/members', query: value ? { q: value } : {} });
}
</script>
