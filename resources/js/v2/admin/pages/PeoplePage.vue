<template>
  <div class="v2-page">
    <PageHeader title="People" subtitle="Staff, attendance, payroll and access">
      <RouterLink v-if="p.employeesManage" to="/employees/new" class="v2-btn primary">
        <UserRoundPlus :size="18" aria-hidden="true" /> New employee
      </RouterLink>
    </PageHeader>
    <HubTiles :groups="groups" empty-text="Your role has nothing to manage here." />
  </div>
</template>

<script setup>
// People hub (v2 design: People). Employees (with attendance, leave and advances)
// is the current app's screen; payroll and app access are v2 screens.
import { computed } from 'vue';
import { BadgeDollarSign, KeyRound, ShieldCheck, UserRoundPlus, Users } from 'lucide-vue-next';
import { useAppContext } from '../../../spa/composables/useAppContext';
import HubTiles from '../../common/components/HubTiles.vue';
import PageHeader from '../../common/components/PageHeader.vue';

const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});

const groups = computed(() => {
  const perms = p.value;
  const item = (show, label, note, to, icon, tone = '') => (show ? { label, note, to, icon, tone } : null);
  return [
    {
      label: 'Staff',
      items: [
        item(perms.employeesManage, 'Employees', 'Profiles, attendance, leave, advances and salaries', '/employees', Users, 'info'),
      ].filter(Boolean),
    },
    {
      label: 'Pay and access',
      items: [
        item(perms.employeePaySheetsManage, 'Payroll', 'Monthly pay sheets', '/payroll', BadgeDollarSign, 'ok'),
        item(perms.roles, 'App access', 'Which apps each role opens', '/app-access', KeyRound),
        item(perms.users, 'Users', 'Who can sign in', '/settings/users', ShieldCheck),
      ].filter(Boolean),
    },
  ];
});
</script>
