/* Affronter XDR Security Suite v2.0.0 — Live 1s Mars Sol (MSD/MTC) & 10 World Clocks Ticker */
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
		if (frac < 0) frac += 1;
		var sec = Math.floor(frac * 86400);
		return {
			msd: msd.toFixed(2),
			mtc: pad2(Math.floor(sec / 3600)) + ':' + pad2(Math.floor((sec % 3600) / 60)) + ':' + pad2(sec % 60) + ' MTC'
		};
	}

	function tick() {
		var now = new Date();
		var m = computeMarsSol(now);
		var msds = document.querySelectorAll('.afxdr-js-msd');
		var mtcs = document.querySelectorAll('.afxdr-js-mtc');
		for (var i = 0; i < msds.length; i++) msds[i].textContent = m.msd;
		for (var j = 0; j < mtcs.length; j++) mtcs[j].textContent = m.mtc;

		var clks = document.querySelectorAll('.afxdr-js-clock');
		for (var k = 0; k < clks.length; k++) {
			var tz = clks[k].getAttribute('data-tz') || 'UTC';
			try {
				clks[k].textContent = new Intl.DateTimeFormat('de-DE', {
					timeZone: tz,
					hour: '2-digit',
					minute: '2-digit',
					second: '2-digit',
					hour12: false
				}).format(now);
			} catch (e) {
				clks[k].textContent = now.toISOString().substr(11, 8);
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
