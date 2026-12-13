<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/admin-auth.php';
require_once __DIR__ . '/../../../app/Services/VehicleLuggageService.php';

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| JSON RESPONSE HELPER
|--------------------------------------------------------------------------
*/

function luggageResponse(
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
| REQUEST VALIDATION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Allow: POST');

    luggageResponse(
        405,
        false,
        'Invalid request method.'
    );
}

try {

    $rawInput = file_get_contents('php://input');

    $data = json_decode(
        $rawInput,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

} catch (JsonException $e) {

    luggageResponse(
        400,
        false,
        'Invalid request data.'
    );
}

if (!is_array($data)) {

    luggageResponse(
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
    $_SESSION['vehicle_luggage_csrf'] ?? '';

$submittedToken =
    $data['csrfToken'] ?? '';

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {

    luggageResponse(
        403,
        false,
        'Security validation failed. Refresh the page and try again.'
    );
}

/*
|--------------------------------------------------------------------------
| VEHICLE ID VALIDATION
|--------------------------------------------------------------------------
*/

$rawVehicleID = $data['vehicleID'] ?? null;

$vehicleID =
    is_int($rawVehicleID) || is_string($rawVehicleID)
        ? filter_var($rawVehicleID, FILTER_VALIDATE_INT)
        : false;

if ($vehicleID === false || $vehicleID < 1) {

    luggageResponse(
        422,
        false,
        'Invalid vehicle.'
    );
}

/*
|--------------------------------------------------------------------------
| LUGGAGE REQUEST VALIDATION
|--------------------------------------------------------------------------
*/

$rules = $data['rules'] ?? null;

if (!is_array($rules) || !array_is_list($rules)) {

    luggageResponse(
        422,
        false,
        'Invalid luggage configuration.'
    );
}

/*
|--------------------------------------------------------------------------
| SAVE LUGGAGE CONFIGURATION
|--------------------------------------------------------------------------
*/

try {

    $luggageService =
        new VehicleLuggageService($pdo);

    $pdo->beginTransaction();

    $ruleCount = $luggageService->replaceRules(
        $vehicleID,
        $rules
    );

    $pdo->commit();

    luggageResponse(
        200,
        true,
        'Luggage configuration saved successfully.',
        [
            'ruleCount' => $ruleCount
        ]
    );

} catch (InvalidArgumentException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    luggageResponse(
        422,
        false,
        $e->getMessage()
    );

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Vehicle luggage configuration error: ' .
        $e->getMessage()
    );

    luggageResponse(
        500,
        false,
        'Unable to save luggage configuration. Please try again.'
    );
}