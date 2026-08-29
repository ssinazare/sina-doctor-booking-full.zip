/**
 * نوبت‌دهی سینا — اسکریپت فرانت (سبک)
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		// هیچ کاری سنگین لازم نیست؛ انتخاب روز/ساعت با لینک انجام می‌شود.
		// فقط فرم‌های لغو را با confirm می‌پوشانیم (اگر onclick نبود).
		document.querySelectorAll('.sdb-inline-form').forEach(function (form) {
			var btn = form.querySelector('button[type="submit"]');
			if (btn && !btn.getAttribute('onclick')) {
				btn.addEventListener('click', function (e) {
					if (!window.confirm('نوبت لغو شود؟')) {
						e.preventDefault();
					}
				});
			}
		});
	});
})();
