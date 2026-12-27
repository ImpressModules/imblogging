/**
 * Import page: drives the import one small step per request and shows the progress
 *
 * Posts op=step until the answer says done. Every answer carries the security
 * token for the next request. When a request fails the loop stops; the page then
 * offers to resume from the state kept in the session.
 *
 * @license GNU GPL v2, see license.txt
 */
(function () {
	'use strict';

	var root = document.getElementById('imblogging-import');
	if (!root) {
		return;
	}
	var config = JSON.parse(root.getAttribute('data-config'));
	var bar = document.getElementById('imblogging-import-bar');
	var percent = document.getElementById('imblogging-import-percent');
	var label = document.getElementById('imblogging-import-label');
	var error = document.getElementById('imblogging-import-error');
	var retry = document.getElementById('imblogging-import-retry');
	var result = document.getElementById('imblogging-import-result');
	var token = config.token;
	var field = config.field;

	function fail(message) {
		error.textContent = message;
		error.style.display = '';
		retry.style.display = '';
	}

	function step() {
		var body = new URLSearchParams();
		body.set('op', 'step');
		body.set(field, token);
		fetch(config.url, {method: 'POST', body: body, credentials: 'same-origin', headers: {'Accept': 'application/json'}})
			.then(function (response) {
				// PHP notices printed before the JSON (display_errors) must not stop the import
				return response.text().then(function (text) {
					var start = text.indexOf('{"');
					var end = text.lastIndexOf('}');
					return {status: response.status, answer: JSON.parse(text.slice(start, end + 1))};
				});
			})
			.then(function (reply) {
				var answer = reply.answer;
				token = answer.token || token;
				field = answer.field || field;
				if (answer.percent !== undefined) {
					bar.value = answer.percent;
					percent.textContent = answer.percent + '%';
				}
				label.textContent = answer.label || '';
				if (answer.done) {
					if (answer.html) {
						result.innerHTML = answer.html;
					}
					if (!answer.ok && !answer.html) {
						fail(answer.message || config.failed);
					}
					return;
				}
				if (!answer.ok) {
					fail(answer.message || config.failed);
					return;
				}
				step();
			})
			.catch(function () {
				fail(config.failed);
			});
	}

	step();
})();
