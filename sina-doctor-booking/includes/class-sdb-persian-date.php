<?php
/**
 * تبدیل تاریخ میلادی به شمسی (جلالی) و بالعکس.
 * پیاده‌سازی استاندارد الگوریتم jdf (خورشیدی).
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس تاریخ شمسی.
 */
class SDB_Persian_Date {

	/**
	 * نام ماه‌های شمسی.
	 *
	 * @var array
	 */
	public static $months = array(
		1  => 'فروردین',
		2  => 'اردیبهشت',
		3  => 'خرداد',
		4  => 'تیر',
		5  => 'مرداد',
		6  => 'شهریور',
		7  => 'مهر',
		8  => 'آبان',
		9  => 'آذر',
		10 => 'دی',
		11 => 'بهمن',
		12 => 'اسفند',
	);

	/**
	 * نام روزهای هفته (ایندکس بر اساس date('w') — صفر = یکشنبه).
	 *
	 * @var array
	 */
	public static $weekdays = array(
		0 => 'یکشنبه',
		1 => 'دوشنبه',
		2 => 'سه‌شنبه',
		3 => 'چهارشنبه',
		4 => 'پنجشنبه',
		5 => 'جمعه',
		6 => 'شنبه',
	);

	/**
	 * میلادی به جلالی.
	 *
	 * @param int $gy سال میلادی.
	 * @param int $gm ماه میلادی.
	 * @param int $gd روز میلادی.
	 * @return array [jy, jm, jd]
	 */
	public static function to_jalali( $gy, $gm, $gd ) {
		$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
		$gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
		$days  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];
		$jy    = -1595 + 33 * intdiv( $days, 12053 );
		$days %= 12053;
		$jy   += 4 * intdiv( $days, 1461 );
		$days %= 1461;
		if ( $days > 365 ) {
			$jy  += intdiv( $days - 1, 365 );
			$days = ( $days - 1 ) % 365;
		}
		if ( $days < 186 ) {
			$jm = 1 + intdiv( $days, 31 );
			$jd = 1 + ( $days % 31 );
		} else {
			$jm = 7 + intdiv( $days - 186, 30 );
			$jd = 1 + ( ( $days - 186 ) % 30 );
		}
		return array( $jy, $jm, $jd );
	}

	/**
	 * جلالی به میلادی.
	 *
	 * @param int $jy سال شمسی.
	 * @param int $jm ماه شمسی.
	 * @param int $jd روز شمسی.
	 * @return array [gy, gm, gd]
	 */
	public static function to_gregorian( $jy, $jm, $jd ) {
		$jy  += 1595;
		$days = -355668 + ( 365 * $jy ) + ( intdiv( $jy, 33 ) * 8 ) + intdiv( ( $jy % 33 ) + 3, 4 ) + $jd + ( ( $jm < 7 ) ? ( $jm - 1 ) * 31 : ( ( $jm - 7 ) * 30 ) + 186 );
		$gy   = 400 * intdiv( $days, 146097 );
		$days %= 146097;
		if ( $days > 36524 ) {
			$gy  += 100 * intdiv( --$days, 36524 );
			$days %= 36524;
			if ( $days >= 365 ) {
				$days++;
			}
		}
		$gy  += 4 * intdiv( $days, 1461 );
		$days %= 1461;
		if ( $days > 365 ) {
			$gy  += intdiv( $days - 1, 365 );
			$days = ( $days - 1 ) % 365;
		}
		$gd    = $days + 1;
		$sal_a = array( 0, 31, ( ( $gy % 4 === 0 && $gy % 100 !== 0 ) || ( $gy % 400 === 0 ) ) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );
		for ( $gm = 0; $gm < 13 && $gd > $sal_a[ $gm ]; $gm++ ) {
			$gd -= $sal_a[ $gm ];
		}
		return array( $gy, $gm, $gd );
	}

	/**
	 * نام روز هفته‌ی یک تاریخ میلادی (Y-m-d).
	 *
	 * @param string $ymd تاریخ میلادی.
	 * @return string
	 */
	public static function weekday_name( $ymd ) {
		$w = (int) wp_date( 'w', strtotime( $ymd . ' 12:00:00' ) );
		return isset( self::$weekdays[ $w ] ) ? self::$weekdays[ $w ] : '';
	}

	/**
	 * قالب‌بندی شمسی یک تاریخ میلادی.
	 * مثالی: «شنبه ۱۴ شهریور ۱۴۰۵»
	 *
	 * @param string $ymd       تاریخ میلادی Y-m-d.
	 * @param bool   $with_year نمایش سال؟
	 * @return string
	 */
	public static function format( $ymd, $with_year = true ) {
		$parts = explode( '-', $ymd );
		if ( count( $parts ) !== 3 ) {
			return $ymd;
		}
		list( $jy, $jm, $jd ) = self::to_jalali( (int) $parts[0], (int) $parts[1], (int) $parts[2] );
		$out                  = sprintf( '%s %d %s', self::weekday_name( $ymd ), $jd, self::$months[ $jm ] );
		if ( $with_year ) {
			$out .= ' ' . $jy;
		}
		return $out;
	}
}
