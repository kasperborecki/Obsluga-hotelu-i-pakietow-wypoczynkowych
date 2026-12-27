<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import {
    HotelApiError,
    downloadReservationConfirmation,
    formatPrice,
    hotelRequest,
    type Reservation,
} from '../../lib/hotelApi';
import { useHotelAuth } from '../../stores/hotelAuth';

const props = defineProps<{ id: string }>();
const auth = useHotelAuth();
const reservation = ref<Reservation | null>(null);
const loading = ref(true);
const busy = ref(false);
const downloading = ref(false);
const error = ref('');
const downloadError = ref('');
const notice = ref('');
const canCancel = ref(false);

onMounted(loadReservation);

async function loadReservation() {
    loading.value = true;
    error.value = '';
    try {
        reservation.value = await hotelRequest<Reservation>(
            `/api/v1/reservations/${encodeURIComponent(props.id)}`,
        );
        canCancel.value =
            auth.user?.role === 'STAFF' ||
            auth.user?.role === 'SUPERADMIN' ||
            auth.user?.role === 'CLIENT';
    } catch (caught) {
        error.value =
            caught instanceof HotelApiError
                ? caught.message
                : 'Nie udało się pobrać rezerwacji.';
    } finally {
        loading.value = false;
    }
}

async function cancelReservation() {
    if (
        !reservation.value ||
        !window.confirm('Czy na pewno chcesz anulować tę rezerwację?')
    ) {
        return;
    }

    busy.value = true;
    error.value = '';
    notice.value = '';
    try {
        const result = await hotelRequest<Pick<Reservation, 'id' | 'status'>>(
            `/api/v1/reservations/${encodeURIComponent(props.id)}`,
            { method: 'DELETE' },
        );
        reservation.value.status = result.status;
        notice.value = 'Rezerwacja została anulowana.';
    } catch (caught) {
        error.value =
            caught instanceof HotelApiError
                ? caught.message
                : 'Nie udało się anulować rezerwacji.';
    } finally {
        busy.value = false;
    }
}

async function downloadConfirmation() {
    downloading.value = true;
    downloadError.value = '';
    try {
        await downloadReservationConfirmation(props.id);
    } catch (caught) {
        downloadError.value =
            caught instanceof HotelApiError
                ? caught.message
                : 'Nie udało się pobrać potwierdzenia.';
    } finally {
        downloading.value = false;
    }
}
</script>

<template>
    <section class="detail-page content-section">
        <RouterLink :to="auth.isStaffOrSuperAdmin ? '/staff' : '/'" class="back-link">{{
            auth.isStaffOrSuperAdmin ? 'Panel personelu' : 'Strona główna'
        }}</RouterLink>
        <div v-if="loading" class="loading-state" role="status">
            Pobieramy szczegóły rezerwacji…
        </div>
        <div v-else-if="error" class="notice notice-error" role="alert">
            {{ error }}
        </div>
        <article v-else-if="reservation" class="reservation-card">
            <div class="reservation-title">
                <div>
                    <p class="eyebrow">Szczegóły rezerwacji</p>
                    <h1>Rezerwacja {{ reservation.id }}</h1>
                </div>
                <span
                    class="status-state"
                    :class="
                        reservation.status === 'AKTYWNA'
                            ? 'status-active'
                            : 'status-cancelled'
                    "
                >
                    {{
                        reservation.status === 'AKTYWNA'
                            ? 'Aktywna'
                            : 'Anulowana'
                    }}
                </span>
            </div>
            <dl class="reservation-facts">
                <div>
                    <dt>Pokój</dt>
                    <dd>{{ reservation.roomId }}</dd>
                </div>
                <div>
                    <dt>Przyjazd</dt>
                    <dd>{{ reservation.checkIn }}</dd>
                </div>
                <div>
                    <dt>Wyjazd</dt>
                    <dd>{{ reservation.checkOut }}</dd>
                </div>
                <div>
                    <dt>Goście</dt>
                    <dd>{{ reservation.guests }}</dd>
                </div>
                <div>
                    <dt>Łączna cena</dt>
                    <dd>
                        {{
                            formatPrice(
                                reservation.totalPrice,
                                reservation.currency,
                            )
                        }}
                    </dd>
                </div>
                <div v-if="reservation.packageId">
                    <dt>Pakiet</dt>
                    <dd>{{ reservation.packageId }}</dd>
                </div>
            </dl>
            <div v-if="reservation.guest" class="guest-summary">
                <h2>Dane gościa</h2>
                <p>
                    {{ reservation.guest.firstName }}
                    {{ reservation.guest.lastName }}
                </p>
                <p>
                    {{ reservation.guest.email }} ·
                    {{ reservation.guest.phone }}
                </p>
            </div>
            <p v-if="notice" class="notice notice-success" role="status">
                {{ notice }}
            </p>
            <p v-if="error" class="notice notice-error" role="alert">
                {{ error }}
            </p>
            <p v-if="downloadError" class="notice notice-error" role="alert">
                {{ downloadError }}
            </p>
            <button
                class="button button-outline"
                type="button"
                :disabled="downloading"
                @click="downloadConfirmation"
            >
                {{ downloading ? 'Pobieram…' : 'Pobierz potwierdzenie PDF' }}
            </button>
            <button
                v-if="canCancel && reservation.status === 'AKTYWNA'"
                class="button button-danger"
                type="button"
                :disabled="busy"
                @click="cancelReservation"
            >
                {{ busy ? 'Anuluję…' : 'Anuluj rezerwację' }}
            </button>
        </article>
    </section>
</template>
