<?php

declare(strict_types=1);


/*
|--------------------------------------------------------------------------
| REQUIRED DATA
|--------------------------------------------------------------------------
|
| The including page should provide:
|
| $airportConfigurationOverview
|
*/

if (
    !isset($airportConfigurationOverview) ||
    !is_array($airportConfigurationOverview) ||
    empty($airportConfigurationOverview)
) {
    return;
}


$activeAirports = [];
$inactiveAirports = [];


foreach (
    $airportConfigurationOverview
    as $airportOverview
) {

    if (
        ($airportOverview['isActive'] ?? false)
        === true
    ) {
        $activeAirports[] =
            $airportOverview;
    } else {
        $inactiveAirports[] =
            $airportOverview;
    }
}


function airportOverviewEscape(
    mixed $value
): string {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function airportOverviewMoney(
    float $amount
): string {

    return '£' .
        number_format(
            $amount,
            2
        );
}

?>


<section class="admin-airport-overview mt-5">

    <div
        class="
            d-flex
            flex-column
            flex-md-row
            justify-content-between
            align-items-md-end
            gap-2
            mb-3
        "
    >

        <div>

            <h2 class="admin-page-title mb-1">
                Airport Configuration Overview
            </h2>

            <p class="text-muted mb-0">
                Review current airport settings and jump directly
                to anything that needs updating.
            </p>

        </div>

    </div>


    <?php if (!empty($activeAirports)): ?>

        <div class="admin-airport-overview-list">

            <?php foreach (
                $activeAirports
                as $airport
            ): ?>

                <?php

                $airportID =
                    (int)$airport['airportID'];

                $pickupRule =
                    $airport['pickupRule']
                    ?? null;

                $dropoffRule =
                    $airport['dropoffRule']
                    ?? null;

                $charges =
                    $airport['charges']
                    ?? null;

                $prices =
                    $airport['prices']
                    ?? [];

                $journeyRulesConfigured =
                    $pickupRule !== null &&
                    $dropoffRule !== null;

                $chargesConfigured =
                    $charges !== null;

                $pricesComplete =
                    ($prices['isComplete'] ?? false)
                    === true;

                ?>

                <article class="admin-airport-overview-row">

                    <!-- AIRPORT -->

                    <div class="admin-airport-overview-airport">

                        <strong>
                            <?= airportOverviewEscape(
                                $airport['airportName']
                            ) ?>
                        </strong>

                        <?php if (
                            !empty(
                                $airport['airportCode']
                            )
                        ): ?>

                            <span>
                                <?= airportOverviewEscape(
                                    $airport['airportCode']
                                ) ?>
                            </span>

                        <?php endif; ?>

                    </div>


                    <!-- JOURNEY RULES -->

                    <a
                        class="admin-airport-overview-setting"
                        href="/admin/journey-rules.php?<?= http_build_query([
                            'airportID' =>
                                $airportID
                        ]) ?>#journeyRuleSelectorSection"
                    >

                        <span class="admin-airport-overview-setting-title">

                            <i
                                class="fa-solid fa-clock"
                                aria-hidden="true"
                            ></i>

                            Journey Rules

                        </span>


                        <?php if (
                            !$journeyRulesConfigured
                        ): ?>

                            <span class="admin-airport-overview-warning">
                                Not configured
                            </span>

                        <?php else: ?>

                            <span class="admin-airport-overview-values">

                                <span>
                                    Pickup
                                    <strong>
                                        <?= (int)$pickupRule[
                                            'blockMinutes'
                                        ] ?>
                                        min
                                    </strong>
                                </span>

                                <span>
                                    Drop-off
                                    <strong>
                                        <?= (int)$dropoffRule[
                                            'blockMinutes'
                                        ] ?>
                                        min
                                    </strong>
                                </span>

                            </span>

                        <?php endif; ?>

                    </a>


                    <!-- CHARGES -->

                    <a
                        class="admin-airport-overview-setting"
                        href="/admin/airport-charges.php?<?= http_build_query([
                            'airportID' =>
                                $airportID
                        ]) ?>#airportChargeSelector"
                    >

                        <span class="admin-airport-overview-setting-title">

                            <i
                                class="fa-solid fa-sterling-sign"
                                aria-hidden="true"
                            ></i>

                            Charges

                        </span>


                        <?php if (
                            !$chargesConfigured
                        ): ?>

                            <span class="admin-airport-overview-warning">
                                Not configured
                            </span>

                        <?php else: ?>

                            <span class="admin-airport-overview-values">

                                <span>
                                    Pickup
                                    <strong>
                                        <?= airportOverviewMoney(
                                            (float)$charges[
                                                'pickupCharge'
                                            ]
                                        ) ?>
                                    </strong>
                                </span>

                                <span>
                                    Drop-off
                                    <strong>
                                        <?= airportOverviewMoney(
                                            (float)$charges[
                                                'dropoffCharge'
                                            ]
                                        ) ?>
                                    </strong>
                                </span>

                            </span>

                        <?php endif; ?>

                    </a>


                    <!-- PRICES -->

                    <a
                        class="admin-airport-overview-setting"
                        href="/admin/airport-prices.php?<?= http_build_query([
                            'airportID' =>
                                $airportID
                        ]) ?>#airportPriceSelectorSection"
                    >

                        <span class="admin-airport-overview-setting-title">

                            <i
                                class="fa-solid fa-tags"
                                aria-hidden="true"
                            ></i>

                            Prices

                        </span>


                        <?php if ($pricesComplete): ?>

                            <span class="admin-airport-overview-success">

                                <i
                                    class="fa-solid fa-circle-check"
                                    aria-hidden="true"
                                ></i>

                                Complete

                            </span>

                        <?php else: ?>

                            <span class="admin-airport-overview-values">

                                <span>
                                    <strong>
                                        <?= (int)(
                                            $prices[
                                                'configuredCount'
                                            ] ?? 0
                                        ) ?>
                                    </strong>

                                    /

                                    <?= (int)(
                                        $prices[
                                            'expectedCount'
                                        ] ?? 0
                                    ) ?>

                                    configured
                                </span>

                                <span class="admin-airport-overview-warning">

                                    <?= (int)(
                                        $prices[
                                            'missingCount'
                                        ] ?? 0
                                    ) ?>

                                    missing

                                </span>

                            </span>

                        <?php endif; ?>

                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <?php if (!empty($inactiveAirports)): ?>

        <details class="admin-airport-overview-inactive mt-3">

            <summary>

                Inactive airports

                <span>
                    <?= count(
                        $inactiveAirports
                    ) ?>
                </span>

            </summary>

            <div class="admin-airport-overview-inactive-list">

                <?php foreach (
                    $inactiveAirports
                    as $airport
                ): ?>

                    <div class="admin-airport-overview-inactive-row">

                        <span>

                            <?= airportOverviewEscape(
                                $airport['airportName']
                            ) ?>

                            <?php if (
                                !empty(
                                    $airport[
                                        'airportCode'
                                    ]
                                )
                            ): ?>

                                <small>
                                    <?= airportOverviewEscape(
                                        $airport[
                                            'airportCode'
                                        ]
                                    ) ?>
                                </small>

                            <?php endif; ?>

                        </span>

                        <span class="text-muted">
                            Inactive
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        </details>

    <?php endif; ?>

</section>