<script setup lang="ts">
import { ref } from 'vue';
import { RouterLink, RouterView } from 'vue-router';
import { useHotelAuth } from '../stores/hotelAuth';

const auth = useHotelAuth();
const menuOpen = ref(false);

function signOut() {
    auth.clearSession();
    window.location.assign('/');
}

function closeMenu() {
    menuOpen.value = false;
}
</script>

<template>
    <header class="site-header">
        <RouterLink
            class="brand"
            to="/"
            aria-label="Dwór Leśny — strona główna"
            @click="closeMenu"
        >
            <span class="brand-mark" aria-hidden="true">D</span>
            <span class="brand-name">Dwór Leśny</span>
        </RouterLink>
        <nav
            id="hotel-navigation"
            class="main-nav"
            :class="{ 'is-open': menuOpen }"
            aria-label="Nawigacja główna"
        >
            <RouterLink to="/#pokoje" @click="closeMenu">Pokoje</RouterLink>
            <RouterLink to="/#pakiety" @click="closeMenu">Pakiety</RouterLink>
            <RouterLink v-if="auth.isStaffOrSuperAdmin" to="/staff" @click="closeMenu">
                Panel personelu
            </RouterLink>
        </nav>
        <div class="header-account">
            <span v-if="auth.user" class="user-greeting">
                {{ auth.user.name }}
            </span>
            <button
                v-if="auth.user"
                class="button button-outline button-small"
                type="button"
                @click="signOut"
            >
                Wyloguj
            </button>
            <a v-else class="login-link" href="#konto">Zaloguj się</a>
        </div>
        <button
            class="nav-toggle"
            type="button"
            aria-controls="hotel-navigation"
            :aria-expanded="menuOpen"
            @click="menuOpen = !menuOpen"
        >
            {{ menuOpen ? 'Zamknij' : 'Menu' }}
        </button>
    </header>
    <main>
        <RouterView />
    </main>
    <footer class="site-footer">
        <RouterLink class="footer-brand" to="/">Dwór Leśny</RouterLink>
        <a href="/api/documentation">Dokumentacja API</a>
        <span>Zdjęcia: Unsplash</span>
    </footer>
</template>
