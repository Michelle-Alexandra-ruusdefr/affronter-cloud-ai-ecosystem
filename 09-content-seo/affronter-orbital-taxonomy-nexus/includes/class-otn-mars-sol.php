<?php
/**
 * First Mars Sol Dashboard A (!mars-sol-astronomie) Renderer
 * 5 Astronomy / Solar-System Magiccards + 10 Live World Clocks (1s JS ticker)
 *
 * Company: Affronter II | AI-Development and Digital Services GmbH
 * Head Office: Leopoldstraße 2–8, 32051 Herford, Deutschland
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Affronter_OTN_Mars_Sol {

	/**
	 * Render Dashboard A: 5 Astronomy Magiccards + 10 World Clocks.
	 *
	 * @param string $context_label Optional label displayed next to badge.
	 * @return string HTML output.
	 */
	public static function render( $context_label = '' ) {
		$clocks = array(
			array( 'city' => 'New York',      'tz' => 'America/New_York',    'flag' => '🇺🇸' ),
			array( 'city' => 'Berlin',        'tz' => 'Europe/Berlin',       'flag' => '🇩🇪' ),
			array( 'city' => 'Zürich',        'tz' => 'Europe/Zurich',       'flag' => '🇨🇭' ),
			array( 'city' => 'Johannesburg',  'tz' => 'Africa/Johannesburg', 'flag' => '🇿🇦' ),
			array( 'city' => 'Mexiko-Stadt',  'tz' => 'America/Mexico_City', 'flag' => '🇲🇽' ),
			array( 'city' => 'Sydney',        'tz' => 'Australia/Sydney',    'flag' => '🇦🇺' ),
			array( 'city' => 'Moskau',        'tz' => 'Europe/Moscow',       'flag' => '🇷🇺' ),
			array( 'city' => 'Wladiwostok',   'tz' => 'Asia/Vladivostok',    'flag' => '🌏' ),
			array( 'city' => 'Südpol',        'tz' => 'Antarctica/McMurdo',  'flag' => '🇦🇶' ),
			array( 'city' => 'Nordpol (UTC)', 'tz' => 'UTC',                 'flag' => '🧭' ),
		);

		ob_start();
		?>
		<section class="otn-mars-sol" aria-label="Affronter Mars Sol Dashboard">
			<div class="otn-mars-sol-head">
				<span class="otn-mars-badge">🪐 Mars Sol Dashboard</span>
				<?php if ( '' !== $context_label ) : ?>
					<span class="otn-mars-context"><?php echo esc_html( $context_label ); ?></span>
				<?php endif; ?>
				<span class="otn-mars-brand">Affronter Cloud AI-Ecosystem · Computing Planet Mars</span>
			</div>

			<!-- Row 1: 5 Astronomy & Solar System Magiccards -->
			<div class="otn-mars-grid-5">
				<div class="otn-mars-card">
					<div class="otn-mc-kicker">Mars Sol Date &amp; MTC</div>
					<div class="otn-mc-val otn-js-mtc">--:--:-- MTC</div>
					<div class="otn-mc-sub">MSD <span class="otn-js-msd">-----.--</span> · Live 1s</div>
				</div>
				<div class="otn-mars-card">
					<div class="otn-mc-kicker">Planet Mars</div>
					<div class="otn-mc-val">24h 39m 35s</div>
					<div class="otn-mc-sub">1 Sol = 24h 39m 35.244s · −63 °C Avg</div>
				</div>
				<div class="otn-mars-card">
					<div class="otn-mc-kicker">Orbit &amp; Gravity</div>
					<div class="otn-mc-val">1.524 AU · 0.38g</div>
					<div class="otn-mc-sub">3.1–22.4 Light-Min · 668.6 Sols/Yr</div>
				</div>
				<div class="otn-mars-card">
					<div class="otn-mc-kicker">Solar System (8 Planets)</div>
					<div class="otn-mc-val">0.39 → 30.07 AU</div>
					<div class="otn-mc-sub">Merkur → Erde 1.00 → Mars 1.52 → Neptun</div>
				</div>
				<div class="otn-mars-card otn-mars-card-accent">
					<div class="otn-mc-kicker">Affronter Vision</div>
					<div class="otn-mc-val">Computing Planet</div>
					<div class="otn-mc-sub">3.721 m/s² · Olympus Mons 21.9 km</div>
				</div>
			</div>

			<!-- Row 2: 10 Live World Clocks (5-column Mars-Ocker grid) -->
			<div class="otn-world-clocks" aria-label="10 Live Weltuhren">
				<?php foreach ( $clocks as $clk ) : ?>
					<div class="otn-clock-card">
						<div class="otn-clock-city"><?php echo esc_html( $clk['flag'] . ' ' . $clk['city'] ); ?></div>
						<div class="otn-clock-time otn-js-clock" data-tz="<?php echo esc_attr( $clk['tz'] ); ?>">--:--:--</div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}
