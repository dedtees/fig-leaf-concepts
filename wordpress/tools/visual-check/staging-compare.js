/*
 * Fig Leaf homepage layout check: compares the page you are on with the
 * approved homepage (baseline-home.json).
 *
 * How to run (no sign-in needed, changes nothing on the site):
 *   1. Open the staging homepage in Chrome, e.g. https://staging2.javakick.com/
 *   2. Open DevTools (F12) > Device toolbar, and set the width to one of
 *      390, 768, 1000, 1280, 1440 or 1920 (height doesn't matter).
 *   3. Paste this whole file into the Console and press Enter.
 *   4. Read the table. "OK" means within 3 px of the approved page.
 *
 * Release routine: run it at all six widths after any Beaver Builder,
 * Beaver Themer, theme or plugin update, before pushing staging to live.
 */
(async function () {
	'use strict';
	var TOLERANCE = 3;
	// from baseline-home.json (regenerate this line if the baseline changes)
	var base = {"source":"https://bryant30.sg-host.com/ (approved homepage)","taken":"2026-12-09","note":"Page height and the position [left, top, width, height] of key text at each width, with animations frozen. staging-compare.js checks a page against these numbers.","widths":{"390":{"height":10999,"text":{"Years serving":[45,1346,211,44],"Happy clients":[45,1458,216,44],"Five star rated":[45,1571,214,44],"Every policy you need":[20,1695,335,41],"Coverage for the things":[20,1773,334,80],"Protect yourself, your passengers":[101,1973,261,79],"Bundle your home":[53,2876,211,79],"You can select":[53,2992,252,80],"A better way":[20,3609,302,67],"Fig Leaf Insurance Agency was founded":[20,3693,344,162],"Beyond home and auto":[20,4159,212,79],"140+ five-star":[20,6474,339,41],"We shop the carriers":[20,7777,321,41],"The Fig Leaf Agency cordially":[20,9354,338,97]}},"768":{"height":9538,"text":{"Years serving":[63,1042,158,44],"Happy clients":[287,1042,189,44],"Five star rated":[511,1042,166,44],"Every policy you need":[103,1185,214,89],"Coverage for the things":[368,1176,334,80],"Protect yourself, your passengers":[157,1378,461,51],"Bundle your home":[83,2225,238,89],"You can select":[372,2195,314,80],"A better way":[38,3089,618,39],"Fig Leaf Insurance Agency was founded":[38,3148,673,79],"Beyond home and auto":[76,3515,240,89],"140+ five-star":[106,6469,211,89],"We shop the carriers":[113,7600,203,89],"The Fig Leaf Agency cordially":[38,8535,371,71]}},"1000":{"height":7058,"text":{"Years serving":[81,1045,211,44],"Happy clients":[374,1045,216,44],"Five star rated":[666,1045,214,44],"Every policy you need":[185,1193,238,100],"Coverage for the things":[474,1204,446,52],"Protect yourself, your passengers":[169,1404,297,79],"Bundle your home":[161,1976,266,100],"You can select":[478,1965,384,52],"A better way":[525,2299,375,84],"Fig Leaf Insurance Agency was founded":[525,2404,418,134],"Beyond home and auto":[155,2878,268,100],"140+ five-star":[188,4278,235,100],"We shop the carriers":[197,5119,227,100],"The Fig Leaf Agency cordially":[50,6107,371,71]}},"1280":{"height":5934,"text":{"Years serving":[220,1008,211,44],"Happy clients":[517,1008,216,44],"Five star rated":[814,1008,214,44],"Every policy you need":[299,1176,264,111],"Coverage for the things":[614,1191,446,52],"Protect yourself, your passengers":[199,1411,387,51],"Bundle your home":[268,1982,295,111],"You can select":[614,1977,443,52],"A better way":[672,2383,496,91],"Fig Leaf Insurance Agency was founded":[672,2497,510,107],"Beyond home and auto":[266,2981,297,111],"140+ five-star":[302,3849,261,111],"We shop the carriers":[312,4665,251,111],"The Fig Leaf Agency cordially":[64,5525,265,122]}},"1440":{"height":6066,"text":{"Years serving":[300,1008,211,44],"Happy clients":[599,1008,216,44],"Five star rated":[897,1008,214,44],"Every policy you need":[379,1182,264,111],"Coverage for the things":[694,1198,446,52],"Protect yourself, your passengers":[279,1419,387,51],"Bundle your home":[348,2010,295,111],"You can select":[694,2004,443,52],"A better way":[756,2428,496,91],"Fig Leaf Insurance Agency was founded":[756,2542,510,107],"Beyond home and auto":[346,3044,297,111],"140+ five-star":[382,3964,261,111],"We shop the carriers":[392,4799,251,111],"The Fig Leaf Agency cordially":[100,5675,285,97]}},"1920":{"height":6064,"text":{"Years serving":[540,1008,211,44],"Happy clients":[839,1008,216,44],"Five star rated":[1137,1008,214,44],"Every policy you need":[619,1182,264,111],"Coverage for the things":[934,1198,446,52],"Protect yourself, your passengers":[519,1419,387,51],"Bundle your home":[588,2010,295,111],"You can select":[934,2004,443,52],"A better way":[996,2428,496,91],"Fig Leaf Insurance Agency was founded":[996,2542,510,107],"Beyond home and auto":[586,3044,297,111],"140+ five-star":[622,3963,261,111],"We shop the carriers":[632,4798,251,111],"The Fig Leaf Agency cordially":[340,5674,285,97]}}}};
	var width = String(window.innerWidth);
	var target = base.widths[width];
	if (!target) {
		console.warn('Set the width to one of ' + Object.keys(base.widths).join(', ') + ' (now ' + width + ').');
		return;
	}

	// freeze animations so positions are stable
	var freeze = document.createElement('style');
	freeze.textContent = '*{transition:none!important;animation:none!important}.hs-reveal,.hs-reveal *,[class*=reveal]{transform:none!important;translate:none!important;opacity:1!important}';
	document.head.appendChild(freeze);
	for (var y = 0; y < document.body.scrollHeight; y += 700) {
		window.scrollTo(0, y);
		await new Promise(function (r) { setTimeout(r, 30); });
	}
	window.scrollTo(0, 0);
	await new Promise(function (r) { setTimeout(r, 300); });

	var found = {};
	var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
	var node;
	while ((node = walker.nextNode())) {
		var text = node.textContent.trim();
		Object.keys(target.text).forEach(function (key) {
			if (!found[key] && text.indexOf(key) === 0) {
				var range = document.createRange();
				range.selectNodeContents(node);
				var b = range.getBoundingClientRect();
				if (b.height) {
					found[key] = [Math.round(b.left), Math.round(b.top + window.scrollY), Math.round(b.width), Math.round(b.height)];
				}
			}
		});
	}

	var rows = [];
	var height = document.documentElement.scrollHeight;
	rows.push({ item: 'Page height', approved: target.height, here: height, result: Math.abs(height - target.height) <= TOLERANCE ? 'OK' : 'DIFFERENT' });
	Object.keys(target.text).forEach(function (key) {
		var a = target.text[key];
		var b = found[key];
		var diff = b ? Math.max.apply(null, a.map(function (v, i) { return Math.abs(v - b[i]); })) : Infinity;
		rows.push({ item: key, approved: a.join(', '), here: b ? b.join(', ') : 'missing', result: diff <= TOLERANCE ? 'OK' : 'DIFFERENT' });
	});
	freeze.remove();
	console.table(rows);
	var bad = rows.filter(function (r) { return r.result !== 'OK'; }).length;
	console.log(bad ? bad + ' difference(s) at ' + width + ' px. The first one listed is usually the cause; everything below it moves with it.' : 'Matches the approved homepage at ' + width + ' px.');
})();
