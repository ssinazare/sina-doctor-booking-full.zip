<?php
/**
 * کمکی‌های عمومی: تقویم جلالی، اعداد فارسی، تنظیمات، ساعات کاری.
 *
 * الگوریتم تبدیل تقویم: Borkowski (1996) — هم‌ساز با jalaali-js v2.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NY_U
 */
class NY_U {

	/**
	 * سال‌های آغازین چرخه‌های ۳۳ ساله (Borkowski).
	 *
	 * @var int[]
	 */
	const BREAKS = array( -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178 );

	/**
	 * تقسیم صحیح با برش به سمت صفر (هم‌ارز ~~(a/b) در جاوااسکریپت).
	 *
	 * @param int $a عدد.
	 * @param int $b مخرج.
	 * @return int
	 */
	public static function div( $a, $b ) {
		return intdiv( (int) $a, (int) $b );
	}

	/**
	 * بقیه‌ی باقی‌مانده همیشه مثبت (برای b>0).
	 *
	 * @param int $a عدد.
	 * @param int $b مخرج.
	 * @return int
	 */
	public static function mod( $a, $b ) {
		$a = (int) $a;
		$b = (int) $b;
		return $a - self::div( $a, $b ) * $b;
	}

	/**
	 * تاریخ میلادی ← شماره‌ی روز ژولین.
	 *
	 * @param int $gy سال.
	 * @param int $gm ماه.
	 * @param int $gd روز.
	 * @return int
	 */
	public static function g2d( $gy, $gm, $gd ) {
		$d = self::div( ( $gy + self::div( $gm - 8, 6 ) + 100100 ) * 1461, 4 )
			+ self::div( 153 * self::mod( $gm + 9, 12 ) + 2, 5 )
			+ $gd
			- 34840408;
		$d = $d - self::div( self::div( $gy + 100100 + self::div( $gm - 8, 6 ), 100 ) * 3, 4 ) + 752;
		return $d;
	}

	/**
	 * شماره‌ی روز ژولین ← تاریخ میلادی.
	 *
	 * @param int $jdn شماره روز.
	 * @return array {gy, gm, gd}
	 */
	public static function d2g( $jdn ) {
		$j = 4 * $jdn + 139361631;
		$j = $j + self::div( self::div( 4 * $jdn + 183187720, 146097 ) * 3, 4 ) * 4 - 3908;
		$i = self::div( self::mod( $j, 1461 ), 4 ) * 5 + 308;
		$gd = self::div( self::mod( $i, 153 ), 5 ) + 1;
		$gm = self::mod( self::div( $i, 153 ), 12 ) + 1;
		$gy = self::div( $j, 1461 ) - 100100 + self::div( 8 - $gm, 6 );
		return array(
			'gy' => $gy,
			'gm' => $gm,
			'gd' => $gd,
		);
	}

	/**
	 * هسته‌ی محاسبه‌ی چرخه‌ی سال جلالی (Borkowski).
	 *
	 * @param int $jy سال جلالی.
	 * @return array {gy, march, jump, n}
	 */
	public static function jal_cal_core( $jy ) {
		$jy  = (int) $jy;
		$gy  = $jy + 621;
		$leap_j = -14;
		$breaks = self::BREAKS;
		$jp   = $breaks[0];
		$jump = 0;

		for ( $i = 1; $i < count( $breaks ); $i++ ) {
			$jm   = $breaks[ $i ];
			$jump = $jm - $jp;
			if ( $jy < $jm ) {
				break;
			}
			$leap_j = $leap_j + self::div( $jump, 33 ) * 8 + self::div( self::mod( $jump, 33 ), 4 );
			$jp     = $jm;
		}

		$n      = $jy - $jp;
		$leap_j = $leap_j + self::div( $n, 33 ) * 8 + self::div( self::mod( $n, 33 ) + 3, 4 );
		if ( self::mod( $jump, 33 ) === 4 && $jump - $n === 4 ) {
			$leap_j += 1;
		}

		$leap_g = self::div( $gy, 4 ) - self::div( ( self::div( $gy, 100 ) + 1 ) * 3, 4 ) - 150;
		$march  = 20 + $leap_j - $leap_g;

		return array(
			'gy'    => $gy,
			'march' => $march,
			'jump'  => $jump,
			'n'     => $n,
		);
	}

