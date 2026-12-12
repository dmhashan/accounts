<template>
  <RouterLink :to="to || `/members/${member.id}`" class="v2-list-item">
    <span class="v2-mini-avatar">
      <img v-if="member.photo_url" :src="member.photo_url" alt="" />
      <span v-else>{{ initials(member.name) }}</span>
    </span>
    <span class="v2-list-main">
      <span class="v2-list-title" style="display: block">{{ member.name }}</span>
      <span class="v2-list-sub" style="display: block">
        {{ member.last_weight ? `${member.last_weight} kg` : 'Not measured' }}
        · {{ visitText }}
        <template v-if="showCoach && member.coach_name"> · Coach {{ member.coach_name }}</template>
      </span>
    </span>
    <span v-if="member.check_in_due" class="v2-chip warn">Check-in due</span>
    <span v-else-if="!member.has_meal_plan" class="v2-chip">No meal plan</span>
    <span v-else class="v2-chip ok">On track</span>
  </RouterLink>
</template>

<script setup>
import { computed } from 'vue';
import { initials } from '../common/format';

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
