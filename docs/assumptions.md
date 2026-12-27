# Założenia implementacyjne

## Źródła

- `dokumentacja.pdf` zawiera 18 stron i wersję 1.0 z 05.12.2026; został przejrzany w całości.
- W repozytorium nie ma pliku `PZ_gr-1_zadanie_2.docx`. Jeśli zawiera inne wymagania niż PDF, potrzebne będzie jego dostarczenie i uzgodnienie rozbieżności.
- Kontraktem dla ośmiu operacji pozostają ścieżki, metody, kody i komunikaty błędów z PDF oraz wymagania podane w zadaniu. Założenia poniżej nie zmieniają tego kontraktu.

## Nierozstrzygnięte kwestie i przyjęte zachowanie

1. **Dostawca tożsamości i tokeny.** PDF wymaga JWT i OAuth 2.0 Client Credentials, ale nie wskazuje dostawcy, issuer, audience, URL token endpointu, kluczy weryfikacyjnych ani cyklu życia tokenów. Implementacja ma pobierać zaufane klucze i wartości issuer/audience z konfiguracji wdrożeniowej; nie generuje własnych JWT ani sekretów w repozytorium. OAuth token endpoint jest zewnętrzną usługą dostawcy i nie jest jednym z ośmiu endpointów hotelu.
2. **Cena i pakiet.** Cena pokoju jest stawką za noc pomnożoną przez liczbę nocy; cena aktywnego pakietu jest doliczana jednorazowo do całego pobytu, a obliczona kwota jest zapisywana jako snapshot. Pakiet jest dostępny tylko, gdy jego aktywność i `durationDays` odpowiadają długości pobytu. PDF nie definiuje innego cennika ani reguł sezonowych.
3. **Voucher i rabat.** Voucher jest weryfikowany przez adapter systemu D. Ponieważ nie uzgodniono kontraktu D ani reguły rabatowej, do ceny nie stosuje się nieudokumentowanego rabatu; ewentualna kwota rabatu wymaga potwierdzenia przez D i uzgodnienia z partnerem. Niepoprawny, zużyty lub niepotwierdzony voucher kończy tworzenie błędem `422 VOUCHER_INVALID`.
4. **Integracje A, B i D.** PDF nie określa formatów żądań/odpowiedzi, ścieżek, sposobu identyfikowania usług ani mechanizmu idempotencji partnerów. Adaptery muszą mieć konfigurowalne adresy, tokeny i timeout 5 s; kontrakty adapterów są tymczasowe i wymagają uzgodnienia z partnerami przed wdrożeniem produkcyjnym. Tymczasowa walidacja D zakłada odpowiedź JSON `{ "valid": true, "reference": "...", "discountAmount": 0 }`; bez adresu D lokalne, zahashowane kody voucherów są używane wyłącznie w środowisku innym niż produkcyjne. Logi nie mogą zawierać tokenów ani danych gościa.
5. **W-01 i niezawodność.** Rejestr operacji/outbox i klucz idempotencji są zapisywane lokalnie przed wywołaniem partnera. Odpowiedź `200` jest zwracana wyłącznie po potwierdzeniu wszystkich faktycznie powiązanych anulowań A/B w limicie 5 s. Brak lub błąd potwierdzenia zwraca wymagane `502`; ponowienia używają tego samego klucza idempotencji.
6. **W-02 i wymeldowanie.** Zakończenie pobytu jest osobnym stanem/faktem zapisanym w bazie, niezależnym od `AKTYWNA`/`ANULOWANA`. Voucher może być potwierdzony dopiero po dacie wymeldowania i zapisaniu zakończenia pobytu; dokładny proces rejestracji wymeldowania nie został określony w PDF.
7. **Zakres danych gościa.** Odpowiedź A/B pomija całe pole `guest`. Pełny widok dla klienta/STAFF/D może zawierać dane gościa; przykłady w PDF pokazują imię i nazwisko, natomiast wymaganie nie precyzuje pełnego zestawu pól odpowiedzi.
8. **Daty i czas.** Daty pobytu są datami kalendarzowymi `YYYY-MM-DD`; pobyt zajmuje przedział `[checkIn, checkOut)`. Nie przyjęto strefy czasowej ani godziny granicznej zameldowania/wymeldowania, bo dokument ich nie podaje.
9. **Panel personelu.** Dokument nie podaje operacji listowania rezerwacji dla STAFF. Jeśli UI będzie jej wymagać, będzie to jawnie oznaczone rozszerzenie aplikacyjne, zabezpieczone rolą STAFF i poza ośmioma kontraktowymi endpointami.
10. **Swagger UI.** Plik OpenAPI opisuje wyłącznie osiem kontraktowych ścieżek. Token endpoint dostawcy tożsamości jest opisany jako zależność zewnętrzna w schemacie OAuth, nie jako dodatkowy endpoint hotelu.
