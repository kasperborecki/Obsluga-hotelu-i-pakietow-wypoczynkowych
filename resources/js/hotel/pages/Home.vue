<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import {
    HotelApiError,
    formatPrice,
    hotelRequest,
    type HotelPackage,
    type Room,
} from '../../lib/hotelApi';
import { useHotelAuth } from '../../stores/hotelAuth';

interface GuestForm {
    firstName: string;
    lastName: string;
    email: string;
    phone: string;
}

const auth = useHotelAuth();
const router = useRouter();
const rooms = ref<Room[]>([]);
const packages = ref<HotelPackage[]>([]);
const availableRooms = ref<Room[] | null>(null);
const loadingCatalog = ref(true);
const loadingAvailability = ref(false);
const bookingRoom = ref<Room | null>(null);
const bookingDialog = ref<HTMLDialogElement | null>(null);
const busyBooking = ref(false);
const catalogError = ref('');
const formError = ref('');
const availabilityError = ref('');
const authError = ref('');
const accountMode = ref<'login' | 'register'>('login');
const accountBusy = ref(false);
const accountSuccess = ref('');
const accountPrompt = ref('');
const today = new Date();
const tomorrow = new Date(today);
tomorrow.setDate(today.getDate() + 1);
const dayAfter = new Date(today);
dayAfter.setDate(today.getDate() + 2);
const roomImages = ['/images/room-1.jpg', '/images/room-2.jpg'];
const packageImage = '/images/spa.jpg';
const heroImage = '/images/hotel-hero.jpg';
const isoDate = (date: Date) => {
    const localDate = new Date(
        date.getTime() - date.getTimezoneOffset() * 60000,
    );
    return localDate.toISOString().slice(0, 10);
};
const search = reactive({
    from: isoDate(tomorrow),
    to: isoDate(dayAfter),
    guests: 2,
});
const guest = reactive<GuestForm>({
    firstName: '',
    lastName: '',
    email: '',
    phone: '',
});
const booking = reactive({
    packageId: '',
    voucherCode: '',
});
const bookablePackages = computed(() => {
    const nights = Math.round(
        (new Date(`${search.to}T00:00:00`).getTime() -
            new Date(`${search.from}T00:00:00`).getTime()) /
            86400000,
    );
    return packages.value.filter((item) => item.durationDays === nights);
});
const account = reactive({
    name: '',
    email: '',
    password: '',
});

onMounted(loadCatalog);

watch(bookingRoom, async (room) => {
    if (room) {
        await nextTick();
        bookingDialog.value?.showModal();
    } else if (bookingDialog.value?.open) {
        bookingDialog.value.close();
    }
});

async function loadCatalog() {
    loadingCatalog.value = true;
    catalogError.value = '';
    try {
        const [roomResponse, packageResponse] = await Promise.all([
            hotelRequest<{ items: Room[] }>('/api/v1/rooms'),
            hotelRequest<{ items: HotelPackage[] }>('/api/v1/packages'),
        ]);
        rooms.value = roomResponse.items;
        packages.value = packageResponse.items;
    } catch (error) {
        catalogError.value = messageFor(error);
    } finally {
        loadingCatalog.value = false;
    }
}

