<template>
  <div class="v2-page">
    <PageHeader title="Reports" subtitle="Pick a report. Each opens with today's numbers." />
    <HubTiles :groups="groups" empty-text="Your role has no reports." />
  </div>
</template>

<script setup>
// Reports hub (v2 design: Reports). Each report is the current app's screen at the
// same path, shown with the same permission check as its menu.
import { computed } from 'vue';
import { Activity, BarChart3, FileClock, LineChart, Package, PieChart, TrendingUp, UserSearch, Users } from 'lucide-vue-next';
import { useAppContext } from '../../../spa/composables/useAppContext';
import HubTiles from '../../common/components/HubTiles.vue';
import PageHeader from '../../common/components/PageHeader.vue';

const ctx = useAppContext();

const groups = computed(() => {
  const p = ctx.permissions || {};
  const item = (show, label, note, to, icon, tone = '') => (show ? { label, note, to, icon, tone } : null);
  return [
    {
      label: 'Money',
      items: [
        item(p.reportsDailySummary, 'Daily summary', 'Close a day and count the cash', '/reports/daily-summary', FileClock, 'warn'),
        item(p.reportsDailySummary, 'Past daily summaries', 'Every closed day', '/reports/daily-summary/history', FileClock),
        item(p.reportsRealProfit, 'Real profit', 'Income less every cost, by month', '/reports/real-profit', TrendingUp, 'ok'),
        item(p.stats, 'Sales stats', 'What sells, and when', '/stats', LineChart, 'info'),
      ].filter(Boolean),
    },
    {
      label: 'Members',
      items: [
        item(p.reportsMemberAnalysis, 'Member analysis', 'Joins, renewals and drop-offs', '/reports/member-analysis', UserSearch, 'new'),
        item(p.reportsStatistics, 'Statistics', 'Members, visits and payments over time', '/reports', BarChart3, 'new'),
        item(p.reportsCustomers, 'Customers', 'Who buys and how much', '/reports/customers', Users, 'new'),
        item(p.activity, 'Activity log', 'Who changed what', '/activity', Activity),
      ].filter(Boolean),
    },
    {
      label: 'Stock',
      items: [
        item(p.reportsProducts, 'Products', 'Sales and stock by product', '/reports/products', Package, 'info'),
        item(p.inventoryAudit, 'Stock audit', 'Every stock change', '/inventory/audit', PieChart, 'info'),
      ].filter(Boolean),
    },
  ];
});
</script>
