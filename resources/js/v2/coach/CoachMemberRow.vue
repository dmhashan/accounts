<template>
  <ListRow :title="member.name" :sub="sub" :to="to || `/members/${member.id}`">
    <template #lead>
      <MemberAvatar :name="member.name" :photo="member.photo_url" />
    </template>
    <span v-if="member.check_in_due" class="v2-badge v2-tone-warn"><i />Check-in due</span>
    <span v-else-if="!member.has_meal_plan" class="v2-badge v2-tone-nu"><i />No meal plan</span>
    <span v-else class="v2-badge v2-tone-ok"><i />On track</span>
  </ListRow>
</template>

<script setup>
// One coach member row from the design: avatar, weight and last visit, status.
import { computed } from 'vue';
import ListRow from '../common/components/ListRow.vue';
import MemberAvatar from '../common/components/MemberAvatar.vue';

const props = defineProps({
  member: { type: Object, required: true },
  to: { type: [String, Object], default: null },
  showCoach: { type: Boolean, default: false },
});

const visitText = computed(() => {
  const days = props.member.days_since_visit;
  if (days === null || days === undefined) return 'no visits yet';
  if (days === 0) return 'last visit today';
  if (days === 1) return 'last visit yesterday';
  return `last visit ${days} days ago`;
});

const sub = computed(() => [
  props.member.last_weight ? `${props.member.last_weight} kg` : 'Not measured',
  visitText.value,
  props.showCoach && props.member.coach_name ? `Coach ${props.member.coach_name}` : '',
].filter(Boolean).join(' · '));
</script>