async function searchAvailability() {
    loadingAvailability.value = true;
    availabilityError.value = '';
    availableRooms.value = null;
    try {
        const query = new URLSearchParams({
            from: search.from,
            to: search.to,
            guests: String(search.guests),
        });
        const response = await hotelRequest<{ items: Room[] }>(
            `/api/v1/availability?${query.toString()}`,
        );
        availableRooms.value = response.items;
        document
            .querySelector('#wyniki')
            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (error) {
        availabilityError.value = messageFor(error);
    } finally {
        loadingAvailability.value = false;
    }
}

function beginBooking(room: Room) {
    formError.value = '';
    booking.packageId = '';
    booking.voucherCode = '';
    if (!auth.token) {
        accountMode.value = 'login';
        accountPrompt.value = 'Zaloguj się, aby dokończyć rezerwację.';
        document
            .querySelector('#konto')
            ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }
    bookingRoom.value = room;
}

async function submitBooking() {
    if (!bookingRoom.value || !auth.token) {
        return;
    }
    busyBooking.value = true;
    formError.value = '';
    try {
        const reservation = await hotelRequest<{ id: string }>(
            '/api/v1/reservations',
            {
                method: 'POST',
                body: JSON.stringify({
                    roomId: bookingRoom.value.id,
                    checkIn: search.from,
                    checkOut: search.to,
                    guests: Number(search.guests),
                    guest: { ...guest },
                    ...(booking.packageId
                        ? { packageId: booking.packageId }
                        : {}),
                    ...(booking.voucherCode
                        ? { voucherCode: booking.voucherCode }
                        : {}),
                }),
            },
        );
        bookingRoom.value = null;
        await router.push({
            name: 'reservation',
            params: { id: reservation.id },
        });
    } catch (error) {
        formError.value = messageFor(error);
    } finally {
        busyBooking.value = false;
    }
}

async function submitAccount() {
    accountBusy.value = true;
    authError.value = '';
    accountSuccess.value = '';
    accountPrompt.value = '';
    try {
        const endpoint =
            accountMode.value === 'register'
                ? '/api/auth/register'
                : '/api/auth/login';
        const payload =
            accountMode.value === 'register'
                ? {
                      name: account.name,
                      email: account.email,
                      password: account.password,
                  }
                : { email: account.email, password: account.password };
        const response = await hotelRequest<{
            access_token: string;
            user: { name: string; role: 'CLIENT' | 'STAFF' | 'SUPERADMIN' };
        }>(endpoint, { method: 'POST', body: JSON.stringify(payload) });
        auth.setSession(response);
        account.name = '';
        account.password = '';
        accountSuccess.value = `Witaj, ${response.user.name}. Możesz teraz zarezerwować pobyt.`;
        if (response.user.role === 'STAFF' || response.user.role === 'SUPERADMIN') {
            await router.push({ name: 'staff' });
        }
    } catch (error) {
        authError.value = messageFor(error);
    } finally {
        accountBusy.value = false;
    }
}

function messageFor(error: unknown): string {
    if (error instanceof HotelApiError) {
        return error.message;
    }
    return 'Wystąpił nieoczekiwany błąd. Spróbuj ponownie.';
}
</script>

<template>
    <section id="dostepnosc" class="hero">
        <div class="hero-copy">
            <p class="eyebrow">Dwór Leśny</p>
            <h1>Znajdź pokój na swój pobyt.</h1>
            <p class="hero-description">
                Sprawdź wolne terminy, porównaj pokoje i wybierz pakiet dla
                siebie.
            </p>
            <figure class="hero-photo">
                <img
                    :src="heroImage"
                    alt="Widok hotelowego ogrodu i elewacji"
                    width="660"
                    height="300"
                    fetchpriority="high"
                />
            </figure>
        </div>
        <form class="availability-form" @submit.prevent="searchAvailability">
            <h2>Sprawdź dostępność</h2>
            <label class="field">
                <span>Przyjazd</span>
                <input
                    v-model="search.from"
                    aria-label="Data przyjazdu"
                    type="date"
                    required
                />
            </label>
            <label class="field">
                <span>Wyjazd</span>
                <input
                    v-model="search.to"
                    aria-label="Data wyjazdu"
                    type="date"
                    :min="search.from"
                    required
                />
            </label>
            <label class="field guests-field">
                <span>Goście</span>
                <input
                    v-model.number="search.guests"
                    aria-label="Liczba gości"
                    type="number"
                    min="1"
                    step="1"
                    required
                />
            </label>
            <button
                class="button button-primary search-button"
                type="submit"
                :disabled="loadingAvailability"
            >
                {{ loadingAvailability ? 'Sprawdzam…' : 'Sprawdź dostępność' }}
            </button>
        </form>
        <p v-if="availabilityError" class="notice notice-error" role="alert">
            {{ availabilityError }}
        </p>
    </section>

    <section id="wyniki" class="content-section rooms-section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Pokoje</p>
                <h2>
                    {{
                        availableRooms === null
                            ? 'Wybierz pokój'
                            : 'Dostępne w wybranym terminie'
                    }}
                </h2>
            </div>
        </div>
        <div
            v-if="loadingCatalog"
            class="room-list"
            role="status"
            aria-label="Ładowanie pokoi"
        >
            <div
                v-for="row in 3"
                :key="row"
                class="room-skeleton"
                aria-hidden="true"
            >
                <span></span><span></span><span></span>
            </div>
        </div>
        <div v-else-if="catalogError" class="notice notice-error" role="alert">
            {{ catalogError }}
        </div>
        <div
            v-else-if="(availableRooms ?? rooms).length === 0"
            class="empty-state"
        >
            <h3>Brak wolnych pokoi w tych terminach</h3>
            <a href="#dostepnosc">Zmień daty lub liczbę gości</a>
        </div>
        <div v-else class="room-list">
            <article
                v-for="(room, index) in availableRooms ?? rooms"
                :key="room.id"
                class="room-row"
            >
                <img
                    class="room-photo"
                    :src="roomImages[index % roomImages.length]"
                    :alt="`Pokój ${room.number}`"
                    width="112"
                    height="72"
                    loading="lazy"
                />
                <div class="room-key" aria-hidden="true">
                    <span>pokój</span>
                    <strong>{{ room.number }}</strong>
                </div>
                <div class="room-description">
                    <h3>{{ room.type.replaceAll('_', ' ') }}</h3>
                    <p>
                        {{ room.capacity }}
                        {{ room.capacity === 1 ? 'osoba' : 'osoby' }}
                    </p>
                    <p v-if="room.amenities.length" class="room-amenities">
                        {{ room.amenities.join(' · ') }}
                    </p>
                </div>
                <p class="room-price">
                    <strong>{{
                        formatPrice(room.pricePerNight, room.currency)
                    }}</strong>
                    <span>za noc</span>
                </p>
                <button
                    class="text-button"
                    type="button"
                    @click="beginBooking(room)"
                >
                    Wybierz
                </button>
            </article>
        </div>
    </section>

    <section id="pakiety" class="packages-section">
        <div class="content-section package-content">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Pakiety</p>
                    <h2>Usługi na czas pobytu</h2>
                </div>
            </div>
            <div v-if="loadingCatalog" class="loading-state" role="status">
                Ładowanie pakietów…
            </div>
            <div v-else-if="packages.length" class="package-list">
                <article
                    v-for="item in packages"
                    :key="item.id"
                    class="package-row"
                >
                    <img
                        class="package-photo"
                        :src="packageImage"
                        :alt="`Pakiet ${item.name}`"
                        width="112"
                        height="72"
                        loading="lazy"
                    />
                    <div class="package-description">
                        <h3>{{ item.name }}</h3>
                        <p>{{ item.description }}</p>
                        <p v-if="item.services.length" class="package-services">
                            {{ item.services.join(' · ') }}
                        </p>
                    </div>
                    <div class="package-price">
                        <span>{{ item.durationDays }} dni</span>
                        <strong>{{
                            formatPrice(item.price, item.currency)
                        }}</strong>
                        <span>za pobyt</span>
                    </div>
                </article>
            </div>
            <p v-else-if="!catalogError" class="empty-inline">
                Aktualnie nie mamy aktywnych pakietów.
            </p>
        </div>
    </section>

    <section id="konto" class="account-section">
        <div class="account-intro">
            <p class="eyebrow">Konto klienta</p>
            <h2>Zaloguj się przed rezerwacją</h2>
            <p>Konto pozwala utworzyć rezerwację i wyświetlić jej szczegóły.</p>
        </div>
        <div class="account-card">
            <div
                class="account-tabs"
                role="tablist"
                aria-label="Logowanie lub rejestracja"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="accountMode === 'login'"
                    :class="{ active: accountMode === 'login' }"
                    @click="accountMode = 'login'"
                >
                    Logowanie
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="accountMode === 'register'"
                    :class="{ active: accountMode === 'register' }"
                    @click="accountMode = 'register'"
                >
                    Nowe konto
                </button>
            </div>
            <p v-if="auth.user" class="account-signed-in">
                Zalogowano jako <strong>{{ auth.user.name }}</strong>.
            </p>
            <p v-if="accountPrompt" class="notice notice-info" role="status">
                {{ accountPrompt }}
            </p>
            <form
                v-if="!auth.user"
                class="account-form"
                @submit.prevent="submitAccount"
            >
                <label v-if="accountMode === 'register'" class="field">
                    <span>Imię i nazwisko</span>
                    <input
                        v-model="account.name"
                        autocomplete="name"
                        required
                        minlength="2"
                    />
                </label>
                <label class="field">
                    <span>Adres e-mail</span>
                    <input
                        v-model="account.email"
                        type="email"
                        autocomplete="email"
                        required
                    />
                </label>
                <label class="field">
                    <span>Hasło</span>
                    <input
                        v-model="account.password"
                        type="password"
                        :autocomplete="
                            accountMode === 'login'
                                ? 'current-password'
                                : 'new-password'
                        "
                        :minlength="accountMode === 'register' ? 12 : undefined"
                        required
                    />
                    <small v-if="accountMode === 'register'"
                        >Minimum 12 znaków.</small
                    >
                </label>
                <p v-if="authError" class="notice notice-error" role="alert">
                    {{ authError }}
                </p>
                <p
                    v-if="accountSuccess"
                    class="notice notice-success"
                    role="status"
                >
                    {{ accountSuccess }}
                </p>
                <button
                    class="button button-primary button-full"
                    type="submit"
                    :disabled="accountBusy"
                >
                    {{
                        accountBusy
                            ? 'Chwileczkę…'
                            : accountMode === 'login'
                              ? 'Zaloguj się'
                              : 'Utwórz konto'
                    }}
                </button>
            </form>
            <div v-if="auth.user" class="account-shortcuts">
                <RouterLink v-if="auth.isStaffOrSuperAdmin" to="/staff" class="text-button"
                    >Otwórz panel personelu</RouterLink
                >
                <span v-else>Wybierz pokój, aby rozpocząć rezerwację.</span>
            </div>
        </div>
    </section>

    <dialog
        v-if="bookingRoom"
        ref="bookingDialog"
        class="booking-dialog"
        aria-labelledby="booking-title"
        @close="bookingRoom = null"
    >
        <button
            class="dialog-close"
            type="button"
            aria-label="Zamknij formularz"
            @click="bookingDialog?.close()"
        >
            ×
        </button>
        <p class="eyebrow">JESZCZE TYLKO CHWILA</p>
        <h2 id="booking-title">Rezerwacja pokoju {{ bookingRoom.number }}</h2>
        <p class="dialog-summary">
            {{ search.from }} — {{ search.to }} · {{ search.guests }} gości
        </p>
        <form class="booking-form" @submit.prevent="submitBooking">
            <div class="form-pair">
                <label class="field"
                    ><span>Imię</span
                    ><input
                        v-model="guest.firstName"
                        autocomplete="given-name"
                        required
                /></label>
                <label class="field"
                    ><span>Nazwisko</span
                    ><input
                        v-model="guest.lastName"
                        autocomplete="family-name"
                        required
                /></label>
            </div>
            <label class="field"
                ><span>E-mail</span
                ><input
                    v-model="guest.email"
                    type="email"
                    autocomplete="email"
                    required
            /></label>
            <label class="field"
                ><span>Telefon</span
                ><input
                    v-model="guest.phone"
                    type="tel"
                    autocomplete="tel"
                    required
            /></label>
            <label class="field"
                ><span>Pakiet (opcjonalnie)</span>
                <select v-model="booking.packageId">
                    <option value="">Bez pakietu</option>
                    <option
                        v-for="item in bookablePackages"
                        :key="item.id"
                        :value="item.id"
                    >
                        {{ item.name }} · {{ item.durationDays }} dni
                    </option>
                </select>
            </label>
            <label class="field"
                ><span>Kod vouchera (opcjonalnie)</span
                ><input v-model="booking.voucherCode" autocomplete="off"
            /></label>
            <p v-if="formError" class="notice notice-error" role="alert">
                {{ formError }}
            </p>
            <button
                class="button button-primary button-full"
                type="submit"
                :disabled="busyBooking"
            >
                {{
                    busyBooking
                        ? 'Zapisuję rezerwację…'
                        : 'Potwierdź rezerwację'
                }}
            </button>
            <p class="form-footnote">
                Cena zostanie obliczona i potwierdzona przez hotel.
            </p>
        </form>
    </dialog>
</template>
