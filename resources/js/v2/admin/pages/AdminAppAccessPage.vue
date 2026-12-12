<template>
  <div>
    <PageHeader
      title="App access"
      subtitle="Who can sign in to which app. The full app (/#/) stays open to everyone as today."
      back="/settings"
      back-label="Back to settings"
    >
      <RouterLink v-if="p.roles" to="/settings/roles" class="v2-btn">
        All permissions
      </RouterLink>
    </PageHeader>

    <div class="v2-body">
      <p v-if="loadError" class="v2-error">
        {{ loadError }}
      </p>

      <div class="v2-grid-3 v2-stack-sm" style="gap: 12px">
        <div v-for="app in apps" :key="app.key" class="v2-card">
          <div style="display: flex; align-items: center; gap: 8px">
            <span class="v2-app-dot" :style="{ background: COLORS[app.key] }" />
            <span class="v2-strong">{{ app.label }}</span>
            <span class="v2-chip" style="margin-left: auto">{{ app.path }}</span>
          </div>
          <div class="v2-stat-value">
            {{ app.people }} {{ app.people === 1 ? 'person' : 'people' }}
          </div>
          <div class="v2-stat-note">
            {{ app.description }}
          </div>
        </div>
      </div>

      <section class="v2-card" aria-labelledby="roles-title">
        <div class="v2-card-head">
          <div>
            <h2 id="roles-title" class="v2-card-title">
              Roles
            </h2>
            <p class="v2-card-sub">
              Turn an app on for a role. People with that role see it on the app switcher.
            </p>
          </div>
        </div>
        <div v-if="loading" class="v2-skeleton" style="height: 180px" />
        <div v-else class="v2-table-wrap">
          <table class="v2-table" style="min-width: 520px" aria-label="App access by role">
            <thead>
              <tr>
                <th>
                  Role
                </th>
                <th>
                  People
                </th>
                <th v-for="app in apps" :key="app.key" style="text-align: center">
                  {{ app.label }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="role in roles" :key="role.id">
                <td>
                  <div class="v2-strong">
                    {{ role.name }}
                  </div>
                  <div class="v2-sm v2-muted">
                    {{ roleNote(role) }}
                  </div>
                </td>
                <td class="num">
                  {{ role.users_count }}
                </td>
                <template v-if="role.is_member_role">
                  <td :colspan="apps.length" class="v2-sm v2-muted" style="text-align: center">
                    Members sign in to /member with their phone
                  </td>
                </template>
                <td v-for="app in role.is_member_role ? [] : apps" :key="app.key" style="text-align: center">
                  <button
                    type="button"
                    role="switch"
                    class="v2-switch"
                    :class="{ 'is-on': role.apps[app.key] }"
                    :aria-checked="role.apps[app.key] ? 'true' : 'false'"
                    :aria-label="`${app.label} app for ${role.name}`"
                    :disabled="role.locked || !canEdit || busyKey === `${role.id}-${app.key}`"
                    @click="toggle(role, app.key)"
                  />
                </td>
              </tr>
            </tbody>
          </table>
          <p v-if="saveError" class="v2-error" style="margin-top: 12px">
            {{ saveError }}
          </p>
          <p v-if="!canEdit" class="v2-sm v2-muted" style="margin: 12px 0 0">
            You can see app access but not change it.
          </p>
        </div>
      </section>

      <section class="v2-card flush" aria-labelledby="coaches-title">
        <div class="v2-card-head">
          <div>
            <h2 id="coaches-title" class="v2-card-title">
              Coaches and their members
            </h2>
            <p class="v2-card-sub">
              Coaches take members on from the Coach app. Anyone with the Coach app counts as a coach.
            </p>
          </div>
        </div>
        <DataTable
          :columns="coachColumns"
          :rows="coaches"
          :loading="loading"
          empty="No coaches yet. Turn on the Coach app for your trainers' role."
          label="Coaches"
        >
          <template #cell-name="{ row: coach }">
            <span class="v2-dtable-who">
              <span class="v2-mini-avatar v2-hide-sm" style="background: #d1fae5; color: #065f46">{{ initials(coach.name) }}</span>
              <span class="v2-dtable-who-text">
                <b>{{ coach.name }}</b>
                <small class="v2-only-sm">{{ coach.role }}</small>
              </span>
            </span>
          </template>
          <template #cell-members_count="{ row: coach }">
            <span class="v2-chip" :class="coach.members_count ? 'ok' : ''">{{ coach.members_count }} members</span>
          </template>
        </DataTable>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { apiRequest } from '../../../spa/composables/useApiClient';
import { useAppContext } from '../../../spa/composables/useAppContext';
import DataTable from '../../common/components/DataTable.vue';
import PageHeader from '../../common/components/PageHeader.vue';
import { errorMessage, initials } from '../../common/format';

const COLORS = { staff: '#b91c1c', admin: '#4338ca', coach: '#047857' };

const ctx = useAppContext();
const p = computed(() => ctx.permissions || {});
const loading = ref(true);
const coachColumns = [
  { key: 'name', label: 'Coach' },
  { key: 'role', label: 'Role', hide: 'sm' },
  { key: 'members_count', label: 'Members', align: 'end' },
];
const loadError = ref('');
const saveError = ref('');
const busyKey = ref('');
const apps = ref([]);
const roles = ref([]);
const coaches = ref([]);
const canEdit = ref(false);

function roleNote(role) {
  if (role.locked) return 'Has every app. Cannot be changed.';
  return role.description || '';
}

async function load() {
  loading.value = true;
  loadError.value = '';
  try {
    const response = await apiRequest('/api/admin/app-access');
    apps.value = response.apps || [];
    roles.value = response.roles || [];
    coaches.value = response.coaches || [];
    canEdit.value = Boolean(response.can_edit);
  } catch (error) {
    loadError.value = errorMessage(error, 'Could not load app access.');
  } finally {
    loading.value = false;
  }
}

async function toggle(role, appKey) {
  const enabled = !role.apps[appKey];
  busyKey.value = `${role.id}-${appKey}`;
  saveError.value = '';
  role.apps[appKey] = enabled;
  try {
    await apiRequest(`/api/admin/app-access/${role.id}`, { method: 'put', data: { app: appKey, enabled } });
    const fresh = await apiRequest('/api/admin/app-access');
    apps.value = fresh.apps || apps.value;
    coaches.value = fresh.coaches || coaches.value;
  } catch (error) {
    role.apps[appKey] = !enabled;
    saveError.value = errorMessage(error, 'Could not change app access.');
  } finally {
    busyKey.value = '';
  }
}

onMounted(load);
</script>
