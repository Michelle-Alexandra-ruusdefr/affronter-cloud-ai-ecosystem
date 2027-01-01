/* Affronter Orbital Taxonomy Nexus v2.0.0 — Live 1s Mars Sol (MSD/MTC) & 10 World Clocks Ticker */
(function () {
	'use strict';

	function pad2(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function computeMarsSol(now) {
		var jdUtc = now.getTime() / 86400000 + 2440587.5;
		var jdTt = jdUtc + (37 + 32.184) / 86400;
		var deltaJ2000 = jdTt - 2451545.0;
		var msd = (deltaJ2000 - 4.5) / 1.027491252 + 44796.0 - 0.00096;
		var frac = msd - Math.floor(msd);
		if (frac < 0) {
			frac += 1;
		}
		var totalSec = Math.floor(frac * 86400);
		var h = Math.floor(totalSec / 3600);
		var m = Math.floor((totalSec % 3600) / 60);
		var s = totalSec % 60;
		return {
			msd: msd.toFixed(2),
			mtc: pad2(h) + ':' + pad2(m) + ':' + pad2(s) + ' MTC'
		};
	}

	function tick() {
		var now = new Date();
		var mars = computeMarsSol(now);
		var msdEls = document.querySelectorAll('.otn-js-msd');
		var mtcEls = document.querySelectorAll('.otn-js-mtc');
		for (var i = 0; i < msdEls.length; i++) {
			msdEls[i].textContent = mars.msd;
		}
		for (var j = 0; j < mtcEls.length; j++) {
			mtcEls[j].textContent = mars.mtc;
		}

		var clkEls = document.querySelectorAll('.otn-js-clock');
		for (var k = 0; k < clkEls.length; k++) {
			var tz = clkEls[k].getAttribute('data-tz') || 'UTC';
			try {
				clkEls[k].textContent = new Intl.DateTimeFormat('de-DE', {
					timeZone: tz,
					hour: '2-digit',
					minute: '2-digit',
					second: '2-digit',
					hour12: false
				}).format(now);
			} catch (e) {
				clkEls[k].textContent = now.toISOString().substr(11, 8);
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			tick();
			setInterval(tick, 1000);
		});
	} else {
		tick();
		setInterval(tick, 1000);
	}
})();
