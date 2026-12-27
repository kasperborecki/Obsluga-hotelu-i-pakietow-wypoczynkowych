import { createRouter, createWebHistory } from 'vue-router';
import Home from './pages/Home.vue';
import ReservationDetails from './pages/ReservationDetails.vue';
import Staff from './pages/Staff.vue';

export const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: Home },
        { path: '/staff', name: 'staff', component: Staff },
        {
            path: '/reservations/:id',
            name: 'reservation',
            component: ReservationDetails,
            props: true,
        },
        { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
    scrollBehavior: (to) =>
        to.hash ? { el: to.hash, behavior: 'smooth' } : { top: 0 },
});
