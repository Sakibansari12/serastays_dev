<?php

namespace App\Services;

use App\helper\MasterHelper;
use App\Models\PropertyBooking;
use App\Models\RuPropertyAvailability;
use App\Models\RuPropertyMinstay;
use App\Models\RuPropertyPrice;
use App\Models\TblHomeUnit;
use App\Models\TblLocation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CalendarService{
    protected $propertyService;

    public function __construct(PropertyService $propertyService){
        $this->propertyService = $propertyService;
    }

    /**
     * Build data array for PMS calendar view.
     *
     * @return array<string,mixed>
     */
    public function buildCalendarData(Request $request): array{
        $req = $request->all();

        DB::statement("SET SESSION sql_mode=(SELECT REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', ''))");
        $inputMonth = $request->input('month');
        $month = $curr_month = ($inputMonth && date('m', strtotime($inputMonth)) != date('m')) ? $inputMonth : date('Y-m-d');

        $calendarDateFrom = $month;
        $calendarDateTo = date('Y-m-d', strtotime($calendarDateFrom . ' +30 days'));
        $monthNumber = date('m', strtotime($calendarDateFrom));

        $timestamp = mktime(0, 0, 0, $monthNumber, 1);
        $currentMonthName = date('M', $timestamp);
        $nextMonthNumber = $monthNumber + 1 > 12 ? 1 : $monthNumber + 1;

        $nextMonthName = date('M', mktime(0, 0, 0, $nextMonthNumber, 1));
        $months = [$currentMonthName, $nextMonthName];
        $lastDayOfMonth = date('t', strtotime($calendarDateFrom));

        $dj = date('m', strtotime($month)) == date('m') ? date('j') : 0;
        $remainingDays = $lastDayOfMonth - $dj + 1;
        $colSpanArray = [$remainingDays, $lastDayOfMonth - $remainingDays, 1];

        $datesArray = [];
        $displayDatesArray = [];
        $bgClasses = [];

        for ($date = Carbon::create($calendarDateFrom); $date->lte(Carbon::create($calendarDateTo)); $date->addDay()) {
            $cDate = $date->toDateString();
            $datesArray[] = $cDate;
            $displayDatesArray[] = date('d D', strtotime($cDate));
            $bgClasses[] = '';
        }

        $final_array = [];

        $query = TblHomeUnit::query();
        if ($request->has('location') && $request->location != '') {
            $query->where('location_id', $request->location);
        }
        if ($request->has('property') && $request->property != '') {
            $query->where('id', $request->property);
        }
        $query = $this->propertyService->applyUserRoleFilter($query);
        $list  =  $query->where('status', 1)->with('home')->where('is_published', 1)->select(['no_of_rooms', 'id',  'unit_name', 'slug', 'home_type', 'location', 'checkin_time', 'checkout_time', 'min_stay', 'ru_property_id', 'unit_name as home_name'])->get();

        $unitIds = $list->pluck('id')->filter()->values();
        $ruPropertyIds = $list->pluck('ru_property_id')->filter()->unique()->values();
        $calendarDateToPlusOne = date('Y-m-d', strtotime($calendarDateTo . ' +1 day'));

        $pricesPrefetch = RuPropertyPrice::whereIn('ru_property_id', $ruPropertyIds)->whereBetween('price_date', [$calendarDateFrom, $calendarDateTo])->where('type', 'unit')->groupBy('ru_property_id')->orderBy('price_date', 'asc')->groupBy('price_date')->get();

        $pricesByRuPropertyId = $pricesPrefetch->groupBy('ru_property_id');

        $bookingsPrefetch = PropertyBooking::whereIn('property_id', $unitIds)->where('pType', 'unit')->where('property_booking_status', '!=', 'Canceled')->where('checkin_date', '<=', $calendarDateTo)->where('checkout_date', '>=', $calendarDateFrom)->get();

        $availabilityPrefetch = RuPropertyAvailability::whereIn('ru_property_id', $ruPropertyIds)->whereBetween('availability_date', [$calendarDateFrom, $calendarDateToPlusOne])->where('type', 'unit')->get();
        $availabilityAnyByKey = [];
        $availabilityNoByKey = [];
        foreach ($availabilityPrefetch as $row) {
            $k = $row->ru_property_id . '|' . $row->availability_date;
            if (!isset($availabilityAnyByKey[$k])) {
                $availabilityAnyByKey[$k] = $row;
            }
            if ($row->is_available === 'no') {
                $availabilityNoByKey[$k][] = $row;
            }
        }

        $blockedGlobalStartsPrefetch = DB::table('ru_property_blocked')->whereBetween('date_from', [$calendarDateFrom, $calendarDateTo])->where('type', 'unit')->orderBy('id', 'asc')->get();

        $blockedPrviousOneMonthDateRange = DB::table('ru_property_blocked')->whereBetween('date_from', [date('Y-m-d', strtotime($calendarDateFrom . '-30 days')), $calendarDateTo])->where('type', 'unit')->orderBy('id', 'asc')->get();

        $blockedGlobalByDateFrom = [];
        foreach ($blockedGlobalStartsPrefetch as $row) {
            if (!isset($blockedGlobalByDateFrom[$row->date_from])) {
                $blockedGlobalByDateFrom[$row->date_from] = $row;
            }
        }

        $blockedGlobalByDateTo = [];
        foreach ($blockedGlobalStartsPrefetch as $row) {
            if (!isset($blockedGlobalByDateTo[$row->date_to])) {
                $blockedGlobalByDateTo[$row->date_to] = $row;
            }
        }

        $blockedPrefetch = DB::table('ru_property_blocked')->whereIn('ru_property_id', $ruPropertyIds)->where('type', 'unit')
        ->where(function ($q) use ($calendarDateFrom, $calendarDateTo) {
            $q->whereBetween('date_from', [$calendarDateFrom, $calendarDateTo])->orWhereBetween('date_to', [$calendarDateFrom, $calendarDateTo])
            ->orWhere(function ($q) use ($calendarDateFrom, $calendarDateTo) {
                $q->where('date_from', '<', $calendarDateFrom)->where('date_to', '>', $calendarDateTo);
            });
        })->orderBy('id', 'asc')->get();

        $blockedStartsByKey = [];
        $blockedEndsByKey = [];
        $blockedRangesByRuPropertyId = [];
        foreach ($blockedPrefetch as $row) {
            $startKey = $row->ru_property_id . '|' . $row->date_from;
            $endKey = $row->ru_property_id . '|' . $row->date_to;
            if (!isset($blockedStartsByKey[$startKey])) {
                $blockedStartsByKey[$startKey] = $row;
            }
            if (!isset($blockedEndsByKey[$endKey])) {
                $blockedEndsByKey[$endKey] = $row;
            }
            $blockedRangesByRuPropertyId[$row->ru_property_id][] = $row;
        }

        $minStayPrefetch = RuPropertyMinstay::whereIn('ru_property_id', $ruPropertyIds)->whereBetween('minstay_date', [$calendarDateFrom, $calendarDateTo])->get();

        $minStayByKey = [];
        foreach ($minStayPrefetch as $row) {
            $minStayByKey[$row->ru_property_id . '|' . $row->minstay_date] = $row;
        }

        $firstWhere = function ($items, callable $predicate) {
            foreach ($items as $item) {
                if ($predicate($item)) {
                    return $item;
                }
            }
            return null;
        };

        foreach ($list as $detail) {
            $priceDates = $pricesByRuPropertyId->get($detail->ru_property_id, collect());
            $priceArray = $this->buildPriceArrayForUnit(
                $priceDates,
                $detail->ru_property_id,
                $detail->id,
                $calendarDateFrom,
                $calendarDateTo,
                $minStayByKey,
                $blockedPrviousOneMonthDateRange,
                $blockedStartsByKey,
                $blockedEndsByKey,
                $bookingsPrefetch,
                $firstWhere
            );

            $detail->prices = $priceArray;
            $final_array[] = $detail;
        }

        $locations = TblLocation::where('status', 1)->get(['id', 'location_name']);

        $query = TblHomeUnit::where('status', 1)->select(['id', 'unit_name as home_name', 'slug', 'home_type', 'location', 'checkin_time', 'checkout_time', 'min_stay', 'ru_property_id']);
        $list = $this->propertyService->applyUserRoleFilter($query)->get();

        $user = Auth::guard('admin')->user();

        return compact(
            'month',
            'months',
            'colSpanArray',
            'displayDatesArray',
            'final_array',
            'list',
            'locations',
            'req',
            'user'
        );
    }

    /**
     * Build price array for a single unit in calendar.
     *
     * @param \Illuminate\Support\Collection $priceDates
     * @param int|string $ruPropertyId
     * @param int|string $unitId
     * @param string $calendarDateFrom
     * @param string $calendarDateTo
     * @param array<string,mixed> $minStayByKey
     * @param \Illuminate\Support\Collection $blockedPrviousOneMonthDateRange
     * @param array<string,mixed> $blockedStartsByKey
     * @param array<string,mixed> $blockedEndsByKey
     * @param \Illuminate\Support\Collection $bookingsPrefetch
     * @param callable $firstWhere
     * @return array<int,object>
     */
    private function buildPriceArrayForUnit(
        $priceDates,
        $ruPropertyId,
        $unitId,
        string $calendarDateFrom,
        string $calendarDateTo,
        array $minStayByKey,
        $blockedPrviousOneMonthDateRange,
        array $blockedStartsByKey,
        array $blockedEndsByKey,
        $bookingsPrefetch,
        callable $firstWhere
    ): array {
        $priceArray = [];

        foreach ($priceDates as $priceValue) {
            $is_booked = false;
            $checkinDate = null;
            $checkoutDate = null;
            $totalPrice = null;
            $customer_name = null;
            $className = 'no';
            $booking_class = null;
            $no_of_guest = null;
            $reason = null;
            $channel = null;
            $bookingId = null;
            $isBlockedStart = false;
            $date_from = null;
            $date_to = null;

            $minSatyDetail = $minStayByKey[$ruPropertyId . '|' . $priceValue->price_date] ?? null;
            $minSaty = $minSatyDetail ? $minSatyDetail->is_minstay_count : 1;

            if ($calendarDateFrom  == $priceValue->price_date) {
                $previousBlockDetail = collect($blockedPrviousOneMonthDateRange)->where('date_from', '<=', $calendarDateFrom)->where('ru_property_id', $ruPropertyId)->sortByDesc('date_from')->first();

                if ($previousBlockDetail) {
                    $customer_name = $previousBlockDetail->reason;
                    $isBlockedStart = true;
                    $date_from = $previousBlockDetail->date_from;
                    $date_to = $previousBlockDetail->date_to;
                    $booking_class = 'bg-blocked';
                    if ($previousBlockDetail->date_to > $calendarDateFrom) {
                        $className = "start-date start-date-continuous";
                    }
                    elseif ($previousBlockDetail->date_to == $calendarDateFrom) {
                        $className = "end-date";
                    }
                    if ($previousBlockDetail->booking_id) {
                        $propertyBooking = $firstWhere($bookingsPrefetch, function ($b) use ($previousBlockDetail) {
                            return $b->id == $previousBlockDetail->booking_id;
                        });

                        if ($propertyBooking) {
                            if (date('Y-m-d', strtotime($propertyBooking->checkout_date)) == $priceValue->price_date) {
                                $className = "end-date start-date-continuous";
                            }
                            else {
                                $className = "start-date start-date-continuous";
                            }
                            $booking_class = 'bg-booked';
                            $customer_name = $propertyBooking->customer_name;
                            $isBlockedStart = true;
                            $date_from = $checkinDate =   $propertyBooking->checkin_date;
                            $date_to = $checkoutDate =  $propertyBooking->checkout_date;
                            $no_of_guest = $propertyBooking->no_of_adult;
                            $channel = $propertyBooking->channel;
                            $bookingId = $propertyBooking->id;
                            $is_booked = true;
                        }
                    }
                }
            }
            else {
                $blockDateRangeKey = $ruPropertyId . '|' . $priceValue->price_date;
                $blockedStartDateRange = $blockedStartsByKey[$blockDateRangeKey] ?? null;
                $blockedEndDateRange = $blockedEndsByKey[$blockDateRangeKey] ?? null;

                if ($blockedStartDateRange && !$blockedEndDateRange) {
                    $booking_class = 'bg-blocked';
                    $className = "start-date";
                    $customer_name = $blockedStartDateRange->reason;
                    $isBlockedStart = true;
                    $date_from = $blockedStartDateRange->date_from;
                    $date_to = $blockedStartDateRange->date_to;

                    if ($blockedStartDateRange->booking_id) {
                        $propertyBooking = $firstWhere($bookingsPrefetch, function ($b) use ($blockedStartDateRange) {
                            return $b->id == $blockedStartDateRange->booking_id;
                        });

                        if ($propertyBooking) {
                            $booking_class = 'bg-booked';
                            $className = "start-date";
                            $customer_name = $propertyBooking->customer_name;
                            $isBlockedStart = true;
                            $date_from = $checkinDate =   $propertyBooking->checkin_date;
                            $date_to = $checkoutDate =  $propertyBooking->checkout_date;
                            $no_of_guest = $propertyBooking->no_of_adult;
                            $channel = $propertyBooking->channel;
                            $bookingId = $propertyBooking->id;
                            $is_booked = true;
                        }
                    }
                }

                if ($blockedEndDateRange && !$blockedStartDateRange) {
                    $booking_class = 'bg-blocked';
                    $className = "end-date";
                    $customer_name = 'By Admin';
                    $isBlockedStart = false;
                    $bookingId = null;
                    $channel = null;
                    $reason = null;
                }

                if ($blockedStartDateRange && $blockedEndDateRange) {
                    $className = "end-date start-date";
                    $isBlockedStart = true;
                    $is_booked = false;
                    $booking_class = 'bg-blocked';

                    $customer_name = $blockedStartDateRange->reason;
                    $isBlockedStart = true;
                    $date_from = $blockedStartDateRange->date_from;
                    $date_to = $blockedStartDateRange->date_to;
                    $channel = null;

                    if ($blockedStartDateRange->booking_id) {
                        $propertyBooking = $firstWhere($bookingsPrefetch, function ($b) use ($blockedStartDateRange) {
                            return $b->id == $blockedStartDateRange->booking_id;
                        });

                        if ($propertyBooking) {
                            $booking_class = 'bg-booked';
                            $customer_name = $propertyBooking->customer_name;
                            $isBlockedStart = true;
                            $date_from = $checkinDate =   $propertyBooking->checkin_date;
                            $date_to = $checkoutDate =  $propertyBooking->checkout_date;
                            $no_of_guest = $propertyBooking->no_of_adult;
                            $channel = $propertyBooking->channel;
                            $bookingId = $propertyBooking->id;
                            $is_booked = true;
                        }
                    }
                }
            }

            if ($priceValue->price_date <= $calendarDateTo) {
                $priceData = [
                    'price_date' => $priceValue->price_date,
                    'ru_property_id' => $priceValue->ru_property_id,
                    'is_booked' => $is_booked,
                    'checkinDate' => $checkinDate,
                    'checkoutDate' => $checkoutDate,
                    'customer_name' => $customer_name,
                    'class_name' => $className,
                    'price' => $priceValue->price,
                    'booking_class' => $booking_class,
                    'totalPrice' => $totalPrice,
                    'no_of_guest' => $no_of_guest,
                    'min_stay' => $minSaty,
                    'is_booking_date_editable' => true,
                    'bookingId' => $bookingId,
                    'reason' => $reason,
                    'date_from' => $date_from,
                    'date_to' => $date_to,
                    'channel' => $channel,
                    'pType' => 'unit',
                ];
                $priceArray[] = (object) $priceData;
            }
        }

        return $priceArray;
    }
}

