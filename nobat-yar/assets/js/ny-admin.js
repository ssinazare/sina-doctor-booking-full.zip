/**
 * نوبت یار — اسکریپت پنل
 * - repeater خدمات در فرم پزشک
 * - بارگذاری ساعت‌های خالی در فرم نوبت
 * - محاسبه مجموع در صفحه تسویه
 */
(function ($) {
	'use strict';

	/* ---------------- repeater خدمات پزشک ---------------- */
	$(document).on('click', '#ny-svc-add', function () {
		var row = $(
			'<div class="ny-svc-row">' +
				'<input type="text" name="ny_services[][name]" placeholder="نام خدمت">' +
				'<input type="number" name="ny_services[][price]" min="0" step="1000" placeholder="قیمت">' +
				'<button type="button" class="button-link ny-svc-remove" title="حذف"><span class="dashicons dashicons-no-alt"></span></button>' +
			'</div>'
		);
		$('#ny_services').append(row);
	});

	$(document).on('click', '.ny-svc-remove', function () {
		$(this).closest('.ny-svc-row').remove();
	});

	/* ---------------- ساعت‌های خالی در فرم نوبت ---------------- */
	var $doctor = $('.ny-doctor-select');
	var $date = $('.ny-date-input');
	var $time = $('.ny-time-select');
	var currentExclude = 0;

	// id نوبت برای حالت ویرایش (در فرم hidden apt_id).
	var $aptId = $('input[name="apt_id"]');
	if ($aptId.length) {
		currentExclude = parseInt($aptId.val(), 10) || 0;
	}

	function fetchSlots() {
		var doc = $doctor.val();
		var dt = $date.val();
		if (!doc || !dt || !window.nyAdmin) {
			return;
		}
		$time.prop('disabled', true).html('<option>در حال بارگذاری…</option>');
		$.post(window.nyAdmin.ajax, {
			action: 'ny_get_slots',
			doctor_id: doc,
			date: dt,
			exclude_id: currentExclude
		}, function (res) {
			$time.prop('disabled', false).empty();
			if (res && res.success && res.data && res.data.slots) {
				var free = 0;
				res.data.slots.forEach(function (s) {
					if (s.free) {
						free++;
						$time.append('<option value="' + s.time + '">' + s.time + ' (خالی)</option>');
					}
				});
				if (!free) {
					$time.append('<option value="">— ساعت خالی ندارد —</option>');
				}
			} else {
				$time.append('<option value="">— خطا یا ساعت تعریف نشده —</option>');
			}
		}).fail(function () {
			$time.prop('disabled', false).html('<option value="">— خطا در بارگذاری —</option>');
		});
	}

	$doctor.on('change', fetchSlots);
	$date.on('change', fetchSlots);

	// در حالت ویرایش، اگر پزشک و تاریخ از پیش تنظیم‌اند، بارگذاری کنیم.
	if ($doctor.val() && $date.val()) {
		fetchSlots();
	}

	/* ---------------- تسویه: مجموع ---------------- */
	function recalcTotal() {
		var total = 0;
		var includeVisit = $('#ny_include_visit').is(':checked');
		if (includeVisit) {
			total += parseFloat($('.ny-visit-row').data('visit')) || 0;
		}
		$('#ny-custom-services tbody .ny-svc-line').each(function () {
			var price = parseFloat($(this).data('price')) || 0;
			var qty = parseInt($(this).find('.ny-svc-qty').val(), 10) || 1;
			total += price * qty;
		});
		$('#ny-total').text(total + ' تومان');
		return total;
	}

	$(document).on('change', '#ny_include_visit, .ny-svc-check, .ny-svc-qty', function () {
		// به‌روزرسانی مبلغ هر ردیف
		$('.ny-svc-line').each(function () {
			var price = parseFloat($(this).data('price')) || 0;
			var on = $(this).find('.ny-svc-check').is(':checked');
			var qty = parseInt($(this).find('.ny-svc-qty').val(), 10) || 1;
			$(this).find('.ny-row-total').text((on ? price * qty : price));
		});
		recalcTotal();
	});

	recalcTotal();

	/* ---------------- خدمت سفارشی در تسویه ---------------- */
	$(document).on('click', '#ny-add-custom', function () {
		var table = $('#ny-custom-services');
		if (table.is(':hidden')) {
			table.show();
		}
		var row = $(
			'<tr class="ny-svc-line" data-price="0">' +
				'<td><input type="text" name="custom_name[]" class="regular-text" placeholder="نام خدمت"></td>' +
				'<td><input type="number" name="custom_price[]" class="ny-custom-price small-text" min="0" step="1000" value="0"></td>' +
				'<td><input type="number" name="custom_qty[]" class="ny-svc-qty small-text" min="1" value="1"></td>' +
				'<td class="ny-row-total" dir="ltr">0</td>' +
				'<td><button type="button" class="button-link ny-custom-remove" style="color:#b32d2e">✕</button></td>' +
			'</tr>'
		);
		table.find('tbody').append(row);
		recalcTotal();
	});

	$(document).on('change input', '#ny-custom-services .ny-custom-price, #ny-custom-services .ny-svc-qty', function () {
		var tr = $(this).closest('.ny-svc-line');
		var price = parseFloat(tr.find('.ny-custom-price').val()) || 0;
		var qty = parseInt(tr.find('.ny-svc-qty').val(), 10) || 1;
		tr.data('price', price);
		tr.find('.ny-row-total').text(price * qty);
		recalcTotal();
	});

	$(document).on('click', '.ny-custom-remove', function () {
		$(this).closest('.ny-svc-line').remove();
		recalcTotal();
	});

})(jQuery);
