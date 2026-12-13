document.addEventListener(
    'DOMContentLoaded',
    function () {
        'use strict';


        /*
        |--------------------------------------------------------------------------
        | HISTORY BACK BUTTON
        |--------------------------------------------------------------------------
        */

        const historyBackButton =
            document.getElementById(
                'adminHistoryBackButton'
            );

        if (historyBackButton) {

            historyBackButton.addEventListener(
                'click',
                function () {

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
        |--------------------------------------------------------------------------
        | AUTO-LOAD PRICE MATRIX
        |--------------------------------------------------------------------------
        |
        | Changing any pricing selector reloads the matrix.
        | PHP still validates all selected values.
        |
        */

        const selectorForm =
            document.getElementById(
                'airportPriceSelectorForm'
            );

        const loadButton =
            document.getElementById(
                'airportPriceLoadButton'
            );

        if (selectorForm) {

            const selectors = [
                document.getElementById('airportID'),
                document.getElementById('zoneID'),
                document.getElementById('journeyType'),
                document.getElementById('vehicleID')
            ];

            if (loadButton) {
                loadButton.style.display = 'none';
            }

            selectors.forEach(
                function (selector) {

                    if (!selector) {
                        return;
                    }

                    selector.addEventListener(
                        'change',
                        function () {
                            selectorForm.requestSubmit();
                        }
                    );

                }
            );

        }


        /*
        |--------------------------------------------------------------------------
        | SAVE CONFIRMATION
        |--------------------------------------------------------------------------
        |
        | After saving prices, take the admin to the confirmation.
        |
        */

        const saveMessage =
            document.getElementById(
                'airportPriceSaveMessage'
            );

        if (!saveMessage) {
            return;
        }

        saveMessage.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

        saveMessage.setAttribute(
            'tabindex',
            '-1'
        );

        saveMessage.focus({
            preventScroll: true
        });

    }
);