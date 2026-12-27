import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import ReservationDetails from './ReservationDetails.vue';

const api = vi.hoisted(() => ({
    hotelRequest: vi.fn(),
    downloadReservationConfirmation: vi.fn(),
}));

vi.mock('../../lib/hotelApi', () => ({
    ...api,
    HotelApiError: class HotelApiError extends Error {},
    formatPrice: (value: number) => String(value),
}));

describe('reservation confirmation', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        api.hotelRequest.mockReset();
        api.downloadReservationConfirmation.mockReset();
        api.hotelRequest.mockResolvedValue({
            id: 'RES-123',
            status: 'AKTYWNA',
            roomId: 'R-101',
            checkIn: '2027-01-10',
            checkOut: '2027-01-12',
            guests: 2,
            totalPrice: 640,
            currency: 'PLN',
        });
    });

    it('downloads the confirmation for the displayed reservation', async () => {
        api.downloadReservationConfirmation.mockResolvedValue(undefined);
        const wrapper = mount(ReservationDetails, {
            props: { id: 'RES-123' },
            global: { stubs: { RouterLink: true } },
        });
        await flushPromises();

        await wrapper.findAll('button').find((button) =>
            button.text().includes('Pobierz potwierdzenie PDF'),
        )!.trigger('click');
        await flushPromises();

        expect(api.downloadReservationConfirmation).toHaveBeenCalledWith('RES-123');
    });

    it('shows a download error without hiding the reservation', async () => {
        api.downloadReservationConfirmation.mockRejectedValue(new Error('offline'));
        const wrapper = mount(ReservationDetails, {
            props: { id: 'RES-123' },
            global: { stubs: { RouterLink: true } },
        });
        await flushPromises();

        await wrapper.findAll('button').find((button) =>
            button.text().includes('Pobierz potwierdzenie PDF'),
        )!.trigger('click');
        await flushPromises();

        expect(wrapper.text()).toContain('Nie udało się pobrać potwierdzenia.');
        expect(wrapper.text()).toContain('RES-123');
    });
});
