<?php

require_once __DIR__ . '/../../includes/admin-auth.php';
/*
|--------------------------------------------------------------------------
| CSRF PROTECTION
|--------------------------------------------------------------------------
|
| Generate a security token for saving luggage configuration.
|
| The AJAX endpoint will verify this token before accepting changes.
|
*/

if (empty($_SESSION['vehicle_luggage_csrf'])) {
    $_SESSION['vehicle_luggage_csrf'] =
        bin2hex(random_bytes(32));
}

$pageTitle = "Vehicle Luggage | EdiVentures Admin";

$metaDescription = "Manage vehicle luggage capacity.";

$canonicalUrl =
    "https://www.ediventures.co.uk/admin/vehicle-luggage.php";

/*
|--------------------------------------------------------------------------
| SELECT VEHICLE
|--------------------------------------------------------------------------
*/

$vehicleID = filter_input(
    INPUT_GET,
    'vehicleID',
    FILTER_VALIDATE_INT
);

if (!$vehicleID || $vehicleID < 1) {
    header("Location: /admin/vehicles.php");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT
        vehicleID,
        vehicleName,
        passengerCapacity,
        isActive,
        isPrimaryVehicle
     FROM vehicles
     WHERE vehicleID = ?
       AND isArchived = 0"
);

$stmt->execute([$vehicleID]);

$vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicle) {
    header("Location: /admin/vehicles.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| LOAD EXISTING LUGGAGE RULES
|--------------------------------------------------------------------------
*/

$rulesStmt = $pdo->prepare(
    "SELECT
        vehicleLuggageRuleID,
        passengers,
        largeCases,
        maxSmallBags
     FROM vehicle_luggage_rules
     WHERE vehicleID = ?
     ORDER BY passengers ASC, largeCases ASC"
);

$rulesStmt->execute([$vehicleID]);

$luggageRules = $rulesStmt->fetchAll(
    PDO::FETCH_ASSOC
);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/nav.php';

?>

<main>

    <section class="account-header text-white"
        style="background: linear-gradient(rgba(0,0,0,0.72), rgba(0,0,0,0.72)), url('/assets/img/background-image.jpg') center/cover no-repeat;">

        <div class="container">

            <p class="eyebrow mb-3">
                Admin Area
            </p>

            <h1 class="page-title">
                Vehicle Luggage Configuration
            </h1>

            <p class="page-hero-text">
                Configure passenger and luggage combinations
                for each vehicle.
            </p>

        </div>

    </section>

    <section class="py-5 bg-light">

        <div class="container">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

                <div>

                    <h2 class="section-title mb-1">
                        <?= htmlspecialchars($vehicle['vehicleName']) ?>
                    </h2>

                    <p class="text-muted mb-0">
                        Passenger capacity:
                        <?= (int)$vehicle['passengerCapacity'] ?>
                    </p>

                </div>

                <a
                    href="/admin/vehicles.php"
                    class="btn btn-outline-dark rounded-pill px-4"
                >
                    Back to Vehicles
                </a>

            </div>

            <div class="row g-4 align-items-start">

                                
                <!-- LEFT COLUMN: LUGGAGE RULES -->

                <div class="col-12 col-lg-7">

                    <div class="custom-tour-box">

                        <div class="d-flex justify-content-between
                                    align-items-center flex-wrap gap-3 mb-3">

                            <div>

                                <h3 class="mb-1">
                                    Luggage Combinations
                                </h3>

                                <p class="text-muted small mb-0">
                                    Configure the maximum luggage capacity
                                    for each passenger combination.
                                </p>

                            </div>

                            <button
                                type="button"
                                id="addLuggageCombination"
                                class="btn btn-outline-dark rounded-pill px-3"
                            >
                                <i class="fa-solid fa-plus me-1"></i>
                                Add Combination
                            </button>

                        </div>

                        <div
                            id="luggageMessage"
                            class="alert d-none"
                            role="status"
                            aria-live="polite"
                        ></div>

                        <form
                            id="vehicleLuggageForm"
                            autocomplete="off"
                        >

                            <input
                                type="hidden"
                                id="vehicleID"
                                name="vehicleID"
                                value="<?= (int)$vehicle['vehicleID'] ?>"
                            >

                            <input
                                type="hidden"
                                id="vehiclePassengerCapacity"
                                value="<?= (int)$vehicle['passengerCapacity'] ?>"
                            >

                            <input
                                type="hidden"
                                id="luggageCsrfToken"
                                name="csrfToken"
                                value="<?= htmlspecialchars(
                                    $_SESSION['vehicle_luggage_csrf'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >

                            <div class="table-responsive">

                                <table
                                    class="table table-sm table-hover
                                        align-middle mb-0"
                                >

                                    <thead class="table-light">

                                        <tr>

                                            <th scope="col">
                                                Passengers
                                            </th>

                                            <th scope="col">
                                                Large Cases
                                            </th>

                                            <th scope="col">
                                                Max Small Bags
                                            </th>

                                            <th
                                                scope="col"
                                                class="text-end"
                                            >
                                                Remove
                                            </th>

                                        </tr>

                                    </thead>

                                    <tbody id="luggageRulesBody">

                                        <?php foreach ($luggageRules as $rule): ?>

                                            <tr class="luggage-rule-row">

                                                <td>

                                                    <input
                                                        type="number"
                                                        class="form-control form-control-sm
                                                            luggage-passengers"
                                                        min="1"
                                                        max="<?= (int)$vehicle['passengerCapacity'] ?>"
                                                        step="1"
                                                        required
                                                        value="<?= (int)$rule['passengers'] ?>"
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
                                                        value="<?= (int)$rule['largeCases'] ?>"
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
                                                        value="<?= (int)$rule['maxSmallBags'] ?>"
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

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                            <p
                                id="luggageEmptyMessage"
                                class="text-muted small mt-3 mb-0
                                    <?= empty($luggageRules) ? '' : 'd-none' ?>"
                            >
                                No luggage combinations have been configured.
                                Click Add Combination to create your first rule.
                            </p>

                            <div class="d-flex justify-content-between
                                        align-items-center flex-wrap gap-3 mt-4">

                                <span
                                    id="luggageUnsavedIndicator"
                                    class="text-warning-emphasis small d-none"
                                >
                                    <i class="fa-solid fa-circle-exclamation me-1"></i>
                                    Unsaved changes
                                </span>

                                <button
                                    type="submit"
                                    id="saveLuggageChanges"
                                    class="btn btn-success rounded-pill px-4 ms-auto"
                                >

                                    <i class="fa-solid fa-floppy-disk me-1"></i>
                                    Save Changes

                                </button>

                            </div>

                        </form>

                    </div>

                </div>

                <!-- RIGHT COLUMN: VEHICLE OVERVIEW -->

                <div class="col-12 col-lg-5">

                    <div class="custom-tour-box">

                        <h3 class="mb-4">
                            Vehicle Overview
                        </h3>

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center
                                    gap-2 mb-3">

                            <span class="text-muted">
                                Vehicle
                            </span>

                            <strong class="text-end">
                                <?= htmlspecialchars(
                                    $vehicle['vehicleName']
                                ) ?>
                            </strong>

                        </div>

                        <hr>

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center
                                    gap-2 mb-3">

                            <span class="text-muted">
                                Passenger Capacity
                            </span>

                            <strong>
                                <?= (int)$vehicle['passengerCapacity'] ?>
                            </strong>

                        </div>

                        <hr>

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center
                                    gap-2 mb-3">

                            <span class="text-muted">
                                Luggage Rules
                            </span>

                            <strong>
                                <?= count($luggageRules) ?>
                            </strong>

                        </div>

                        <hr>

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center
                                    gap-2 mb-3">

                            <span class="text-muted">
                                Vehicle Status
                            </span>

                            <?php if ((int)$vehicle['isActive'] === 1): ?>

                                <span class="badge bg-success">
                                    Active
                                </span>

                            <?php else: ?>

                                <span class="badge bg-secondary">
                                    Inactive
                                </span>

                            <?php endif; ?>

                        </div>

                        <hr>

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center
                                    gap-2 mb-3">

                            <span class="text-muted">
                                Primary Vehicle
                            </span>

                            <?php if (
                                (int)$vehicle['isPrimaryVehicle'] === 1
                            ): ?>

                                <span class="badge bg-success">
                                    Yes
                                </span>

                            <?php else: ?>

                                <span class="badge bg-secondary">
                                    No
                                </span>

                            <?php endif; ?>

                        </div>

                        <hr>

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center
                                    gap-2">

                            <span class="text-muted">
                                Luggage Configuration
                            </span>

                            <?php if (count($luggageRules) > 0): ?>

                                <span class="badge bg-success">
                                    Rules Added
                                </span>

                            <?php else: ?>

                                <span class="badge bg-warning text-dark">
                                    Not Configured
                                </span>

                            <?php endif; ?>

                        </div>

                        <p class="text-muted small mt-4 mb-0">
                            Luggage rules determine which passenger
                            and luggage combinations this vehicle
                            can accommodate.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </section>

</main>

<?php
include __DIR__ . '/../../includes/footer.php';
?>

<script src="/assets/js/admin-vehicle-luggage.js" defer></script>