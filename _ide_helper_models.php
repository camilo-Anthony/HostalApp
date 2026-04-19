<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * @property int $id
 * @property string $title
 * @property string $message
 * @property string $severity
 * @property string $module
 * @property string|null $alertable_type
 * @property int|null $alertable_id
 * @property string $status
 * @property int|null $attended_by
 * @property \Illuminate\Support\Carbon|null $attended_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent|null $alertable
 * @property-read \App\Models\User|null $attendedByUser
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert active()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert critical()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereAlertableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereAlertableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereAttendedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereAttendedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereMessage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereModule($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereSeverity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Alert whereTitle($value)
 */
	class Alert extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string $module
 * @property string|null $auditable_type
 * @property int|null $auditable_id
 * @property array<array-key, mixed>|null $old_values
 * @property array<array-key, mixed>|null $new_values
 * @property string|null $ip_address
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent|null $auditable
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog byAction(string $action)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog byModule(string $module)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog byUser(int $userId)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereAction($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereAuditableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereAuditableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereIpAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereModule($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereNewValues($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereOldValues($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereUserId($value)
 */
	class AuditLog extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property numeric $opening_amount
 * @property numeric|null $expected_amount
 * @property numeric|null $actual_amount
 * @property numeric|null $difference
 * @property \Illuminate\Support\Carbon $opened_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 * @property string $status
 * @property string|null $closing_notes
 * @property int $opened_by
 * @property int|null $closed_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $closedByUser
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Expense> $expenses
 * @property-read int|null $expenses_count
 * @property-read \App\Models\User $openedByUser
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Payment> $payments
 * @property-read int|null $payments_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister open()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereActualAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereClosedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereClosedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereClosingNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereDifference($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereExpectedAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereOpenedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereOpenedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereOpeningAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CashRegister whereUpdatedAt($value)
 */
	class CashRegister extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property numeric $amount
 * @property string $description
 * @property string $category
 * @property string $method
 * @property string|null $reference
 * @property string|null $notes
 * @property int|null $cash_register_id
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read \App\Models\CashRegister|null $cashRegister
 * @property-read \App\Models\User|null $creator
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereCashRegisterId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereReference($value)
 */
	class Expense extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $payable_type
 * @property int $payable_id
 * @property numeric $amount
 * @property string $method
 * @property string|null $reference
 * @property string|null $notes
 * @property int|null $cash_register_id
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read \App\Models\CashRegister|null $cashRegister
 * @property-read \App\Models\User|null $creator
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $payable
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereCashRegisterId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment wherePayableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment wherePayableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereReference($value)
 */
	class Payment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string|null $category
 * @property numeric $price
 * @property int|null $stock
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product active()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product wherePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereStock($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereUpdatedAt($value)
 */
	class Product extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $stay_id
 * @property string $type
 * @property string $series
 * @property int $number
 * @property string $client_name
 * @property string|null $client_document
 * @property string|null $client_address
 * @property numeric $total_amount
 * @property string $status
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $issued_at
 * @property string $sunat_estado
 * @property string|null $sunat_hash
 * @property string|null $sunat_pdf_url
 * @property string|null $sunat_xml_url
 * @property string|null $sunat_cdr_url
 * @property string|null $sunat_errors
 * @property string|null $pse_id
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\Stay|null $stay
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereClientAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereClientDocument($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereClientName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereIssuedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt wherePseId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereSeries($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereStayId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereSunatCdrUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereSunatErrors($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereSunatEstado($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereSunatHash($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereSunatPdfUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereSunatXmlUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Receipt whereType($value)
 */
	class Receipt extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $room_id
 * @property int|null $reservation_group_id
 * @property string $client_name
 * @property string|null $client_phone
 * @property string|null $client_dni
 * @property string $room_number_snapshot
 * @property \Illuminate\Support\Carbon $check_in_date
 * @property \Illuminate\Support\Carbon $check_out_date
 * @property numeric $price_per_night
 * @property numeric $total
 * @property string $status
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\ReservationGroup|null $group
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Payment> $payments
 * @property-read int|null $payments_count
 * @property-read \App\Models\Room|null $room
 * @property-read \App\Models\Stay|null $stay
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereCheckInDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereCheckOutDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereClientDni($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereClientName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereClientPhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation wherePricePerNight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereReservationGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereRoomId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereRoomNumberSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereTotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Reservation whereUpdatedAt($value)
 */
	class Reservation extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string|null $observations
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Reservation> $reservations
 * @property-read int|null $reservations_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationGroup newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationGroup newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationGroup query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationGroup whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationGroup whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationGroup whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationGroup whereObservations($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationGroup whereUpdatedAt($value)
 */
	class ReservationGroup extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $number
 * @property string $type
 * @property numeric $price_per_night
 * @property string $status
 * @property string $floor
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RoomMaintenance> $maintenances
 * @property-read int|null $maintenances_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Reservation> $reservations
 * @property-read int|null $reservations_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Stay> $stays
 * @property-read int|null $stays_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room available()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room occupied()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereFloor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room wherePricePerNight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereUpdatedAt($value)
 */
	class Room extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $room_id
 * @property \Illuminate\Support\Carbon $start_date
 * @property \Illuminate\Support\Carbon|null $end_date
 * @property string|null $reason
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\Room $room
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance whereEndDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance whereRoomId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance whereStartDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomMaintenance whereUpdatedAt($value)
 */
	class RoomMaintenance extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $stay_id
 * @property numeric $total
 * @property string $type
 * @property int|null $cash_register_id
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read \App\Models\User|null $creator
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SaleItem> $items
 * @property-read int|null $items_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Payment> $payments
 * @property-read int|null $payments_count
 * @property-read \App\Models\Stay|null $stay
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale whereCashRegisterId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale whereStayId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale whereTotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sale whereType($value)
 */
	class Sale extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $sale_id
 * @property int $product_id
 * @property string $product_name_snapshot
 * @property int $quantity
 * @property numeric $unit_price
 * @property numeric $subtotal
 * @property-read \App\Models\Product $product
 * @property-read \App\Models\Sale $sale
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem whereProductNameSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem whereSaleId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SaleItem whereUnitPrice($value)
 */
	class SaleItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $key
 * @property string $value
 * @property string $group
 * @property string $type
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereGroup($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereValue($value)
 */
	class Setting extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $room_id
 * @property int|null $stay_group_id
 * @property int|null $reservation_id
 * @property string $guest_dni
 * @property string $guest_name
 * @property string|null $guest_phone
 * @property string $room_number_snapshot
 * @property numeric $price_per_night
 * @property \Illuminate\Support\Carbon $check_in_at
 * @property \Illuminate\Support\Carbon $estimated_checkout_at
 * @property \Illuminate\Support\Carbon|null $actual_checkout_at
 * @property string $status
 * @property string|null $observations
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Alert> $alerts
 * @property-read int|null $alerts_count
 * @property-read \App\Models\User|null $creator
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StayExtension> $extensions
 * @property-read int|null $extensions_count
 * @property-read \App\Models\StayGroup|null $group
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Payment> $payments
 * @property-read int|null $payments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Receipt> $receipts
 * @property-read int|null $receipts_count
 * @property-read \App\Models\Reservation|null $reservation
 * @property-read \App\Models\Room|null $room
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Sale> $sales
 * @property-read int|null $sales_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay active()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay finished()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereActualCheckoutAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereCheckInAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereEstimatedCheckoutAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereGuestDni($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereGuestName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereGuestPhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereObservations($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay wherePricePerNight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereReservationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereRoomId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereRoomNumberSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereStayGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Stay whereUpdatedAt($value)
 */
	class Stay extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $stay_id
 * @property \Illuminate\Support\Carbon $previous_checkout_at
 * @property \Illuminate\Support\Carbon $new_checkout_at
 * @property string|null $reason
 * @property int|null $extended_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $extendedByUser
 * @property-read \App\Models\Stay $stay
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension whereExtendedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension whereNewCheckoutAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension wherePreviousCheckoutAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension whereStayId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayExtension whereUpdatedAt($value)
 */
	class StayExtension extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $code
 * @property string|null $observations
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Stay> $stays
 * @property-read int|null $stays_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayGroup newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayGroup newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayGroup query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayGroup whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayGroup whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayGroup whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayGroup whereObservations($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StayGroup whereUpdatedAt($value)
 */
	class StayGroup extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property string $password
 * @property string $role
 * @property bool $is_active
 * @property bool $is_protected
 * @property int|null $created_by
 * @property \Illuminate\Support\Carbon|null $last_login_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $auditLogs
 * @property-read int|null $audit_logs_count
 * @property-read User|null $creator
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereIsProtected($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereLastLoginAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUsername($value)
 */
	class User extends \Eloquent {}
}

