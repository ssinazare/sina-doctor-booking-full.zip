/**
 * نوبت‌دهی سینا — اسکریپت پنل
 * - repeater خدمات در فرم پزشک
 * - بارگذاری ساعت‌های خالی در فرم نوبت
 * - محاسبه مجموع در صفحه تسویه
 */
(function ($) {
	'use strict';

	/* ---------------- repeater خدمات پزشک ---------------- */
	$(document).on('click', '#sdb-svc-add', function () {
		var row = $(
			'<div class="sdb-svc-row">' +
				'<input type="text" name="sdb_services[][name]" placeholder="نام خدمت">' +
				'<input type="number" name="sdb_services[][price]" min="0" step="1000" placeholder="قیمت">' +
				'<button type="button" class="button-link sdb-svc-remove" title="حذف"><span class="dashicons dashicons-no-alt"></span></button>' +
			'</div>'
		);
		$('#sdb_services').append(row);
	});

	$(document).on('click', '.sdb-svc-remove', function () {
		$(this).closest('.sdb-svc-row').remove();
	});

	/* ---------------- ساعت‌های خالی در فرم نوبت ---------------- */
	var $doctor = $('.sdb-doctor-select');
	var $date = $('.sdb-date-input');
	var $time = $('.sdb-time-select');
	var currentExclude = 0;

	// id نوبت برای حالت ویرایش (در فرم hidden apt_id).
	var $aptId = $('input[name="apt_id"]');
	if ($aptId.length) {
		currentExclude = parseInt($aptId.val(), 10) || 0;
	}

	function fetchSlots() {
		var doc = $doctor.val();
		var dt = $date.val();
		if (!doc || !dt || !window.sdbAdmin) {
			return;
		}
		$time.prop('disabled', true).html('<option>در حال بارگذاری…</option>');
		$.post(window.sdbAdmin.ajax, {
			action: 'sdb_get_slots',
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
		var includeVisit = $('#sdb_include_visit').is(':checked');
		if (includeVisit) {
			total += parseFloat($('.sdb-visit-row').data('visit')) || 0;
		}
		$('#sdb-custom-services tbody .sdb-svc-line').each(function () {
			var price = parseFloat($(this).data('price')) || 0;
			var qty = parseInt($(this).find('.sdb-svc-qty').val(), 10) || 1;
			total += price * qty;
		});
		$('#sdb-total').text(total + ' تومان');
		return total;
	}

	$(document).on('change', '#sdb_include_visit, .sdb-svc-check, .sdb-svc-qty', function () {
		// به‌روزرسانی مبلغ هر ردیف
		$('.sdb-svc-line').each(function () {
			var price = parseFloat($(this).data('price')) || 0;
			var on = $(this).find('.sdb-svc-check').is(':checked');
			var qty = parseInt($(this).find('.sdb-svc-qty').val(), 10) || 1;
			$(this).find('.sdb-row-total').text((on ? price * qty : price));
		});
		recalcTotal();
	});

	recalcTotal();

	/* ---------------- خدمت سفارشی در تسویه ---------------- */
	$(document).on('click', '#sdb-add-custom', function () {
		var table = $('#sdb-custom-services');
		if (table.is(':hidden')) {
			table.show();
		}
		var row = $(
			'<tr class="sdb-svc-line" data-price="0">' +
				'<td><input type="text" name="custom_name[]" class="regular-text" placeholder="نام خدمت"></td>' +
				'<td><input type="number" name="custom_price[]" class="sdb-custom-price small-text" min="0" step="1000" value="0"></td>' +
				'<td><input type="number" name="custom_qty[]" class="sdb-svc-qty small-text" min="1" value="1"></td>' +
				'<td class="sdb-row-total" dir="ltr">0</td>' +
				'<td><button type="button" class="button-link sdb-custom-remove" style="color:#b32d2e">✕</button></td>' +
			'</tr>'
		);
		table.find('tbody').append(row);
		recalcTotal();
	});

	$(document).on('change input', '#sdb-custom-services .sdb-custom-price, #sdb-custom-services .sdb-svc-qty', function () {
		var tr = $(this).closest('.sdb-svc-line');
		var price = parseFloat(tr.find('.sdb-custom-price').val()) || 0;
		var qty = parseInt(tr.find('.sdb-svc-qty').val(), 10) || 1;
		tr.data('price', price);
		tr.find('.sdb-row-total').text(price * qty);
		recalcTotal();
	});

	$(document).on('click', '.sdb-custom-remove', function () {
		$(this).closest('.sdb-svc-line').remove();
		recalcTotal();
	});

})(jQuery);
