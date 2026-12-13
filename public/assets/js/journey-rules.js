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
        | AUTO-LOAD AIRPORT RULES
        |--------------------------------------------------------------------------
        */

        const selectorForm =
            document.getElementById(
                'journeyRuleSelectorForm'
            );

        const airportSelect =
            document.getElementById(
                'airportID'
            );

        const loadButton =
            document.getElementById(
                'journeyRuleLoadButton'
            );


        if (
            selectorForm &&
            airportSelect
        ) {

            if (loadButton) {
                loadButton.style.display = 'none';
            }

            airportSelect.addEventListener(
                'change',
                function () {
                    selectorForm.requestSubmit();
                }
            );

        }


        /*
        |--------------------------------------------------------------------------
        | SAVE CONFIRMATION
        |--------------------------------------------------------------------------
        */

        const saveMessage =
            document.getElementById(
                'journeyRuleSaveMessage'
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