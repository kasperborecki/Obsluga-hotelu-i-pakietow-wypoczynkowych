<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { HotelApiError, formatPrice, hotelRequest } from '../../lib/hotelApi';
import { useHotelAuth } from '../../stores/hotelAuth';

interface StaffReservation {
    id: string;
    status: string;
    roomId: string;
    checkIn: string;
    checkOut: string;
    guests: number;
    totalPrice: number;
    currency: string;
}

const auth = useHotelAuth();
const router = useRouter();
const reservations = ref<StaffReservation[]>([]);
const search = ref('');
const loading = ref(false);
const error = ref('');
const hasSearched = ref(false);

onMounted(() => {
    if (auth.isStaffOrSuperAdmin) {
        void findReservations();
    }
});

async function findReservations() {
    if (!auth.isStaffOrSuperAdmin) {
        return;
    }
    loading.value = true;
    error.value = '';
    hasSearched.value = true;
    try {
        const query = new URLSearchParams();
        if (search.value.trim()) {
            query.set('search', search.value.trim());
        }
        const queryString = query.toString();
        const suffix = queryString ? `?${queryString}` : '';
        const response = await hotelRequest<{ items: StaffReservation[] }>(
            `/api/v1/staff/reservations${suffix}`,
        );
        reservations.value = response.items;
    } catch (caught) {
        error.value =
            caught instanceof HotelApiError
                ? caught.message
                : 'Nie udało się pobrać rezerwacji.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <section class="staff-page content-section">
        <div class="staff-heading">
            <div>
                <h1>Rezerwacje</h1>
                <p>Szukaj po identyfikatorze rezerwacji lub numerze pokoju.</p>
            </div>
            <RouterLink to="/" class="text-button">Widok gościa</RouterLink>
        </div>
        <div
            v-if="!auth.token || !auth.isStaffOrSuperAdmin"
            class="notice notice-error"
            role="alert"
        >
            Ta sekcja jest dostępna wyłącznie dla personelu.
            <RouterLink to="/#konto"> Zaloguj się na konto STAFF.</RouterLink>
        </div>
        <template v-else>
            <form class="staff-search" @submit.prevent="findReservations">
                <label class="field"
                    ><span>Identyfikator lub numer pokoju</span
                    ><input
                        v-model="search"
                        placeholder="ID rezerwacji lub pokój"
                /></label>
                <button
                    class="button button-primary"
                    type="submit"
                    :disabled="loading"
                >
                    {{ loading ? 'Szukam…' : 'Szukaj' }}
                </button>
            </form>
            <p v-if="error" class="notice notice-error" role="alert">
                {{ error }}
            </p>
            <div v-if="loading" class="loading-state" role="status">
                Pobieramy rezerwacje…
            </div>
            <div
                v-else-if="hasSearched && !reservations.length"
                class="empty-state"
            >
                <h2>Nie znaleziono rezerwacji</h2>
                <p>Usuń filtr albo sprawdź numer pokoju.</p>
            </div>
            <div v-else class="staff-table-wrap">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th>Rezerwacja</th>
                            <th>Pokój</th>
                            <th>Termin</th>
                            <th>Goście</th>
                            <th>Status</th>
                            <th>Cena</th>
                            <th><span class="sr-only">Szczegóły</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in reservations" :key="item.id">
                            <td data-label="Rezerwacja">{{ item.id }}</td>
                            <td data-label="Pokój">{{ item.roomId }}</td>
                            <td data-label="Termin">
                                {{ item.checkIn }} – {{ item.checkOut }}
                            </td>
                            <td data-label="Goście">{{ item.guests }}</td>
                            <td data-label="Status">
                                <span
                                    class="status-state"
                                    :class="
                                        item.status === 'AKTYWNA'
                                            ? 'status-active'
                                            : 'status-cancelled'
                                    "
                                    >{{
                                        item.status === 'AKTYWNA'
                                            ? 'Aktywna'
                                            : 'Anulowana'
                                    }}</span
                                >
                            </td>
                            <td data-label="Cena">
                                {{
                                    formatPrice(item.totalPrice, item.currency)
                                }}
                            </td>
                            <td>
                                <button
                                    class="text-button"
                                    type="button"
                                    @click="
                                        router.push({
                                            name: 'reservation',
                                            params: { id: item.id },
                                        })
                                    "
                                >
                                    Otwórz
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </section>
</template>
