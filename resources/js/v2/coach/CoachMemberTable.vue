<template>
  <DataTable
    :columns="columns"
    :rows="members"
    :row-link="rowLink || ((member) => `/members/${member.id}`)"
    :loading="loading"
    :empty="empty"
    label="Members"
  >
    <template #cell-name="{ row: member }">
      <span class="v2-dtable-who">
        <MemberAvatar
          class="v2-hide-sm"
          :name="member.name"
          :photo="member.photo_url"
          :px="32"
        />
        <span class="v2-dtable-who-text">
          <b>{{ member.name }}</b>
          <small class="v2-only-sm">{{ phoneSub(member) }}</small>
        </span>
      </span>
    </template>
    <template #cell-status="{ row: member }">
      <span v-if="member.check_in_due" class="v2-badge v2-tone-warn"><i />Check-in due</span>
      <span v-else-if="!member.has_meal_plan" class="v2-badge v2-tone-nu"><i />No meal plan</span>
      <span v-else class="v2-badge v2-tone-ok"><i />On track</span>
    </template>
    <template v-if="$slots.empty" #empty>
      <slot name="empty" />
    </template>
  </DataTable>
</template>

<script setup>
// Coach members as a table (design: coach member rows). Phones show the member
// and their status; weight, last visit and coach come in from 700px.
import { computed } from 'vue';
import DataTable from '../common/components/DataTable.vue';
import MemberAvatar from '../common/components/MemberAvatar.vue';

const props = defineProps({
  members: { type: Array, default: () => [] },
  rowLink: { type: Function, default: null },
  showCoach: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  empty: { type: String, default: 'No members yet.' },
});

function visitText(member) {
  const days = member.days_since_visit;
  if (days === null || days === undefined) return 'No visits yet';
  if (days === 0) return 'Today';
  if (days === 1) return 'Yesterday';
  return `${days} days ago`;
}

function weightText(member) {
  return member.last_weight ? `${member.last_weight} kg` : 'Not measured';
}

function phoneSub(member) {
  return [weightText(member), `last visit ${visitText(member).toLowerCase()}`].join(' · ');
}

const columns = computed(() => [
  { key: 'name', label: 'Member' },
  { key: 'last_weight', label: 'Weight', hide: 'sm', value: weightText },
  { key: 'days_since_visit', label: 'Last visit', hide: 'sm', value: visitText },
  props.showCoach && { key: 'coach_name', label: 'Coach', hide: 'md' },
  { key: 'status', label: 'Status' },
].filter(Boolean));
</script>
