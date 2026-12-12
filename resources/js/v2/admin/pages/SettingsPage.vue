<template>
  <div>
    <PageHeader title="Settings" subtitle="Gym details, plans, messages, devices and access" search />
    <div class="v2-page">
      <p class="v2-intro">
        Every setting in one place. Pick one to change it.
      </p>
      <div v-if="shown.length" class="v2-cols3">
        <section
          v-for="group in shown"
          :key="group.label"
          class="v2-card flush"
          :aria-label="group.label"
        >
          <h2 class="v2-group-title">
            {{ group.label }}
          </h2>
          <ListRow
            v-for="item in group.items"
            :key="item.to"
            :title="item.label"
            :sub="item.note"
            :to="item.to"
          >
            <template #lead>
              <LeadIcon :icon="item.icon" :tone="group.tone" />
            </template>
          </ListRow>
        </section>
      </div>
      <p v-else class="v2-empty">
        Your role has no settings to change.
      </p>
    </div>
  </div>
</template>

<script setup>
// Settings home, laid out as the design's Admin-Settings screen: six groups of
// rows in three columns. The current app's Settings tab only listed users;
// here all 19 settings screens have a link, each with the same permission check
// as the current app's menu (useNavigation.js).
import { computed } from 'vue';
import {
  BellRing, Building2, CalendarDays, ClipboardList, Cpu, CreditCard, FileText, KeyRound, Landmark,
  Megaphone, MessageCircle, Settings2, ShieldCheck, Smartphone, Terminal, Ticket, Users, WalletCards,
} from 'lucide-vue-next';
import { useAppContext } from '../../../spa/composables/useAppContext';
import LeadIcon from '../../common/components/LeadIcon.vue';
import ListRow from '../../common/components/ListRow.vue';
import PageHeader from '../../common/components/PageHeader.vue';

const ctx = useAppContext();

const groups = computed(() => {
  const p = ctx.permissions || {};
  const item = (show, label, note, to, icon) => (show ? { label, note, to, icon } : null);
  return [
    {
      label: 'Gym',
      tone: 'ac',
      items: [
        item(p.settingsGeneral, 'General', 'Gym name, logo, colours and formats', '/settings/general', Building2),
        item(p.settingsTerms ?? p.settingsGeneral, 'Terms and conditions', 'What members agree to when they join', '/settings/terms', FileText),
        item(p.settingsMemberReachable ?? p.settingsGeneral, 'Member reachable', 'How and when members are contacted', '/settings/member-reachable', Smartphone),
      ],
    },
    {
      label: 'Membership and payments',
      tone: 'ok',
      items: [
        item(p.paymentPlansManage, 'Payment plans', 'Membership plans and prices', '/settings/payments-plans', WalletCards),
        item(p.paymentMethodsManage, 'Payment methods', 'Cash, card, transfer and more', '/settings/payments-methods', CreditCard),
        // Accounts open from Money; they stay here only for people who cannot open Money.
        item(p.accountsManage && !p.accounts, 'Accounts', 'Cash, bank and card accounts', '/settings/accounts', Landmark),
        item(p.vouchersManage, 'Vouchers', 'Gift and discount vouchers', '/settings/vouchers', Ticket),
      ],
    },
    {
      label: 'Members and marketing',
      tone: 'new',
      items: [
        item(p.formsManage, 'Forms', 'Forms members fill in and sign', '/settings/forms', ClipboardList),
        item(p.events, 'Events', 'Classes, challenges and sign-ups', '/settings/events', CalendarDays),
        item(p.campaigns, 'Campaigns', 'Sign-up pages and offers', '/settings/campaigns', Megaphone),
      ],
    },
    {
      label: 'Messages and alerts',
      tone: 'warn',
      items: [
        item(p.notifications, 'Notifications', 'Messages sent to members', '/settings/notifications', BellRing),
        item(p.settingsConfiguration, 'Manager notifications', 'Alerts sent to managers', '/settings/manager-notifications', BellRing),
        item(p.settingsWhatsApp ?? p.settingsConfiguration ?? p.settingsGeneral, 'WhatsApp', 'WhatsApp messages and templates', '/settings/whatsapp', MessageCircle),
      ],
    },
    {
      label: 'Devices and system',
      tone: 'info',
      items: [
        item(p.settingsBiometric, 'Biometric', 'Door scanner, sync and door control', '/settings/biometric', Cpu),
        item(p.settingsLegacyTools, 'Manual commands', 'One-off maintenance jobs', '/settings/legacy-tools', Terminal),
        item(p.settingsConfiguration, 'Configuration', 'Advanced switches', '/settings/configuration', Settings2),
      ],
    },
    {
      label: 'Access',
      tone: 'nu',
      items: [
        item(p.users, 'Users', 'Who can sign in', '/settings/users', Users),
        item(p.roles, 'Roles', 'What each role can see and do', '/settings/roles', ShieldCheck),
        item(p.roles, 'App access', 'Which apps each role opens', '/app-access', KeyRound),
      ],
    },
  ];
});

const shown = computed(() => groups.value
  .map((group) => ({ ...group, items: group.items.filter(Boolean) }))
  .filter((group) => group.items.length));
</script>
