
document.addEventListener('DOMContentLoaded', function () {

    'use strict';

    /*
    |--------------------------------------------------------------------------
    | ELEMENTS
    |--------------------------------------------------------------------------
    */

    const form =
        document.getElementById('vehicleLuggageForm');

    if (!form) {
        return;
    }

    const tableBody =
        document.getElementById('luggageRulesBody');

    const addButton =
        document.getElementById('addLuggageCombination');

    const saveButton =
        document.getElementById('saveLuggageChanges');

    const messageBox =
        document.getElementById('luggageMessage');

    const unsavedIndicator =
        document.getElementById('luggageUnsavedIndicator');

    const emptyMessage =
        document.getElementById('luggageEmptyMessage');

    const vehicleID =
        document.getElementById('vehicleID').value;

    const csrfToken =
        document.getElementById('luggageCsrfToken').value;

    /*
    |--------------------------------------------------------------------------
    | STATE
    |--------------------------------------------------------------------------
    */

    let hasUnsavedChanges = false;

    let isSaving = false;

    /*
    |--------------------------------------------------------------------------
    | DISPLAY MESSAGES
    |--------------------------------------------------------------------------
    */

    function showMessage(message, type = 'success') {

        messageBox.textContent = message;

        messageBox.className =
            'alert alert-' + type;

        messageBox.scrollIntoView({
            behavior: 'smooth',
            block: 'nearest'
        });
    }

    function hideMessage() {

        messageBox.classList.add('d-none');

        messageBox.textContent = '';
    }

    /*
    |--------------------------------------------------------------------------
    | UNSAVED CHANGES
    |--------------------------------------------------------------------------
    */

    function markAsChanged() {

        hasUnsavedChanges = true;

        unsavedIndicator.classList.remove('d-none');

        hideMessage();
    }

    function markAsSaved() {

        hasUnsavedChanges = false;

        unsavedIndicator.classList.add('d-none');
    }

    /*
    |--------------------------------------------------------------------------
    | EMPTY TABLE MESSAGE
    |--------------------------------------------------------------------------
    */

    function updateEmptyMessage() {

        const hasRows =
            tableBody.querySelector('.luggage-rule-row');

        emptyMessage.classList.toggle(
            'd-none',
            Boolean(hasRows)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE NEW EDITABLE ROW
    |--------------------------------------------------------------------------
    */

    function createRow() {

        const row = document.createElement('tr');

        row.className = 'luggage-rule-row';

        const passengerCapacity =
            document.getElementById(
                'vehiclePassengerCapacity'
            ).value;

        row.innerHTML = `
            <td>

                <input
                    type="number"
                    class="form-control form-control-sm
                           luggage-passengers"
                    min="1"
                    max="${passengerCapacity}"
                    step="1"
                    required
                    aria-label="Number of passengers"
                >

            </td>

            <td>

                <input
                    type="number"
                    class="form-control form-control-sm
                           luggage-large-cases"
                    min="0"
                    step="1"
                    required
                    aria-label="Number of large cases"
                >

            </td>

            <td>

                <input
                    type="number"
                    class="form-control form-control-sm
                           luggage-small-bags"
                    min="0"
                    step="1"
                    required
                    aria-label="Maximum number of small bags"
                >

            </td>

            <td class="text-end">

                <button
                    type="button"
                    class="btn btn-sm btn-outline-danger
                           remove-luggage-row"
                    aria-label="Remove luggage combination"
                    title="Remove combination"
                >

                    <i class="fa-solid fa-trash"></i>

                </button>

            </td>
        `;

        return row;
    }

    /*
    |--------------------------------------------------------------------------
    | ADD COMBINATION
    |--------------------------------------------------------------------------
    */

    addButton.addEventListener('click', function () {

        if (isSaving) {
            return;
        }

        const row = createRow();

        tableBody.appendChild(row);

        updateEmptyMessage();

        markAsChanged();

        row.querySelector(
            '.luggage-passengers'
        ).focus();
    });

    /*
    |--------------------------------------------------------------------------
    | EDIT EXISTING COMBINATIONS
    |--------------------------------------------------------------------------
    */

    tableBody.addEventListener('input', function (event) {

        if (
            event.target.matches(
                '.luggage-passengers, ' +
                '.luggage-large-cases, ' +
                '.luggage-small-bags'
            )
        ) {

            markAsChanged();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | REMOVE COMBINATION
    |--------------------------------------------------------------------------
    */

    tableBody.addEventListener('click', function (event) {

        const removeButton =
            event.target.closest('.remove-luggage-row');

        if (!removeButton || isSaving) {
            return;
        }

        const row =
            removeButton.closest('.luggage-rule-row');

        if (!row) {
            return;
        }

        row.remove();

        updateEmptyMessage();

        markAsChanged();
    });

    /*
    |--------------------------------------------------------------------------
    | COLLECT ALL TABLE DATA
    |--------------------------------------------------------------------------
    */

    function collectRules() {

        const rows =
            tableBody.querySelectorAll('.luggage-rule-row');

        const rules = [];

        rows.forEach(function (row) {

            rules.push({

                passengers: Number(
                    row.querySelector(
                        '.luggage-passengers'
                    ).value
                ),

                largeCases: Number(
                    row.querySelector(
                        '.luggage-large-cases'
                    ).value
                ),

                maxSmallBags: Number(
                    row.querySelector(
                        '.luggage-small-bags'
                    ).value
                )

            });
        });

        return rules;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE DUPLICATE COMBINATIONS
    |--------------------------------------------------------------------------
    */

    function validateDuplicates(rules) {

        const combinations = new Set();

        for (const rule of rules) {

            const key =
                rule.passengers + ':' + rule.largeCases;

            if (combinations.has(key)) {

                return (
                    'Duplicate combination: ' +
                    rule.passengers +
                    ' passengers and ' +
                    rule.largeCases +
                    ' large cases.'
                );
            }

            combinations.add(key);
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | SAVE ALL CHANGES USING AJAX
    |--------------------------------------------------------------------------
    */

    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        if (isSaving) {
            return;
        }

        if (!form.reportValidity()) {
            return;
        }

        const rules = collectRules();

        const duplicateError =
            validateDuplicates(rules);

        if (duplicateError) {

            showMessage(
                duplicateError,
                'danger'
            );

            return;
        }

        isSaving = true;

        saveButton.disabled = true;

        addButton.disabled = true;

        saveButton.innerHTML = `
            <span
                class="spinner-border spinner-border-sm me-2"
                aria-hidden="true"
            ></span>
            Saving...
        `;

        try {

            const response = await fetch(
                '/admin/ajax/vehicle-luggage.php',
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },

                    credentials: 'same-origin',

                    body: JSON.stringify({

                        vehicleID: Number(vehicleID),

                        csrfToken: csrfToken,

                        rules: rules

                    })
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {

                throw new Error(
                    result.message ||
                    'Unable to save luggage configuration.'
                );
            }

            markAsSaved();

            showMessage(
                result.message,
                'success'
            );

        } catch (error) {

            showMessage(
                error.message ||
                'Something went wrong. Please try again.',
                'danger'
            );

        } finally {

            isSaving = false;

            saveButton.disabled = false;

            addButton.disabled = false;

            saveButton.innerHTML = `
                <i class="fa-solid fa-floppy-disk me-1"></i>
                Save Changes
            `;
        }
    });

    /*
    |--------------------------------------------------------------------------
    | WARN BEFORE LEAVING WITH UNSAVED CHANGES
    |--------------------------------------------------------------------------
    */

    window.addEventListener('beforeunload', function (event) {

        if (!hasUnsavedChanges || isSaving) {
            return;
        }

        event.preventDefault();

        event.returnValue = '';
    });

    /*
    |--------------------------------------------------------------------------
    | INITIALISE
    |--------------------------------------------------------------------------
    */

    updateEmptyMessage();

});