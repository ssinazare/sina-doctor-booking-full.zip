<?php
/**
 * موتور تولید روزها و ساعت‌های قابل رزرو.
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس مدیریت اسلات‌ها.
 */
class SDB_Slots {

	/**
	 * برنامه‌ی فعال یک پزشک بر اساس روز هفته.
	 *
	 * @param int $doctor_id شناسه پزشک.
	 * @param int $weekday   روز هفته (۰ = یکشنبه).
	 * @return array
	 */
	public static function get_schedule( $doctor_id, $weekday ) {
		global $wpdb;
		$table = SDB_DB::table( 'schedules' );
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE doctor_id = %d AND weekday = %d AND active = 1 ORDER BY start_time ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $doctor_id,
				(int) $weekday
			)
		);
	}

	/**
	 * آیا روز مشخص برای پزشک مسدود (تعطیل) است؟
	 *
	 * @param int    $doctor_id شناسه پزشک.
	 * @param string $ymd       تاریخ میلادی.
	 * @return string|false دلیل یا false.
	 */
	public static function blocked_reason( $doctor_id, $ymd ) {
		global $wpdb;
		$table  = SDB_DB::table( 'blocked_days' );
		$reason = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT reason FROM {$table} WHERE doctor_id = %d AND day = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $doctor_id,
				$ymd
			)
		);
		return null !== $reason ? $reason : false;
	}

	/**
	 * لیست روزهای قابل رزرو برای چند روز آینده.
	 *
	 * @param int      $doctor_id شناسه پزشک.
	 * @param int|null $horizon   تعداد روزها (پیش‌فرض از تنظیمات).
	 * @return array
	 */
	public static function get_days( $doctor_id, $horizon = null ) {
		global $wpdb;
		$doctor_id = (int) $doctor_id;
		if ( null === $horizon ) {
			$horizon = max( 1, min( 60, (int) sdb_setting( 'booking_horizon_days', 14 ) ) );
		}

		$table_s  = SDB_DB::table( 'schedules' );
		$table_b  = SDB_DB::table( 'blocked_days' );
		$table_a  = SDB_DB::table( 'appointments' );
		$today    = sdb_today();
		$last_day = wp_date( 'Y-m-d', strtotime( $today . ' +' . ( $horizon - 1 ) . ' days' ) );
		$now_his  = current_time( 'H:i:s' );

		// برنامه‌ی هفتگی.
		$schedules = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table_s} WHERE doctor_id = %d AND active = 1", $doctor_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_day    = array();
		foreach ( (array) $schedules as $row ) {
			$by_day[ (int) $row->weekday ][] = $row;
		}

		// روزهای مسدود.
		$blocked_rows = $wpdb->get_results( $wpdb->prepare( "SELECT day, reason FROM {$table_b} WHERE doctor_id = %d AND day >= %s AND day <= %s", $doctor_id, $today, $last_day ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$blocked      = array();
		foreach ( (array) $blocked_rows as $row ) {
			$blocked[ $row->day ] = $row->reason;
		}

		// تعداد نوبت‌های گرفته‌شده در هر روز.
		$stale = gmdate( 'Y-m-d H:i:s', time() - ( max( 5, (int) sdb_setting( 'pending_ttl', 30 ) ) * 60 ) );
		$taken = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT appt_date, start_time, COUNT(*) AS c FROM {$table_a}
				WHERE doctor_id = %d AND appt_date >= %s AND appt_date <= %s
				AND status IN ('pending','booked','visited')
				AND NOT (status = 'pending' AND created_at < %s)
				GROUP BY appt_date, start_time", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$doctor_id,
				$today,
				$last_day,
				$stale
			)
		);
		$taken_map = array();
		foreach ( (array) $taken as $row ) {
			$taken_map[ $row->appt_date . ' ' . substr( $row->start_time, 0, 5 ) ] = (int) $row->c;
		}

		$days = array();
		for ( $i = 0; $i < $horizon; $i++ ) {
			$ymd = wp_date( 'Y-m-d', strtotime( $today . ' +' . $i . ' days' ) );
			$w   = (int) wp_date( 'w', strtotime( $ymd . ' 12:00:00' ) );
			$day = array(
				'date'       => $ymd,
				'fa'         => sdb_fa_date( $ymd, false ),
				'fa_full'    => sdb_fa_date( $ymd, true ),
				'weekday'    => SDB_Persian_Date::weekday_name( $ymd ),
				'is_today'   => ( $ymd === $today ),
				'blocked'    => false,
				'reason'     => '',
				'has_slots'  => false,
				'free_slots' => 0,
			);

			if ( isset( $blocked[ $ymd ] ) ) {
				$day['blocked'] = true;
				$day['reason']  = $blocked[ $ymd ];
				$days[]         = $day;
				continue;
			}

			if ( empty( $by_day[ $w ] ) ) {
				$days[] = $day;
				continue;
			}

			$total = 0;
			$free  = 0;
			foreach ( $by_day[ $w ] as $sch ) {
				$slots = self::build_slots( $sch->start_time, $sch->end_time, (int) $sch->slot_length );
				foreach ( $slots as $slot ) {
					if ( $ymd === $today && $slot['start'] <= $now_his ) {
						continue; // ساعت گذشته است.
					}
					$total++;
					if ( ! isset( $taken_map[ $ymd . ' ' . substr( $slot['start'], 0, 5 ) ] ) ) {
						$free++;
					}
				}
			}
			$day['has_slots']  = $total > 0;
			$day['free_slots'] = $free;
			$days[]            = $day;
		}
		return $days;
	}

	/**
	 * تولید اسلات‌های زمانی بازه‌ی مشخص.
	 *
	 * @param string $start       شروع (H:i:s).
	 * @param string $end         پایان (H:i:s).
	 * @param int    $slot_length طول اسلات (دقیقه).
	 * @return array
	 */
	public static function build_slots( $start, $end, $slot_length ) {
		$slot_length = max( 5, (int) $slot_length );
		$slots       = array();
		$start_ts    = strtotime( wp_date( 'Y-m-d' ) . ' ' . $start );
		$end_ts      = strtotime( wp_date( 'Y-m-d' ) . ' ' . $end );
		$cursor      = $start_ts;
		while ( ( $cursor + $slot_length * 60 ) <= $end_ts ) {
			$slots[] = array(
				'start' => wp_date( 'H:i:s', $cursor ),
				'end'   => wp_date( 'H:i:s', $cursor + $slot_length * 60 ),
			);
			$cursor += $slot_length * 60;
		}
		return $slots;
	}

	/**
	 * اسلات‌های یک روز برای پزشک با وضعیت خالی/پر.
	 *
	 * @param int    $doctor_id شناسه پزشک.
	 * @param string $ymd       تاریخ میلادی.
	 * @return array
	 */
	public static function get_slots( $doctor_id, $ymd ) {
		global $wpdb;
		$doctor_id = (int) $doctor_id;
		$ymd       = sanitize_text_field( $ymd );
		$today     = sdb_today();

		$out = array(
			'date'    => $ymd,
			'fa'      => sdb_fa_date( $ymd, true ),
			'blocked' => false,
			'reason'  => '',
			'slots'   => array(),
		);
		if ( $ymd < $today ) {
			return $out;
		}

		$reason = self::blocked_reason( $doctor_id, $ymd );
		if ( false !== $reason ) {
			$out['blocked'] = true;
			$out['reason']  = $reason;
			return $out;
		}

		$w         = (int) wp_date( 'w', strtotime( $ymd . ' 12:00:00' ) );
		$schedules = self::get_schedule( $doctor_id, $w );
		if ( ! $schedules ) {
			return $out;
		}

		// نوبت‌های گرفته‌شده.
		$table_a = SDB_DB::table( 'appointments' );
		$stale   = gmdate( 'Y-m-d H:i:s', time() - ( max( 5, (int) sdb_setting( 'pending_ttl', 30 ) ) * 60 ) );
		$taken   = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT start_time FROM {$table_a}
				WHERE doctor_id = %d AND appt_date = %s
				AND status IN ('pending','booked','visited')
				AND NOT (status = 'pending' AND created_at < %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$doctor_id,
				$ymd,
				$stale
			)
		);
		$taken_map = array();
		foreach ( (array) $taken as $time ) {
			$taken_map[ substr( $time, 0, 5 ) ] = true;
		}

		$now_his = current_time( 'H:i:s' );
		foreach ( $schedules as $sch ) {
			$slots = self::build_slots( $sch->start_time, $sch->end_time, (int) $sch->slot_length );
			foreach ( $slots as $slot ) {
				$past = ( $ymd === $today && $slot['start'] <= $now_his );
				$key  = substr( $slot['start'], 0, 5 );
				$out['slots'][] = array(
					'start'     => $slot['start'],
					'end'       => $slot['end'],
					'fa_start'  => sdb_fa_time( $slot['start'] ),
					'fa_end'    => sdb_fa_time( $slot['end'] ),
					'available' => ! $past && ! isset( $taken_map[ $key ] ),
				);
			}
		}
		return $out;
	}

	/**
	 * اسلات‌ها برای پنل مدیریت (بدون محدودیت گذشته/روز مسدود — برای ثبت و ویرایش اداری).
	 *
	 * @param int    $doctor_id شناسه پزشک.
	 * @param string $ymd       تاریخ میلادی.
	 * @return array
	 */
	public static function get_slots_manager( $doctor_id, $ymd ) {
		global $wpdb;
		$doctor_id = (int) $doctor_id;
		$w         = (int) wp_date( 'w', strtotime( $ymd . ' 12:00:00' ) );
		$schedules = self::get_schedule( $doctor_id, $w );

		$out = array(
			'date'    => $ymd,
			'fa'      => sdb_fa_date( $ymd, true ),
			'blocked' => false,
			'reason'  => '',
			'slots'   => array(),
		);
		$reason = self::blocked_reason( $doctor_id, $ymd );
		if ( false !== $reason ) {
			$out['blocked'] = true;
			$out['reason']  = $reason;
		}
		if ( ! $schedules ) {
			return $out;
		}

		$table_a = SDB_DB::table( 'appointments' );
		$taken   = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT start_time FROM {$table_a} WHERE doctor_id = %d AND appt_date = %s AND status IN ('pending','booked','visited')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$doctor_id,
				$ymd
			)
		);
		$taken_map = array();
		foreach ( (array) $taken as $time ) {
			$taken_map[ substr( $time, 0, 5 ) ] = true;
		}

		foreach ( $schedules as $sch ) {
			$slots = self::build_slots( $sch->start_time, $sch->end_time, (int) $sch->slot_length );
			foreach ( $slots as $slot ) {
				$key            = substr( $slot['start'], 0, 5 );
				$out['slots'][] = array(
					'start'     => $slot['start'],
					'end'       => $slot['end'],
					'fa_start'  => sdb_fa_time( $slot['start'] ),
					'fa_end'    => sdb_fa_time( $slot['end'] ),
					'available' => ! isset( $taken_map[ $key ] ),
				);
			}
		}
		return $out;
	}

	/**
	 * یافتن اسلات برای مدیریت (روزهای گذشته/مسدود هم مجاز).
	 *
	 * @param int    $doctor_id شناسه پزشک.
	 * @param string $ymd       تاریخ.
	 * @param string $start     ساعت شروع.
	 * @param int    $ignore_id نوبتی که نباید لحاظ شود.
	 * @return array|false
	 */
	public static function find_slot_manager( $doctor_id, $ymd, $start, $ignore_id = 0 ) {
		$data  = self::get_slots_manager( $doctor_id, $ymd );
		$start = strlen( $start ) === 5 ? $start . ':00' : $start;
		foreach ( $data['slots'] as $slot ) {
			if ( $slot['start'] === $start ) {
				if ( $ignore_id ) {
					global $wpdb;
					$table_a = SDB_DB::table( 'appointments' );
					$row     = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT id FROM {$table_a} WHERE doctor_id = %d AND appt_date = %s AND start_time = %s AND status IN ('pending','booked','visited')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							(int) $doctor_id,
							$ymd,
							$start
						)
					);
					if ( $row && (int) $row->id !== (int) $ignore_id ) {
						$slot['available'] = false;
					} elseif ( $row ) {
						$slot['available'] = true;
					}
				}
				return $slot;
			}
		}
		return false;
	}

	/**
	 * بررسی آزادی یک اسلات مشخص.
	 *
	 * @param int    $doctor_id شناسه پزشک.
	 * @param string $ymd       تاریخ.
	 * @param string $start     ساعت شروع (H:i:s یا H:i).
	 * @param int    $ignore_id نوبتی که نباید لحاظ شود (برای ویرایش).
	 * @return array|false اسلات یا false.
	 */
	public static function find_slot( $doctor_id, $ymd, $start, $ignore_id = 0 ) {
		$data  = self::get_slots( $doctor_id, $ymd );
		$start = strlen( $start ) === 5 ? $start . ':00' : $start;
		foreach ( $data['slots'] as $slot ) {
			if ( $slot['start'] === $start ) {
				if ( $ignore_id ) {
					global $wpdb;
					$table_a = SDB_DB::table( 'appointments' );
					$row     = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT id, status FROM {$table_a} WHERE doctor_id = %d AND appt_date = %s AND start_time = %s AND status IN ('pending','booked','visited')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							(int) $doctor_id,
							$ymd,
							$start
						)
					);
					if ( $row && (int) $row->id !== (int) $ignore_id ) {
						$slot['available'] = false;
					} elseif ( $row ) {
						$slot['available'] = true;
					}
				}
				return $slot;
			}
		}
		return false;
	}
}
