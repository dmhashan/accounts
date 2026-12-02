import { ClipboardPlus, Dumbbell, Home, Users } from 'lucide-vue-next';
import { bootRoleApp } from '../shared/boot';
import { legacyRoutes } from '../shared/legacyPages';

const HomePage = () => import('./pages/CoachHomePage.vue');
const MembersPage = () => import('./pages/CoachMembersPage.vue');
const MemberPage = () => import('./pages/CoachMemberPage.vue');
const CheckInPage = () => import('./pages/CoachCheckInPage.vue');
const MealPlanPage = () => import('./pages/CoachMealPlanPage.vue');

bootRoleApp({
    key: 'coach',
    name: 'Coach',
    routes: [
        { path: '/', component: HomePage, meta: { title: 'Today', screen: true } },
        { path: '/members', component: MembersPage, meta: { title: 'Members', screen: true } },
        { path: '/members/:id(\\d+)', component: MemberPage, meta: { title: 'Progress', screen: true } },
        { path: '/members/:id(\\d+)/check-in', component: CheckInPage, meta: { title: 'New check-in', screen: true } },
        { path: '/members/:id(\\d+)/meal-plan', component: MealPlanPage, meta: { title: 'Meal plan', screen: true } },
        ...legacyRoutes.workouts(),
    ],
    nav: (ctx) => {
        const p = ctx.permissions || {};
        return [
            { label: 'Today', to: '/', icon: Home },
            p.coachMembers && { label: 'Members', to: '/members', icon: Users, match: ['/members'] },
            p.workout && { label: 'Workouts', to: p.workoutPrograms ? '/workout' : '/workout/assignments', icon: Dumbbell, match: ['/workout'] },
        ].filter(Boolean);
    },
    quickActions: (ctx, router) => {
        const p = ctx.permissions || {};
        return [
            p.coachMembers && { id: 'check-in', label: 'New Check-in', icon: ClipboardPlus, color: 'green', handler: () => router.push({ path: '/members', query: { pick: 'check-in' } }) },
            p.workoutAssignments && { id: 'assign', label: 'Assign Workout', icon: Dumbbell, color: 'blue', handler: () => router.push('/workout/assignments/new') },
        ].filter(Boolean);
    },
});
