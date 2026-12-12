<template>
  <div class="v2-page">
    <PageHeader title="Settings" subtitle="Every setting in one place, grouped by what it is for" />
    <HubTiles :groups="groups" empty-text="Your role has no settings to change." />
  </div>
</template>

<script setup>
// Settings home (v2 design: Settings home). The current app's Settings tab only
// listed users and roles; here all 19 settings screens have a link, each shown
// with the same permission check as the current app's menu (useNavigation.js).
import { computed } from 'vue';
import {
  BellRing, Building2, CalendarDays, ClipboardList, Cpu, CreditCard, FileText, KeyRound, Landmark,
  Megaphone, MessageCircle, Settings2, ShieldCheck, Smartphone, Terminal, Ticket, UserCog, Users, WalletCards,
} from 'lucide-vue-next';
import { useAppContext } from '../../../spa/composables/useAppContext';
import HubTiles from '../../common/components/HubTiles.vue';
import PageHeader from '../../common/components/PageHeader.vue';

const ctx = useAppContext();

const groups = computed(() => {
  const p = ctx.permissions || {};
  const item = (show, label, note, to, icon, tone = '') => (show ? { label, note, to, icon, tone } : null);
  return [
    {
      label: 'Business',
      items: [
        item(p.settingsGeneral, 'General', 'Gym name, logo, colours and formats', '/settings/general', Building2, 'info'),
        item(p.settingsTerms ?? p.settingsGeneral, 'Terms and conditions', 'What members agree to when they join', '/settings/terms', FileText, 'info'),
        item(p.settingsMemberReachable ?? p.settingsGeneral, 'Member reach', 'How and when members are contacted', '/settings/member-reachable', Smartphone, 'info'),
        item(p.settingsWhatsApp ?? p.settingsConfiguration ?? p.settingsGeneral, 'WhatsApp', 'WhatsApp messages and templates', '/settings/whatsapp', MessageCircle, 'ok'),
        item(p.settingsConfiguration, 'Manager notifications', 'Alerts sent to managers', '/settings/manager-notifications', BellRing, 'warn'),
      ].filter(Boolean),
    },
    {
      label: 'People and access',
      items: [
        item(p.users, 'Users', 'Who can sign in', '/settings/users', Users),
        item(p.roles, 'Roles', 'What each role can see and do', '/settings/roles', ShieldCheck),
        item(p.roles, 'App access', 'Which apps each role opens', '/app-access', KeyRound),
      ].filter(Boolean),
    },
    {
      label: 'Money',
      items: [
        item(p.accountsManage, 'Accounts', 'Cash, bank and card accounts', '/settings/accounts', Landmark, 'ok'),
        item(p.paymentPlansManage, 'Payment plans', 'Membership plans and prices', '/settings/payments-plans', WalletCards, 'ok'),
        item(p.paymentMethodsManage, 'Payment methods', 'Cash, card, transfer and more', '/settings/payments-methods', CreditCard, 'ok'),
      ].filter(Boolean),
    },
    {
      label: 'Members and marketing',
      items: [
        item(p.notifications, 'Notifications', 'Messages sent to members', '/settings/notifications', BellRing, 'new'),
        item(p.events, 'Events', 'Classes, challenges and sign-ups', '/settings/events', CalendarDays, 'new'),
        item(p.vouchersManage, 'Vouchers', 'Gift and discount vouchers', '/settings/vouchers', Ticket, 'new'),
        item(p.formsManage, 'Forms', 'Forms members fill in and sign', '/settings/forms', ClipboardList, 'new'),
        item(p.campaigns, 'Campaigns', 'Sign-up pages and offers', '/settings/campaigns', Megaphone, 'new'),
      ].filter(Boolean),
    },
    {
      label: 'Devices',
      items: [
        item(p.settingsBiometric, 'Biometric device', 'Door scanner, sync and door control', '/settings/biometric', Cpu, 'bad'),
      ].filter(Boolean),
    },
    {
      label: 'System',
      items: [
        item(p.settingsConfiguration, 'Configuration', 'Advanced switches', '/settings/configuration', Settings2),
        item(p.settingsLegacyTools, 'Manual commands', 'One-off maintenance jobs', '/settings/legacy-tools', Terminal),
        item(p.users && p.roles, 'Users and roles together', 'The full list in one screen', '/settings', UserCog),
      ].filter(Boolean),
    },
  ];
});
</script>
