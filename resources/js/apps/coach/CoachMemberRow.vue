<template>
  <RouterLink :to="to || `/members/${member.id}`" class="ra-list-item">
    <span class="ra-mini-avatar">
      <img v-if="member.photo_url" :src="member.photo_url" alt="" />
      <span v-else>{{ initials(member.name) }}</span>
    </span>
    <span class="ra-list-main">
      <span class="ra-list-title" style="display: block">{{ member.name }}</span>
      <span class="ra-list-sub" style="display: block">
        {{ member.last_weight ? `${member.last_weight} kg` : 'Not measured' }}
        · {{ visitText }}
        <template v-if="showCoach && member.coach_name"> · Coach {{ member.coach_name }}</template>
      </span>
    </span>
    <span v-if="member.check_in_due" class="ra-chip warn">Check-in due</span>
    <span v-else-if="!member.has_meal_plan" class="ra-chip">No meal plan</span>
    <span v-else class="ra-chip ok">On track</span>
  </RouterLink>
</template>

<script setup>
import { computed } from 'vue';
import { initials } from '../shared/format';

const props = defineProps({
  member: { type: Object, required: true },
  to: { type: [String, Object], default: null },
  showCoach: { type: Boolean, default: false },
});

const visitText = computed(() => {
  const days = props.member.days_since_visit;
  if (days === null || days === undefined) return 'No visits yet';
  if (days === 0) return 'In today';
  if (days === 1) return 'Yesterday';
  return `${days} days ago`;
});
</script>
