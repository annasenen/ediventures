<?php

declare(strict_types=1);


/*
|--------------------------------------------------------------------------
| REQUIRED DATA
|--------------------------------------------------------------------------
|
| The page including this component should provide:
|
| $selectedAirportID
| $selectedAirport
| $airportAdminCurrentPage
|
*/

if (
    !isset($selectedAirportID) ||
    $selectedAirportID < 1 ||
    empty($selectedAirport)
) {
    return;
}


$airportAdminCurrentPage =
    $airportAdminCurrentPage ?? '';


$airportNavItems = [

    [
        'key' =>
            'journey-rules',

        'label' =>
            'Journey Rules',

        'icon' =>
            'fa-solid fa-clock',

        'url' =>
            '/admin/journey-rules.php?' .
            http_build_query([
                'airportID' =>
                    $selectedAirportID
            ]) .
            '#journeyRuleSelectorSection'
    ],

    [
        'key' =>
            'airport-charges',

        'label' =>
            'Charges',

        'icon' =>
            'fa-solid fa-sterling-sign',

        'url' =>
            '/admin/airport-charges.php?' .
            http_build_query([
                'airportID' =>
                    $selectedAirportID
            ]) .
            '#airportChargeSelector'
            ],

    [
        'key' =>
            'airport-prices',

        'label' =>
            'Prices',

        'icon' =>
            'fa-solid fa-tags',

        'url' =>
            '/admin/airport-prices.php?' .
            http_build_query([
                'airportID' =>
                    $selectedAirportID
            ]) .
            '#airportPriceSelectorSection'
            ]

];

?>

<nav
    class="admin-airport-nav mb-4"
    aria-label="Airport configuration"
>

    <div class="admin-airport-nav-context">

        <span class="admin-airport-nav-label">
            Airport configuration
        </span>

        <strong class="admin-airport-nav-airport">

            <?= htmlspecialchars(
                (string)$selectedAirport['airportName'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </strong>

    </div>


    <div class="admin-airport-nav-links">

        <?php foreach (
            $airportNavItems
            as $navItem
        ): ?>

            <?php

            $isCurrent =
                $airportAdminCurrentPage
                === $navItem['key'];

            ?>

            <a
                href="<?= htmlspecialchars(
                    $navItem['url'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                class="
                    admin-airport-nav-link
                    <?= $isCurrent
                        ? 'is-active'
                        : '' ?>
                "
                <?= $isCurrent
                    ? 'aria-current="page"'
                    : '' ?>
            >

                <i
                    class="<?= htmlspecialchars(
                        $navItem['icon'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    aria-hidden="true"
                ></i>

                <span>
                    <?= htmlspecialchars(
                        $navItem['label'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

            </a>

        <?php endforeach; ?>

    </div>

</nav>