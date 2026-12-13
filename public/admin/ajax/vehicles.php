<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/admin-auth.php';
require_once __DIR__ . '/../../../app/Services/VehicleService.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

/*
|--------------------------------------------------------------------------
| JSON RESPONSE HELPER
|--------------------------------------------------------------------------
*/

function vehicleResponse(
    int $statusCode,
    bool $success,
    string $message,
    array $extra = []
): never {

    http_response_code($statusCode);

    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message
            ],
            $extra
        ),
        JSON_THROW_ON_ERROR
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| REQUEST METHOD VALIDATION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Allow: POST');

    vehicleResponse(
        405,
        false,
        'Invalid request method.'
    );
}

/*
|--------------------------------------------------------------------------
| READ JSON REQUEST
|--------------------------------------------------------------------------
*/

try {

    $rawInput = file_get_contents('php://input');

    $data = json_decode(
        $rawInput,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

} catch (JsonException $e) {

    vehicleResponse(
        400,
        false,
        'Invalid request data.'
    );
}

if (!is_array($data)) {

    vehicleResponse(
        400,
        false,
        'Invalid request data.'
    );
}

/*
|--------------------------------------------------------------------------
| CSRF VALIDATION
|--------------------------------------------------------------------------
*/

$sessionToken =
    $_SESSION['csrf_token'] ?? '';

$submittedToken =
    $data['csrfToken'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($submittedToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {

    vehicleResponse(
        403,
        false,
        'Security validation failed. Refresh the page and try again.'
    );
}

/*
|--------------------------------------------------------------------------
| ACTION VALIDATION
|--------------------------------------------------------------------------
*/

$action = $data['action'] ?? '';

$allowedActions = [
    'get',
    'create',
    'update',
    'archive'
];

if (
    !is_string($action) ||
    !in_array($action, $allowedActions, true)
) {

    vehicleResponse(
        422,
        false,
        'Invalid vehicle action.'
    );
}

/*
|--------------------------------------------------------------------------
| VEHICLE ID VALIDATION
|--------------------------------------------------------------------------
*/

$vehicleID = null;

if ($action !== 'create') {

    $rawVehicleID = $data['vehicleID'] ?? null;

    $vehicleID =
        is_int($rawVehicleID) ||
        is_string($rawVehicleID)
            ? filter_var(
                $rawVehicleID,
                FILTER_VALIDATE_INT
            )
            : false;

    if ($vehicleID === false || $vehicleID < 1) {

        vehicleResponse(
            422,
            false,
            'Invalid vehicle.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| VEHICLE SERVICES
|--------------------------------------------------------------------------
*/

try {

    $vehicleService =
        new VehicleService($pdo);

    $luggageService =
        new VehicleLuggageService($pdo);

    switch ($action) {

        /*
        |--------------------------------------------------------------------------
        | GET VEHICLE DETAILS AND LUGGAGE RULES
        |--------------------------------------------------------------------------
        */

        case 'get':

            $vehicle =
                $vehicleService->getVehicle(
                    $vehicleID
                );

            if (!$vehicle) {

                vehicleResponse(
                    404,
                    false,
                    'Vehicle not found.'
                );
            }

            $rules =
                $luggageService->getRules(
                    $vehicleID
                );

            vehicleResponse(
                200,
                true,
                'Vehicle loaded successfully.',
                [
                    'vehicle' => $vehicle,
                    'rules' => $rules
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | CREATE VEHICLE
        |--------------------------------------------------------------------------
        */

        case 'create':

            $vehicleData =
                $data['vehicle'] ?? null;

            $rules =
                $data['rules'] ?? null;

            if (
                !is_array($vehicleData) ||
                !is_array($rules) ||
                !array_is_list($rules)
            ) {

                throw new InvalidArgumentException(
                    'Invalid vehicle configuration.'
                );
            }

            $newVehicleID =
                $vehicleService->createVehicle(
                    $vehicleData,
                    $rules
                );

            vehicleResponse(
                201,
                true,
                'Vehicle added successfully.',
                [
                    'vehicleID' => $newVehicleID
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | UPDATE VEHICLE
        |--------------------------------------------------------------------------
        */

        case 'update':

            $vehicleData =
                $data['vehicle'] ?? null;

            $rules =
                $data['rules'] ?? null;

            if (!is_array($vehicleData)) {

                throw new InvalidArgumentException(
                    'Invalid vehicle details.'
                );
            }

            if (
                $rules !== null &&
                (
                    !is_array($rules) ||
                    !array_is_list($rules)
                )
            ) {

                throw new InvalidArgumentException(
                    'Invalid luggage configuration.'
                );
            }

            $vehicleService->updateVehicle(
                $vehicleID,
                $vehicleData,
                $rules
            );

            vehicleResponse(
                200,
                true,
                'Vehicle updated successfully.',
                [
                    'vehicleID' => $vehicleID
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | ARCHIVE VEHICLE
        |--------------------------------------------------------------------------
        */

        case 'archive':

            $vehicleService->archiveVehicle(
                $vehicleID
            );

            vehicleResponse(
                200,
                true,
                'Vehicle archived successfully.',
                [
                    'vehicleID' => $vehicleID
                ]
            );
    }

} catch (InvalidArgumentException $e) {

    vehicleResponse(
        422,
        false,
        $e->getMessage()
    );

} catch (Throwable $e) {

    error_log(
        'Vehicle management error: ' .
        $e->getMessage()
    );

    vehicleResponse(
        500,
        false,
        'Unable to complete the vehicle operation. Please try again.'
    );
}