import { defineStore } from 'pinia';

export interface HotelUser {
    name: string;
    role: 'CLIENT' | 'STAFF' | 'SUPERADMIN';
}

interface AuthResponse {
    access_token: string;
    user: HotelUser;
}

const TOKEN_KEY = 'hotel.access_token';
const USER_KEY = 'hotel.user';

function readUser(): HotelUser | null {
    try {
        const value = sessionStorage.getItem(USER_KEY);
        return value ? (JSON.parse(value) as HotelUser) : null;
    } catch {
        return null;
    }
}

export const useHotelAuth = defineStore('hotelAuth', {
    state: () => ({
        token:
            typeof sessionStorage === 'undefined'
                ? null
                : sessionStorage.getItem(TOKEN_KEY),
        user: typeof sessionStorage === 'undefined' ? null : readUser(),
    }),
    getters: {
        isStaff: (state) => state.user?.role === 'STAFF',
        isStaffOrSuperAdmin: (state) =>
            state.user?.role === 'STAFF' || state.user?.role === 'SUPERADMIN',
    },
    actions: {
        setSession(response: AuthResponse) {
            this.token = response.access_token;
            this.user = response.user;
            sessionStorage.setItem(TOKEN_KEY, response.access_token);
            sessionStorage.setItem(USER_KEY, JSON.stringify(response.user));
        },
        clearSession() {
            this.token = null;
            this.user = null;
            sessionStorage.removeItem(TOKEN_KEY);
            sessionStorage.removeItem(USER_KEY);
        },
    },
});
