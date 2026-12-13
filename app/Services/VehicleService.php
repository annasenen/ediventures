<?php
declare(strict_types=1);

require_once __DIR__ . '/VehicleLuggageService.php';

class VehicleService
{
    private PDO $pdo;

    private VehicleLuggageService $luggageService;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;

        $this->luggageService =
            new VehicleLuggageService($pdo);
    }

    /*
    |--------------------------------------------------------------------------
    | GET CURRENT VEHICLES
    |--------------------------------------------------------------------------
    */

    public function getVehicles(): array
    {
        $stmt = $this->pdo->query(
            "SELECT
                v.*,
                (
                    SELECT COUNT(*)
                    FROM vehicle_luggage_rules vlr
                    WHERE vlr.vehicleID = v.vehicleID
                ) AS luggageRuleCount
             FROM vehicles v
             WHERE v.isArchived = 0
             ORDER BY
                v.vehiclePriority ASC,
                v.vehicleID ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | GET ARCHIVED VEHICLES
    |--------------------------------------------------------------------------
    */

    public function getArchivedVehicles(): array
    {
        $stmt = $this->pdo->query(
            "SELECT *
             FROM vehicles
             WHERE isArchived = 1
             ORDER BY vehicleID ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | GET INDIVIDUAL VEHICLE
    |--------------------------------------------------------------------------
    */

    public function getVehicle(int $vehicleID): ?array
    {
        if ($vehicleID < 1) {
            throw new InvalidArgumentException(
                'Invalid vehicle.'
            );
        }

        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM vehicles
             WHERE vehicleID = ?
               AND isArchived = 0"
        );

        $stmt->execute([$vehicleID]);

        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

        return $vehicle ?: null;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE VEHICLE DETAILS
    |--------------------------------------------------------------------------
    */

    public function validateVehicleData(
        array $data
    ): array {

        $vehicleName = $data['vehicleName'] ?? '';

        if (!is_string($vehicleName)) {
            throw new InvalidArgumentException(
                'Invalid vehicle name.'
            );
        }

        $vehicleName = trim($vehicleName);

        if ($vehicleName === '') {
            throw new InvalidArgumentException(
                'Vehicle name is required.'
            );
        }

        if (
            !mb_check_encoding($vehicleName, 'UTF-8') ||
            mb_strlen($vehicleName, 'UTF-8') > 100
        ) {
            throw new InvalidArgumentException(
                'Vehicle name must contain no more than 100 characters.'
            );
        }

        $passengerCapacity = $this->validateInteger(
            $data['passengerCapacity'] ?? null,
            1,
            100,
            'Passenger capacity'
        );

        $minimumNoticeHours = $this->validateInteger(
            $data['minimumNoticeHours'] ?? null,
            0,
            8760,
            'Minimum notice'
        );

        $vehiclePriority = $this->validateInteger(
            $data['vehiclePriority'] ?? null,
            1,
            2147483647,
            'Vehicle priority'
        );

        $isActive = $this->validateBoolean(
            $data['isActive'] ?? false
        );

        $isPrimaryVehicle = $this->validateBoolean(
            $data['isPrimaryVehicle'] ?? false
        );

        if ($isPrimaryVehicle && !$isActive) {
            throw new InvalidArgumentException(
                'The primary vehicle must be active.'
            );
        }

        return [
            'vehicleName' => $vehicleName,
            'passengerCapacity' => $passengerCapacity,
            'minimumNoticeHours' => $minimumNoticeHours,
            'vehiclePriority' => $vehiclePriority,
            'isActive' => $isActive,
            'isPrimaryVehicle' => $isPrimaryVehicle
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | INTEGER VALIDATION
    |--------------------------------------------------------------------------
    */

    private function validateInteger(
        mixed $value,
        int $minimum,
        int $maximum,
        string $fieldName
    ): int {

        if (!is_int($value) && !is_string($value)) {
            throw new InvalidArgumentException(
                "{$fieldName} must be a whole number."
            );
        }

        $validatedValue = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => $minimum,
                    'max_range' => $maximum
                ]
            ]
        );

        if ($validatedValue === false) {
            throw new InvalidArgumentException(
                "{$fieldName} must be between {$minimum} and {$maximum}."
            );
        }

        return $validatedValue;
    }

    /*
    |--------------------------------------------------------------------------
    | BOOLEAN VALIDATION
    |--------------------------------------------------------------------------
    */

    private function validateBoolean(
        mixed $value
    ): int {

        return match ($value) {
            true, 1, '1' => 1,
            false, 0, '0' => 0,
            default => throw new InvalidArgumentException(
                'Invalid vehicle status.'
            )
        };
    }

    /*
    |--------------------------------------------------------------------------
    | LOCK FLEET
    |--------------------------------------------------------------------------
    |
    | Vehicle management operations use the same locking order
    | to protect fleet status and primary vehicle selection.
    |
    */

    private function lockFleet(): array
    {
        $stmt = $this->pdo->query(
            "SELECT *
             FROM vehicles
             ORDER BY vehicleID ASC
             FOR UPDATE"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------------------------------
    | FIND VEHICLE IN LOCKED FLEET
    |--------------------------------------------------------------------------
    */

    private function findLockedVehicle(
        array $fleet,
        int $vehicleID
    ): array {

        foreach ($fleet as $vehicle) {

            if (
                (int)$vehicle['vehicleID'] === $vehicleID &&
                (int)$vehicle['isArchived'] === 0
            ) {
                return $vehicle;
            }
        }

        throw new InvalidArgumentException(
            'Vehicle not found.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PROTECT LAST ACTIVE VEHICLE
    |--------------------------------------------------------------------------
    */

    private function ensureOtherActiveVehicle(
        array $fleet,
        int $vehicleID
    ): void {

        foreach ($fleet as $vehicle) {

            if (
                (int)$vehicle['vehicleID'] !== $vehicleID &&
                (int)$vehicle['isActive'] === 1 &&
                (int)$vehicle['isArchived'] === 0
            ) {
                return;
            }
        }

        throw new InvalidArgumentException(
            'At least one active vehicle must remain in the fleet.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CLEAR EXISTING PRIMARY VEHICLE
    |--------------------------------------------------------------------------
    */

    private function clearPrimaryVehicle(): void
    {
        $this->pdo->exec(
            "UPDATE vehicles
             SET isPrimaryVehicle = 0
             WHERE isPrimaryVehicle = 1"
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE ACTIVE VEHICLE LUGGAGE CONFIGURATION
    |--------------------------------------------------------------------------
    */

    private function ensureLuggageCoverage(
        array $rules,
        int $passengerCapacity
    ): void {

        $coveredPassengerCounts = [];

        foreach ($rules as $rule) {

            if ((int)$rule['largeCases'] === 0) {

                $coveredPassengerCounts[
                    (int)$rule['passengers']
                ] = true;
            }
        }

        for (
            $passengers = 1;
            $passengers <= $passengerCapacity;
            $passengers++
        ) {

            if (!isset(
                $coveredPassengerCounts[$passengers]
            )) {

                throw new InvalidArgumentException(
                    "Luggage configuration is missing a zero-large-case combination for {$passengers} passenger(s)."
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE VEHICLE
    |--------------------------------------------------------------------------
    */

    public function createVehicle(
        array $data,
        array $rules
    ): int {

        $vehicle = $this->validateVehicleData($data);

        $validatedRules =
            $this->luggageService->validateRules(
                $rules,
                $vehicle['passengerCapacity']
            );

        /*
         * New vehicles remain inactive until their
         * booking and pricing configuration is ready.
         */

        if (
            $vehicle['isActive'] === 1 ||
            $vehicle['isPrimaryVehicle'] === 1
        ) {
            throw new InvalidArgumentException(
                'New vehicles must initially be inactive.'
            );
        }

        $this->ensureLuggageCoverage(
            $validatedRules,
            $vehicle['passengerCapacity']
        );

        $this->pdo->beginTransaction();

        try {

            $this->lockFleet();

            $stmt = $this->pdo->prepare(
                "INSERT INTO vehicles
                (
                    vehicleName,
                    passengerCapacity,
                    minimumNoticeHours,
                    vehiclePriority,
                    isActive,
                    isPrimaryVehicle,
                    isArchived
                )
                VALUES (?, ?, ?, ?, 0, 0, 0)"
            );

            $stmt->execute([
                $vehicle['vehicleName'],
                $vehicle['passengerCapacity'],
                $vehicle['minimumNoticeHours'],
                $vehicle['vehiclePriority']
            ]);

            $vehicleID =
                (int)$this->pdo->lastInsertId();

            $this->luggageService->replaceRules(
                $vehicleID,
                $validatedRules
            );

            $this->pdo->commit();

            return $vehicleID;

        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE EXISTING VEHICLE
    |--------------------------------------------------------------------------
    */

    public function updateVehicle(
        int $vehicleID,
        array $data,
        ?array $rules = null
    ): void {

        if ($vehicleID < 1) {
            throw new InvalidArgumentException(
                'Invalid vehicle.'
            );
        }

        $vehicle = $this->validateVehicleData($data);

        $this->pdo->beginTransaction();

        try {

            $fleet = $this->lockFleet();

            $existingVehicle =
                $this->findLockedVehicle(
                    $fleet,
                    $vehicleID
                );

            if (
                (int)$existingVehicle['isActive'] === 1 &&
                $vehicle['isActive'] === 0
            ) {

                $this->ensureOtherActiveVehicle(
                    $fleet,
                    $vehicleID
                );
            }

            /*
             * If luggage rules were not submitted,
             * preserve the existing configuration.
             */

            $currentRules = $rules ??
                $this->luggageService->getRules(
                    $vehicleID
                );

            $validatedRules =
                $this->luggageService->validateRules(
                    $currentRules,
                    $vehicle['passengerCapacity']
                );

            if ($vehicle['isActive'] === 1) {

                $this->ensureLuggageCoverage(
                    $validatedRules,
                    $vehicle['passengerCapacity']
                );
            }

            if ($vehicle['isPrimaryVehicle'] === 1) {
                $this->clearPrimaryVehicle();
            }

            $stmt = $this->pdo->prepare(
                "UPDATE vehicles
                 SET vehicleName = ?,
                     passengerCapacity = ?,
                     minimumNoticeHours = ?,
                     vehiclePriority = ?,
                     isActive = ?,
                     isPrimaryVehicle = ?
                 WHERE vehicleID = ?
                   AND isArchived = 0"
            );

            $stmt->execute([
                $vehicle['vehicleName'],
                $vehicle['passengerCapacity'],
                $vehicle['minimumNoticeHours'],
                $vehicle['vehiclePriority'],
                $vehicle['isActive'],
                $vehicle['isPrimaryVehicle'],
                $vehicleID
            ]);

            if ($rules !== null) {

                $this->luggageService->replaceRules(
                    $vehicleID,
                    $validatedRules
                );
            }

            $this->pdo->commit();

        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ARCHIVE VEHICLE
    |--------------------------------------------------------------------------
    */

    public function archiveVehicle(
        int $vehicleID
    ): void {

        if ($vehicleID < 1) {
            throw new InvalidArgumentException(
                'Invalid vehicle.'
            );
        }

        $this->pdo->beginTransaction();

        try {

            $fleet = $this->lockFleet();

            $vehicle = $this->findLockedVehicle(
                $fleet,
                $vehicleID
            );

            if ((int)$vehicle['isActive'] === 1) {

                $this->ensureOtherActiveVehicle(
                    $fleet,
                    $vehicleID
                );
            }

            $stmt = $this->pdo->prepare(
                "UPDATE vehicles
                 SET isArchived = 1,
                     isActive = 0,
                     isPrimaryVehicle = 0
                 WHERE vehicleID = ?"
            );

            $stmt->execute([$vehicleID]);

            $this->pdo->commit();

        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
}