	/**
	 * شمارش سال‌های کبیسه‌ی از چرخه.
	 *
	 * @param int $jump طول چرخه.
	 * @param int $n    محل سال در چرخه.
	 * @return int 0 یعنی خودِ سال، کبیسه است.
	 */
	public static function leap_from_cycle( $jump, $n ) {
		$adjusted = $n;
		if ( $jump - $n < 6 ) {
			$adjusted = $n - $jump + self::div( $jump + 4, 33 ) * 33;
		}
		$leap = self::mod( self::mod( $adjusted + 1, 33 ) - 1, 4 );
		if ( $leap === -1 ) {
			$leap = 4;
		}
		return $leap;
	}

	/**
	 * محاسبه‌ی چرخه‌ی سال جلالی.
	 *
	 * @param int $jy سال جلالی.
	 * @return array {leap, gy, march}
	 */
	public static function jal_cal( $jy ) {
		$core = self::jal_cal_core( $jy );
		return array(
			'leap'  => self::leap_from_cycle( $core['jump'], $core['n'] ),
			'gy'    => $core['gy'],
			'march' => $core['march'],
		);
	}

	/**
	 * تاریخ جلالی ← شماره‌ی روز ژولین.
	 *
	 * @param int $jy سال.
	 * @param int $jm ماه.
	 * @param int $jd روز.
	 * @return int
	 */
	public static function j2d( $jy, $jm, $jd ) {
		$core  = self::jal_cal_core( $jy );
		$base  = self::g2d( $core['gy'], 3, $core['march'] );
		return $base + ( $jm - 1 ) * 31 - self::div( $jm, 7 ) * ( $jm - 7 ) + $jd - 1;
	}

	/**
	 * شماره‌ی روز ژولین ← تاریخ جلالی.
	 *
	 * @param int $jdn شماره روز.
	 * @return array {jy, jm, jd}
	 */
	public static function d2j( $jdn ) {
		$gy   = self::d2g( $jdn );
		$jy   = min( $gy['gy'] - 621, 3177 );
		$core = self::jal_cal( $jy );
		$jdn1f = self::g2d( $core['gy'], 3, $core['march'] );
		$k      = $jdn - $jdn1f;

		if ( $k >= 0 ) {
			if ( $k <= 185 ) {
				return array(
					'jy' => $jy,
					'jm' => 1 + self::div( $k, 31 ),
					'jd' => self::mod( $k, 31 ) + 1,
				);
			}
			$k -= 186;
		} else {
			$jy -= 1;
			$k  += 179;
			if ( 1 === (int) $core['leap'] ) {
				$k += 1;
			}
		}

		return array(
			'jy' => $jy,
			'jm' => 7 + self::div( $k, 30 ),
			'jd' => self::mod( $k, 30 ) + 1,
		);
	}

	/**
	 * تبدیل تاریخ میلادی به جلالی.
	 *
	 * @param int $gy سال میلادی.
	 * @param int $gm ماه.
	 * @param int $gd روز.
	 * @return array {jy, jm, jd}
	 */
	public static function to_jalali( $gy, $gm, $gd ) {
		return self::d2j( self::g2d( (int) $gy, (int) $gm, (int) $gd ) );
	}

	/**
	 * آیا سال جلالی کبیسه است؟
	 *
	 * @param int $jy سال.
	 * @return bool
	 */
	public static function is_leap_jalali( $jy ) {
		return self::jal_cal( (int) $jy )['leap'] === 0;
	}

	/**
	 * تعداد روزهای ماه جلالی.
	 *
	 * @param int $jy سال.
	 * @param int $jm ماه.
	 * @return int
	 */
	public static function jalali_month_length( $jy, $jm ) {
		if ( $jm <= 6 ) {
			return 31;
		}
		if ( $jm <= 11 ) {
			return 30;
		}
		return self::is_leap_jalali( $jy ) ? 30 : 29;
	}

