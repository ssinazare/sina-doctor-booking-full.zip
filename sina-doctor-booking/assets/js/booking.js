/**
 * ویزارد رزرو نوبت — سینا (بدون وابستگی جی‌کوئری).
 */
(function () {
	'use strict';

	var cfg = window.SDB_BOOK || null;
	var root = document.getElementById('sdb-booking');
	if (!cfg || !root) {
		return;
	}

	var state = {
		doctor: null,
		day: null,
		slot: null
	};

	/* ------------------------------------------------------------------ */
	/* ابزارهای کمکی                                                       */
	/* ------------------------------------------------------------------ */

	function qs(sel, el) { return (el || root).querySelector(sel); }
	function qsa(sel, el) { return Array.prototype.slice.call((el || root).querySelectorAll(sel)); }

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function faNum(n) {
		try { return Number(n).toLocaleString('fa-IR'); } catch (e) { return n; }
	}

	function toast(msg, ok) {
		var t = qs('#sdb-toast');
		if (!t) { return; }
		t.textContent = msg;
		t.className = 'sdb-toast show ' + (ok === false ? 'err' : 'ok');
		clearTimeout(t._tm);
		t._tm = setTimeout(function () { t.className = 'sdb-toast'; }, 4000);
	}

	function ajax(action, data, method) {
		data = data || {};
		data.action = action;
		data.nonce = cfg.nonce;
		var params = new URLSearchParams();
		Object.keys(data).forEach(function (k) {
			if (data[k] != null) { params.append(k, data[k]); }
		});
		var opts = { credentials: 'same-origin' };
		var url = cfg.ajax;
		if ((method || 'POST') === 'GET') {
			url += (url.indexOf('?') > -1 ? '&' : '?') + params.toString();
		} else {
			opts.method = 'POST';
			opts.headers = { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' };
			opts.body = params.toString();
		}
		return fetch(url, opts).then(function (r) { return r.json(); });
	}

	function setStep(n) {
		qsa('.sdb-step').forEach(function (el) {
			el.classList.toggle('is-active', parseInt(el.getAttribute('data-step'), 10) === n);
		});
		qsa('.sdb-progress-step').forEach(function (el) {
			var s = parseInt(el.getAttribute('data-step'), 10);
			el.classList.toggle('is-active', s === n);
			el.classList.toggle('is-done', s < n);
		});
		try { root.scrollIntoView({ behavior: 'smooth', block: 'start' }); } catch (e) { root.scrollIntoView(); }
	}

	qsa('.sdb-back').forEach(function (btn) {
		btn.addEventListener('click', function () { setStep(parseInt(btn.getAttribute('data-goto'), 10)); });
	});

	/* ------------------------------------------------------------------ */
	/* باکس ورود / ثبت‌نام                                                */
	/* ------------------------------------------------------------------ */

	function renderAuth(container, onSuccess, title) {
		container.innerHTML =
			'<div class="sdb-box sdb-auth-box">' +
			'<h3>' + esc(title || 'برای ادامه، وارد شوید یا ثبت‌نام کنید') + '</h3>' +
			'<div class="sdb-mini-tabs">' +
			'<button type="button" class="sdb-mini-tab is-active" data-mode="login">ورود</button>' +
			'<button type="button" class="sdb-mini-tab" data-mode="register">ثبت‌نام</button>' +
			'</div>' +
			'<form class="sdb-form sdb-login-form" data-mode="login">' +
			'<label>شماره موبایل <input type="tel" name="phone" inputmode="numeric" placeholder="09123456789" required></label>' +
			'<label>رمز عبور <input type="password" name="password" required></label>' +
			'<button type="submit" class="sdb-btn">ورود</button>' +
			'</form>' +
			'<form class="sdb-form sdb-register-form" data-mode="register" style="display:none">' +
			'<label>نام و نام خانوادگی <input type="text" name="name" required></label>' +
			'<label>شماره موبایل <input type="tel" name="phone" inputmode="numeric" placeholder="09123456789" required></label>' +
			'<label>کد ملی (اختیاری) <input type="text" name="ncode" inputmode="numeric" maxlength="10"></label>' +
			'<label>رمز عبور <input type="password" name="password" minlength="6" required></label>' +
			'<button type="submit" class="sdb-btn">ثبت‌نام و ادامه</button>' +
			'</form></div>';

		qsa('.sdb-mini-tab', container).forEach(function (tab) {
			tab.addEventListener('click', function () {
				qsa('.sdb-mini-tab', container).forEach(function (x) { x.classList.remove('is-active'); });
				tab.classList.add('is-active');
				var mode = tab.getAttribute('data-mode');
				qsa('form[data-mode]', container).forEach(function (f) {
					f.style.display = f.getAttribute('data-mode') === mode ? '' : 'none';
				});
			});
		});

		qsa('form[data-mode]', container).forEach(function (form) {
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				var mode = form.getAttribute('data-mode');
				var data = {};
				qsa('input', form).forEach(function (inp) { data[inp.name] = inp.value; });
				var btn = qs('button[type=submit]', form);
				btn.disabled = true;
				ajax(mode === 'login' ? 'sdb_login' : 'sdb_register', data).then(function (res) {
					btn.disabled = false;
					if (res && res.success) {
						if (res.data.new_nonce) { cfg.nonce = res.data.new_nonce; }
						cfg.isLogged = true;
						cfg.user = res.data.user;
						toast(res.data.message || 'خوش آمدید');
						onSuccess();
					} else {
						toast(res && res.data && res.data.message ? res.data.message : 'خطا رخ داد.', false);
					}
				}).catch(function () {
					btn.disabled = false;
					toast('خطا در ارتباط با سرور.', false);
				});
			});
		});
	}

	/* ------------------------------------------------------------------ */
	/* مرحله ۱: انتخاب پزشک                                                */
	/* ------------------------------------------------------------------ */

	qsa('.sdb-doctor').forEach(function (card) {
		card.addEventListener('click', function () {
			state.doctor = { id: parseInt(card.getAttribute('data-id'), 10), name: card.getAttribute('data-name') };
			state.day = null;
			state.slot = null;
			loadDays();
		});
	});

	/* ------------------------------------------------------------------ */
	/* مرحله ۲: روزها                                                      */
	/* ------------------------------------------------------------------ */

	function renderAnnouncements(items, container) {
		if (!items || !items.length) { container.innerHTML = ''; return; }
		container.innerHTML = '<div class="sdb-announcements">' + items.map(function (a) {
			return '<div class="sdb-announcement"><span class="sdb-announcement-icon">📢</span> ' + esc(a.message) + '</div>';
		}).join('') + '</div>';
	}

	function loadDays() {
		var box = qs('#sdb-days');
		box.innerHTML = '<div class="sdb-loading">در حال بارگذاری روزها…</div>';
		setStep(2);
		ajax('sdb_get_days', { doctor_id: state.doctor.id }, 'GET').then(function (res) {
			if (!res || !res.success) {
				box.innerHTML = '<div class="sdb-empty">' + esc(res && res.data && res.data.message ? res.data.message : 'خطا در دریافت روزها.') + '</div>';
				return;
			}
			state.doctor.fee = res.data.doctor.fee;
			state.doctor.fee_html = res.data.doctor.fee_html;
			qsa('.sdb-chosen-doctor').forEach(function (el) { el.textContent = '— ' + state.doctor.name; });
			renderAnnouncements(res.data.announcements, qs('#sdb-doctor-announce'));

			if (!res.data.days.length) {
				box.innerHTML = '<div class="sdb-empty">روزی برای نمایش وجود ندارد.</div>';
				return;
			}
			box.innerHTML = '';
			res.data.days.forEach(function (d) {
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'sdb-day';
				if (d.blocked) {
					btn.className += ' is-blocked';
					btn.disabled = true;
					btn.innerHTML = '<span class="sdb-day-wd">' + esc(d.weekday) + '</span>' +
						'<span class="sdb-day-date">' + esc(d.fa) + '</span>' +
						'<span class="sdb-day-note">' + esc(d.reason ? '⛔ ' + d.reason : '⛔ تعطیل') + '</span>';
				} else if (!d.has_slots) {
					btn.className += ' is-empty';
					btn.disabled = true;
					btn.innerHTML = '<span class="sdb-day-wd">' + esc(d.weekday) + '</span>' +
						'<span class="sdb-day-date">' + esc(d.fa) + '</span>' +
						'<span class="sdb-day-note">بدون نوبت</span>';
				} else if (!d.free_slots) {
					btn.className += ' is-full';
					btn.disabled = true;
					btn.innerHTML = '<span class="sdb-day-wd">' + esc(d.weekday) + '</span>' +
						'<span class="sdb-day-date">' + esc(d.fa) + '</span>' +
						'<span class="sdb-day-note">تکمیل ظرفیت</span>';
				} else {
					btn.innerHTML = '<span class="sdb-day-wd">' + esc(d.weekday) + (d.is_today ? ' <em>(امروز)</em>' : '') + '</span>' +
						'<span class="sdb-day-date">' + esc(d.fa) + '</span>' +
						'<span class="sdb-day-free">' + esc(faNum(d.free_slots)) + ' نوبت خالی</span>';
					btn.addEventListener('click', function () { loadSlots(d.date, d.fa_full); });
				}
				box.appendChild(btn);
			});
		}).catch(function () {
			box.innerHTML = '<div class="sdb-empty">خطا در ارتباط با سرور.</div>';
		});
	}

	/* ------------------------------------------------------------------ */
	/* مرحله ۳: ساعت‌ها                                                    */
	/* ------------------------------------------------------------------ */

	function loadSlots(date, faFull) {
		state.day = { date: date, fa: faFull };
		var box = qs('#sdb-slots');
		box.innerHTML = '<div class="sdb-loading">در حال بارگذاری ساعت‌ها…</div>';
		setStep(3);
		qsa('.sdb-chosen-day').forEach(function (el) { el.textContent = '— ' + faFull; });
		ajax('sdb_get_slots', { doctor_id: state.doctor.id, date: date }, 'GET').then(function (res) {
			if (!res || !res.success) {
				box.innerHTML = '<div class="sdb-empty">خطا در دریافت ساعت‌ها.</div>';
				return;
			}
			var d = res.data;
			if (d.blocked) {
				box.innerHTML = '<div class="sdb-empty">⛔ این روز مسدود است' + (d.reason ? ' — ' + esc(d.reason) : '') + '</div>';
				return;
			}
			if (!d.slots.length) {
				box.innerHTML = '<div class="sdb-empty">برای این روز نوبتی تعریف نشده است.</div>';
				return;
			}
			box.innerHTML = '';
			var anyFree = false;
			d.slots.forEach(function (s) {
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'sdb-slot';
				btn.innerHTML = '<span class="sdb-slot-time">' + esc(s.fa_start) + '</span>' +
					'<span class="sdb-slot-until">تا ' + esc(s.fa_end) + '</span>';
				if (!s.available) {
					btn.className += ' is-taken';
					btn.disabled = true;
					btn.innerHTML += '<span class="sdb-slot-note">رزرو شده</span>';
				} else {
					anyFree = true;
					btn.addEventListener('click', function () {
						state.slot = s;
						goPatientStep();
					});
				}
				box.appendChild(btn);
			});
			if (!anyFree) {
				box.insertAdjacentHTML('afterbegin', '<div class="sdb-empty">همه‌ی ساعت‌های این روز رزرو شده است.</div>');
			}
		}).catch(function () {
			box.innerHTML = '<div class="sdb-empty">خطا در ارتباط با سرور.</div>';
		});
	}

	/* ------------------------------------------------------------------ */
	/* مرحله ۴: اطلاعات بیمار                                              */
	/* ------------------------------------------------------------------ */

	var patientForm = qs('#sdb-patient-form');

	function goPatientStep() {
		setStep(4);
		if (cfg.isLogged && cfg.user) {
			showPatientForm();
		} else {
			patientForm.style.display = 'none';
			renderAuth(qs('#sdb-auth-area'), showPatientForm);
		}
	}

	function showPatientForm() {
		qs('#sdb-auth-area').innerHTML = '';
		if (cfg.user) {
			if (cfg.user.name) { patientForm.elements.name.value = cfg.user.name; }
			if (cfg.user.phone) { patientForm.elements.phone.value = cfg.user.phone; }
			if (cfg.user.ncode) { patientForm.elements.ncode.value = cfg.user.ncode; }
		}
		patientForm.style.display = '';
		patientForm.elements.name.focus();
	}

	patientForm.addEventListener('submit', function (e) {
		e.preventDefault();
		var name = patientForm.elements.name.value.trim();
		var phone = patientForm.elements.phone.value.trim();
		if (name.length < 2) { toast('نام و نام خانوادگی را کامل وارد کنید.', false); return; }
		if (!/^0?9\d{9}$/.test(phone.replace(/[۰-۹]/g, function (c) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c); }))) {
			toast('شماره موبایل معتبر نیست.', false); return;
		}
		showSummary();
	});

	/* ------------------------------------------------------------------ */
	/* مرحله ۵: خلاصه و پرداخت                                             */
	/* ------------------------------------------------------------------ */

	function showSummary() {
		setStep(5);
		var box = qs('#sdb-summary');
		var methods = '';
		if (cfg.online) {
			methods += '<label class="sdb-pay-method"><input type="radio" name="pmethod" value="online" checked><span class="sdb-pay-title">💳 پرداخت آنلاین</span><span class="sdb-pay-desc">پرداخت ' + esc(state.doctor.fee_html) + ' از درگاه بانکی</span></label>';
		}
		if (cfg.clinicPay || !cfg.online) {
			methods += '<label class="sdb-pay-method"><input type="radio" name="pmethod" value="clinic" ' + (cfg.online ? '' : 'checked') + '><span class="sdb-pay-title">🏥 پرداخت در مطب</span><span class="sdb-pay-desc">هزینه رزرو (' + esc(state.doctor.fee_html) + ') را حضوری می‌پردازم</span></label>';
		}

		box.innerHTML =
			'<div class="sdb-box sdb-summary">' +
			'<table class="sdb-summary-table">' +
			'<tr><th>پزشک</th><td>' + esc(state.doctor.name) + '</td></tr>' +
			'<tr><th>تاریخ</th><td>' + esc(state.day.fa) + '</td></tr>' +
			'<tr><th>ساعت</th><td>' + esc(state.slot.fa_start) + ' تا ' + esc(state.slot.fa_end) + '</td></tr>' +
			'<tr><th>بیمار</th><td>' + esc(patientForm.elements.name.value) + ' — ' + esc(patientForm.elements.phone.value) + '</td></tr>' +
			'<tr class="sdb-summary-fee"><th>هزینه رزرو</th><td>' + esc(state.doctor.fee_html) + '</td></tr>' +
			'</table>' +
			'<div class="sdb-pay-methods">' + methods + '</div>' +
			(cfg.terms ? '<p class="sdb-terms">📌 ' + esc(cfg.terms) + '</p>' : '') +
			'<button type="button" class="sdb-btn sdb-btn-big" id="sdb-confirm">تایید و ثبت نهایی نوبت</button>' +
			'</div>';

		qs('#sdb-confirm').addEventListener('click', submitBooking);
	}

	function submitBooking() {
		var btn = qs('#sdb-confirm');
		btn.disabled = true;
		btn.textContent = 'در حال ثبت…';
		var pmethod = (qs('input[name=pmethod]:checked') || {}).value || 'clinic';
		ajax('sdb_book', {
			doctor_id: state.doctor.id,
			date: state.day.date,
			start: state.slot.start,
			name: patientForm.elements.name.value,
			phone: patientForm.elements.phone.value,
			ncode: patientForm.elements.ncode.value,
			payment_method: pmethod
		}).then(function (res) {
			btn.disabled = false;
			btn.textContent = 'تایید و ثبت نهایی نوبت';
			if (!res) { toast('خطا در ارتباط با سرور.', false); return; }
			if (!res.success) {
				var msg = res.data && res.data.message ? res.data.message : 'خطا در ثبت نوبت.';
				toast(msg, false);
				if (res.data && res.data.auth) { goPatientStep(); }
				else if (res.data && /رزرو شد/.test(msg)) { loadSlots(state.day.date, state.day.fa); }
				return;
			}
			if (res.data.redirect) {
				window.location.href = res.data.redirect;
				return;
			}
			showSuccess(res.data);
		}).catch(function () {
			btn.disabled = false;
			btn.textContent = 'تایید و ثبت نهایی نوبت';
			toast('خطا در ارتباط با سرور.', false);
		});
	}

	/* ------------------------------------------------------------------ */
	/* مرحله پایانی: کد رهگیری                                             */
	/* ------------------------------------------------------------------ */

	function showSuccess(d) {
		setStep(6);
		var box = qs('#sdb-success');
		box.innerHTML =
			'<div class="sdb-box sdb-success">' +
			'<div class="sdb-success-icon">✅</div>' +
			'<h3>نوبت شما با موفقیت ثبت شد</h3>' +
			'<div class="sdb-tracking-label">کد رهگیری شما</div>' +
			'<div class="sdb-tracking">' + esc(d.tracking_code) + '</div>' +
			'<table class="sdb-summary-table">' +
			'<tr><th>پزشک</th><td>' + esc(state.doctor.name) + '</td></tr>' +
			'<tr><th>تاریخ</th><td>' + esc(d.fa_date) + '</td></tr>' +
			'<tr><th>ساعت</th><td>' + esc(d.fa_time) + '</td></tr>' +
			'<tr><th>هزینه رزرو</th><td>' + esc(d.fee_html) + '</td></tr>' +
			'</table>' +
			'<p class="sdb-terms">لطفاً کد رهگیری را نزد خود نگه دارید. رسید نوبت را می‌توانید چاپ کنید:</p>' +
			'<div class="sdb-actions">' +
			'<a class="sdb-btn" target="_blank" href="' + esc(d.slip_url) + '">🖨 پرنت رسید نوبت</a>' +
			(d.panel_url ? '<a class="sdb-btn sdb-btn-light" href="' + esc(d.panel_url) + '">نوبت‌های من</a>' : '') +
			'<button type="button" class="sdb-btn sdb-btn-light" id="sdb-new-booking">رزرو نوبت جدید</button>' +
			'</div></div>';
		var again = qs('#sdb-new-booking');
		if (again) {
			again.addEventListener('click', function () {
				state.doctor = state.day = state.slot = null;
				setStep(1);
			});
		}
	}
})();
