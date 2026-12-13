<?php
declare(strict_types=1);

class VehicleLuggageService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE LUGGAGE RULES
    |--------------------------------------------------------------------------
    */

    public function validateRules(
        array $rules,
        int $passengerCapacity
    ): array {

        if ($passengerCapacity < 1) {
            throw new InvalidArgumentException(
                'Invalid vehicle passenger capacity.'
            );
        }

        if (!array_is_list($rules)) {
            throw new InvalidArgumentException(
                'Invalid luggage configuration.'
            );
        }

        if (count($rules) > 500) {
            throw new InvalidArgumentException(
                'Too many luggage combinations.'
            );
        }

        $validatedRules = [];
        $seenCombinations = [];

        foreach ($rules as $index => $rule) {

            $rowNumber = $index + 1;

            if (!is_array($rule)) {
                throw new InvalidArgumentException(
                    "Invalid data in row {$rowNumber}."
                );
            }

            $passengers = $this->validateInteger(
                $rule['passengers'] ?? null
            );

            $largeCases = $this->validateInteger(
                $rule['largeCases'] ?? null
            );

            $maxSmallBags = $this->validateInteger(
                $rule['maxSmallBags'] ?? null
            );

            if (
                $passengers === false ||
                $largeCases === false ||
                $maxSmallBags === false
            ) {
                throw new InvalidArgumentException(
                    "Row {$rowNumber}: Enter valid whole numbers."
                );
            }

            if (
                $passengers < 1 ||
                $passengers > $passengerCapacity
            ) {
                throw new InvalidArgumentException(
                    "Row {$rowNumber}: Passenger count must be between 1 and {$passengerCapacity}."
                );
            }

            if (
                $largeCases < 0 ||
                $maxSmallBags < 0
            ) {
                throw new InvalidArgumentException(
                    "Row {$rowNumber}: Luggage quantities cannot be negative."
                );
            }

            if (
                $largeCases > 100 ||
                $maxSmallBags > 100
            ) {
                throw new InvalidArgumentException(
                    "Row {$rowNumber}: Luggage quantities must not exceed 100."
                );
            }

            $combinationKey =
                $passengers . ':' . $largeCases;

            if (isset($seenCombinations[$combinationKey])) {
                throw new InvalidArgumentException(
                    "Duplicate combination: {$passengers} passengers and {$largeCases} large cases."
                );
            }

            $seenCombinations[$combinationKey] = true;

            $validatedRules[] = [
                'passengers' => $passengers,
                'largeCases' => $largeCases,
                'maxSmallBags' => $maxSmallBags
            ];
        }

        return $validatedRules;
    }

    /*
    |--------------------------------------------------------------------------
    | STRICT INTEGER VALIDATION
    |--------------------------------------------------------------------------
    */

    private function validateInteger(
        mixed $value
    ): int|false {

        if (!is_int($value) && !is_string($value)) {
            return false;
        }

        return filter_var(
            $value,
            FILTER_VALIDATE_INT
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GET EXISTING LUGGAGE RULES
    |--------------------------------------------------------------------------
    */

    public function getRules(int $vehicleID): array
    {
        if ($vehicleID < 1) {
            throw new InvalidArgumentException(
                'Invalid vehicle.'
            );
        }

        $stmt = $this->pdo->prepare(
            "SELECT
                passengers,
                largeCases,
                maxSmallBags
             FROM vehicle_luggage_rules
             WHERE vehicleID = ?
             ORDER BY passengers ASC, largeCases ASC"
        );

        $stmt->execute([$vehicleID]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | REPLACE VEHICLE LUGGAGE CONFIGURATION
    |--------------------------------------------------------------------------
    |
    | The calling operation must start a database transaction.
    | This allows vehicle details and luggage rules to be saved
    | together as one atomic operation.
    |
    */

    public function replaceRules(
        int $vehicleID,
        array $rules
    ): int {

        if ($vehicleID < 1) {
            throw new InvalidArgumentException(
                'Invalid vehicle.'
            );
        }

        if (!$this->pdo->inTransaction()) {
            throw new LogicException(
                'A database transaction is required.'
            );
        }

        $vehicleStmt = $this->pdo->prepare(
            "SELECT passengerCapacity
             FROM vehicles
             WHERE vehicleID = ?
               AND isArchived = 0
             FOR UPDATE"
        );

        $vehicleStmt->execute([$vehicleID]);

        $vehicle = $vehicleStmt->fetch(PDO::FETCH_ASSOC);

        if (!$vehicle) {
            throw new InvalidArgumentException(
                'Vehicle not found.'
            );
        }

        $validatedRules = $this->validateRules(
            $rules,
            (int)$vehicle['passengerCapacity']
        );

        $deleteStmt = $this->pdo->prepare(
            "DELETE FROM vehicle_luggage_rules
             WHERE vehicleID = ?"
        );

        $deleteStmt->execute([$vehicleID]);

        $insertStmt = $this->pdo->prepare(
            "INSERT INTO vehicle_luggage_rules
            (
                vehicleID,
                passengers,
                largeCases,
                maxSmallBags
            )
            VALUES (?, ?, ?, ?)"
        );

        foreach ($validatedRules as $rule) {

            $insertStmt->execute([
                $vehicleID,
                $rule['passengers'],
                $rule['largeCases'],
                $rule['maxSmallBags']
            ]);
        }

        return count($validatedRules);
    }
}

 