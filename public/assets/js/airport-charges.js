document.addEventListener('DOMContentLoaded', () => {

    /*
     * ---------------------------------------------------------
     * HISTORY BACK BUTTON
     * ---------------------------------------------------------
     */

    const historyBackButton =
        document.getElementById(
            'adminHistoryBackButton'
        );

    if (historyBackButton) {

        historyBackButton.addEventListener(
            'click',
            () => {

                const referrer =
                    document.referrer;

                if (referrer) {

                    try {

                        const previousUrl =
                            new URL(referrer);

                        if (
                            previousUrl.origin ===
                            window.location.origin
                        ) {
                            window.history.back();
                            return;
                        }

                    } catch (error) {
                        // Use the safe fallback below.
                    }

                }

                window.location.href =
                    '/admin/airport-settings.php';

            }
        );

    }


    /*
     * ---------------------------------------------------------
     * AUTO-LOAD AIRPORT
     * ---------------------------------------------------------
     *
     * JavaScript only improves the admin experience.
     *
     * The airport ID is still processed and validated by PHP.
     * If JavaScript is unavailable, the normal Load Charges
     * button remains available.
     */

    const airportSelect =
        document.getElementById('airportID');

    const selectorForm =
        document.getElementById(
            'airportChargeSelectorForm'
        );

    const loadButton =
        document.getElementById(
            'airportChargeLoadButton'
        );

    if (airportSelect && selectorForm) {

        if (loadButton) {
            loadButton.style.display = 'none';
        }

        airportSelect.addEventListener(
            'change',
            () => {
                selectorForm.requestSubmit();
            }
        );

    }


    /*
     * ---------------------------------------------------------
     * SCROLL TO SUCCESS MESSAGE AFTER SAVE
     * ---------------------------------------------------------
     */

    const params =
        new URLSearchParams(
            window.location.search
        );

    if (params.get('saved') !== '1') {
        return;
    }

    const successMessage =
        document.getElementById(
            'airportChargeSaveMessage'
        );

    if (!successMessage) {
        return;
    }

    successMessage.scrollIntoView({
        behavior: 'smooth',
        block: 'center'
    });

});