	/**
	 * نام ماه‌های جلالی.
	 *
	 * @param int $jm شماره ماه (1..12).
	 * @return string
	 */
	public static function jalali_month_name( $jm ) {
		$names = array(
			1  => __( 'فروردین', 'nobat-yar' ),
			2  => __( 'اردیبهشت', 'nobat-yar' ),
			3  => __( 'خرداد', 'nobat-yar' ),
			4  => __( 'تیر', 'nobat-yar' ),
			5  => __( 'مرداد', 'nobat-yar' ),
			6  => __( 'شهریور', 'nobat-yar' ),
			7  => __( 'مهر', 'nobat-yar' ),
			8  => __( 'آبان', 'nobat-yar' ),
			9  => __( 'آذر', 'nobat-yar' ),
			10 => __( 'دی', 'nobat-yar' ),
			11 => __( 'بهمن', 'nobat-yar' ),
			12 => __( 'اسفند', 'nobat-yar' ),
		);
		return isset( $names[ (int) $jm ] ) ? $names[ (int) $jm ] : '';
	}

	/**
	 * نام روز هفته از شماره‌ی date('w').
	 *
	 * @param int $w 0=یکشنبه ... 6=شنبه.
	 * @return string
	 */
	public static function weekday_name( $w ) {
		$names = array(
			0 => __( 'یکشنبه', 'nobat-yar' ),
			1 => __( 'دوشنبه', 'nobat-yar' ),
			2 => __( 'سه‌شنبه', 'nobat-yar' ),
			3 => __( 'چهارشنبه', 'nobat-yar' ),
			4 => __( 'پنجشنبه', 'nobat-yar' ),
			5 => __( 'جمعه', 'nobat-yar' ),
			6 => __( 'شنبه', 'nobat-yar' ),
		);
		return isset( $names[ (int) $w ] ) ? $names[ (int) $w ] : '';
	}

	/**
	 * لیست روزهای هفته برای فرم (ترتیب: شنبه تا جمعه).
	 *
	 * @return array شماره => نام
	 */
	public static function weekday_list() {
		$w = self::weekday_name( 0 ); // جلوگیری از ترجمه‌ی زودهنگام.
		return array(
			6 => __( 'شنبه', 'nobat-yar' ),
			1 => __( 'یکشنبه', 'nobat-yar' ),
			2 => __( 'دوشنبه', 'nobat-yar' ),
			3 => __( 'سه‌شنبه', 'nobat-yar' ),
			4 => __( 'چهارشنبه', 'nobat-yar' ),
			5 => __( 'پنجشنبه', 'nobat-yar' ),
			0 => __( 'جمعه', 'nobat-yar' ),
		);
	}

	/**
	 * اعداد انگلیسی را به فارسی تبدیل می‌کند.
	 *
	 * @param mixed $value مقدار.
	 * @return string
	 */
	public static function fa_num( $value ) {
		$map = array(
			'0' => '۰',
			'1' => '۱',
			'2' => '۲',
			'3' => '۳',
			'4' => '۴',
			'5' => '۵',
			'6' => '۶',
			'7' => '۷',
			'8' => '۸',
			'9' => '۹',
		);
		return str_replace( array_keys( $map ), array_values( $map ), (string) $value );
	}

	/**
	 * قالب‌بندی مبلغ با اعداد فارسی و جداکننده‌ی هزارگان.
	 *
	 * @param int|float $amount مبلغ.
	 * @return string
	 */
	public static function fa_price( $amount ) {
		return self::fa_num( number_format_i18n( (float) $amount ) );
	}

