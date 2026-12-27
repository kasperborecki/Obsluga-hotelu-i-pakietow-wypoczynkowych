import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import Home from './Home.vue';

function jsonResponse(body: unknown): Response {
    return new Response(JSON.stringify(body), {
        status: 200,
        headers: { 'Content-Type': 'application/json' },
    });
}

describe('hotel home page', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('shows room and active package catalog data', async () => {
        vi.stubGlobal(
            'fetch',
            vi
                .fn()
                .mockResolvedValueOnce(
                    jsonResponse({
                        items: [
                            {
                                id: 'R-101',
                                number: '101',
                                type: 'DWUOSOBOWY',
                                capacity: 2,
                                amenities: ['WIFI', 'TV'],
                                pricePerNight: 320,
                                currency: 'PLN',
                            },
                        ],
                    }),
                )
                .mockResolvedValueOnce(
                    jsonResponse({
                        items: [
                            {
                                id: 'P-01',
                                name: 'Weekend SPA',
                                description: 'Pobyt z masażem',
                                price: 890,
                                currency: 'PLN',
                                durationDays: 2,
                                services: ['MASAŻ'],
                            },
                        ],
                    }),
                ),
        );

        const wrapper = mount(Home);
        await flushPromises();

        expect(wrapper.get('.room-key').text()).toContain('101');
        expect(wrapper.text()).toContain('Weekend SPA');
        expect(wrapper.text()).toContain('320');
    });

    it('renders the empty availability state when no rooms match', async () => {
        vi.stubGlobal(
            'fetch',
            vi
                .fn()
                .mockResolvedValueOnce(jsonResponse({ items: [] }))
                .mockResolvedValueOnce(jsonResponse({ items: [] }))
                .mockResolvedValueOnce(
                    jsonResponse({
                        from: '2027-01-10',
                        to: '2027-01-12',
                        guests: 2,
                        items: [],
                    }),
                ),
        );

        const wrapper = mount(Home);
        await flushPromises();
        await wrapper.get('form.availability-form').trigger('submit');
        await flushPromises();

        expect(wrapper.text()).toContain('Brak wolnych pokoi w tych terminach');
    });
});