	/**
	 * تاریخ میلادی (Y-m-d) به رشته‌ی جلالی: «۷ شهریور ۱۴۰۵».
	 *
	 * @param string $ymd تاریخ میلادی.
	 * @param bool   $with_weekday با نام روز هفته.
	 * @return string
	 */
	public static function fa_date( $ymd, $with_weekday = false ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $ymd, $m ) ) {
			return (string) $ymd;
		}
		$j = self::to_jalali( (int) $m[1], (int) $m[2], (int) $m[3] );
		$out = sprintf(
			'%s %s %s',
			self::fa_num( $j['jd'] ),
			self::jalali_month_name( $j['jm'] ),
			self::fa_num( $j['jy'] )
		);
		if ( $with_weekday ) {
			$ts  = strtotime( $ymd . ' 12:00:00' );
			$day = date_i18n( 'w', $ts );
			return self::weekday_name( (int) $day ) . '، ' . $out;
		}
		return $out;
	}

	/**
	 * تاریخ کوتاه جلالی: «۱۴۰۵/۰۶/۰۷».
	 *
	 * @param string $ymd تاریخ میلادی.
	 * @return string
	 */
	public static function fa_date_short( $ymd ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $ymd, $m ) ) {
			return (string) $ymd;
		}
		$j     = self::to_jalali( (int) $m[1], (int) $m[2], (int) $m[3] );
		$short = sprintf( '%d/%02d/%02d', $j['jy'], $j['jm'], $j['jd'] );
		return self::fa_num( $short );
	}

	/**
	 * ساعت (H:i) با اعداد فارسی.
	 *
	 * @param string $time ساعت.
	 * @return string
	 */
	public static function fa_time( $time ) {
		return self::fa_num( substr( (string) $time, 0, 5 ) );
	}

	/**
	 * تنظیمات افزونه با مقادیر پیش‌فرض.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = ny_default_settings();
		$opts     = get_option( 'ny_settings', array() );
		if ( ! is_array( $opts ) ) {
			$opts = array();
		}
		return wp_parse_args( $opts, $defaults );
	}

	/**
	 * لیست اطلاعیه‌ها.
	 *
	 * @return array
	 */
	public static function announcements() {
		$list = get_option( 'ny_announcements', array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * اطلاعیه‌های نمایشی برای یک پزشک (صفر = همه).
	 *
	 * @param int $doctor_id شناسه پزشک (0 = فقط سراسری).
	 * @return array
	 */
	public static function announcements_for( $doctor_id ) {
		$out   = array();
		$list  = self::announcements();
		foreach ( $list as $a ) {
			if ( (int) $a['doctor_id'] === (int) $doctor_id || (int) $a['doctor_id'] === 0 ) {
				$out[] = $a;
			}
		}
		return $out;
	}

	/**
	 * آیا یک ساعت خاص با اطلاعیه مسدود شده است؟
	 *
	 * @param int    $doctor_id شناسه پزشک.
	 * @param string $date      Y-m-d.
	 * @param string $time      H:i.
	 * @return array|null خودِ اطلاعیه در صورت مسدود بودن.
	 */
	public static function slot_block( $doctor_id, $date, $time ) {
		foreach ( self::announcements() as $a ) {
			if ( (int) $a['doctor_id'] === (int) $doctor_id
				&& ! empty( $a['date'] ) && $a['date'] === $date
				&& ! empty( $a['time'] ) && $a['time'] === $time
			) {
				return $a;
			}
		}
		return null;
	}

	/**
	 * آیا امروز (بر اساس سایت) یک نوبت خاص گذشته است؟
	 *
	 * @param string $date Y-m-d.
	 * @param string $time H:i.
	 * @return bool
	 */
	public static function is_past( $date, $time ) {
		$ts   = strtotime( $date . ' ' . $time . ':00' );
		return $ts !== false && $ts < current_time( 'timestamp' );
	}

	/**
	 * تحلیل رشته‌ی ساعات کاری: «09:00-12:00, 15:00-18:00».
	 *
	 * @param string $hours رشته ساعات.
	 * @return array آرایه‌ای از array('start'=>'H:i','end'=>'H:i')
	 */
	public static function parse_hours( $hours ) {
		$out = array();
		if ( empty( $hours ) ) {
			return $out;
		}
		$parts = preg_split( '/\s*[,;\n]\s*/', (string) $hours );
		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( '' === $part ) {
				continue;
			}
			if ( preg_match( '/^(\d{1,2}):(\d{2})\s*[-–to ]+\s*(\d{1,2}):(\d{2})$/', $part, $m ) ) {
				$start = sprintf( '%02d:%s', (int) $m[1], $m[2] );
				$end   = sprintf( '%02d:%s', (int) $m[3], $m[4] );
				if ( $start < $end ) {
					$out[] = array(
						'start' => $start,
						'end'   => $end,
					);
				}
			}
		}
		return $out;
	}

	/**
	 * تولید ساعت‌های نوبت از بازه‌ها و مدت.
	 *
	 * @param string $hours    رشته ساعات.
	 * @param int    $duration مدت هر نوبت (دقیقه).
	 * @return array ساعت‌های شروع (H:i).
	 */
	public static function slots_from_hours( $hours, $duration ) {
		$duration = max( 5, (int) $duration );
		$slots    = array();
		foreach ( self::parse_hours( $hours ) as $range ) {
			$start_ts = strtotime( '2000-01-01 ' . $range['start'] );
			$end_ts   = strtotime( '2000-01-01 ' . $range['end'] );
			for ( $t = $start_ts; $t + $duration * 60 <= $end_ts; $t += $duration * 60 ) {
				$slots[] = date( 'H:i', $t );
			}
		}
		return array_values( array_unique( $slots ) );
	}

	/**
	 * لینک جریان رزرو روی صفحه‌ی فعلی.
	 *
	 * @param array $args پارامترهای query.
	 * @return string
	 */
	public static function flow_url( $args = array() ) {
		if ( is_singular() && function_exists( 'get_permalink' ) ) {
			$base = get_permalink( get_the_ID() );
		} else {
			global $wp;
			$base = home_url( isset( $wp->request ) ? trailingslashit( $wp->request ) : '/' );
		}
		return add_query_arg( array_map( 'strval', $args ), $base );
	}

	/**
	 * وضعیت‌های نوبت.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'pending'   => __( 'در انتظار پرداخت', 'nobat-yar' ),
			'confirmed' => __( 'تأیید شده', 'nobat-yar' ),
			'completed' => __( 'انجام شده', 'nobat-yar' ),
			'cancelled' => __( 'لغو شده', 'nobat-yar' ),
		);
	}

	/**
	 * برچسب فارسی وضعیت.
	 *
	 * @param string $status وضعیت.
	 * @return string
	 */
	public static function status_label( $status ) {
		$s = self::statuses();
		return isset( $s[ $status ] ) ? $s[ $status ] : $status;
	}

	/**
	 * نام کامل کاربر.
	 *
	 * @param int $user_id شناسه کاربر.
	 * @return string
	 */
	public static function user_full_name( $user_id ) {
		$u = get_user_by( 'id', (int) $user_id );
		if ( ! $u ) {
			return '';
		}
		$name = trim( $u->first_name . ' ' . $u->last_name );
		return $name !== '' ? $name : $u->display_name;
	}

	/**
	 * پیام‌های GET (نمایش در فرم).
	 *
	 * @return array (type, msg) یا خالی.
	 */
	public static function get_flash() {
		if ( ! isset( $_GET['ny_msg'] ) ) {
			return array( 'ok', '' );
		}
		$type = in_array( sanitize_key( $_GET['ny_msg'] ), array( 'ok', 'error', 'info' ), true ) ? sanitize_key( $_GET['ny_msg'] ) : 'info';
		$msg  = isset( $_GET['ny_msg_text'] ) ? sanitize_text_field( wp_unslash( $_GET['ny_msg_text'] ) ) : '';
		return array( $type, $msg );
	}

	/**
	 * افزودن پیام به یک URL برای flash.
	 *
	 * @param string $url آدرس.
	 * @param string $type ok|error|info.
	 * @param string $msg  متن.
	 * @return string
	 */
	public static function url_with_msg( $url, $type, $msg ) {
		return add_query_arg(
			array(
				'ny_msg'      => $type,
				'ny_msg_text' => $msg,
			),
			$url
		);
	}
}
