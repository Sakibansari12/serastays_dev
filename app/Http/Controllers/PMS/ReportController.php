<?php

namespace App\Http\Controllers\PMS;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use App\Models\TblHome;
use App\Models\PropertyBooking;
use App\Models\PropertyBookingPaymentRequest;
use App\helper\MasterHelper;
use Illuminate\Support\Collection;
use App\Models\BookingGuestId;
use App\Models\BookingEnquiry;
use App\Models\TblGst;
use App\Models\User;
use App\Models\TblPropertyPublishLog;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Exports\BookingExport;
use App\Mail\BookingConfirmationEmail;
use App\Services\RazorpayService;
use App\Exports\SaleReportExport;
use App\Models\TblHomeUnit;
use App\Models\TblHomeMultiUnit;
use App\Services\PropertyService;
use App\Exports\PoliceVerificationReport;
use App\Mail\BookingCancellationEmail;
use DB;
use Mail;
use Carbon\Carbon;
use Razorpay\Api\Api;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;

class ReportController extends Controller{


protected $propertyService;

    public function __construct(){
        $this->propertyService = new PropertyService();
    }

    public function saleReportListOld(Request $request){
    
    
        $checkin_date = null;
        $checkout_date = null;
        $user = Auth::guard('admin')->user();
        if ($request->filled('searchDateRange') && str_contains($request->searchDateRange, ' to ')) {
            [$from, $to] = explode(' to ', $request->searchDateRange);
    
            try {
                $checkin_date = \Carbon\Carbon::createFromFormat('d/m/Y', trim($from))->format('Y-m-d');
                $checkout_date = \Carbon\Carbon::createFromFormat('d/m/Y', trim($to))->format('Y-m-d');
            } catch (\Exception $e) {
                $checkin_date = null;
                $checkout_date = null;
            }
        }
        
        
        $query = PropertyBooking::query()
            ->when($request->filled('searchChannel') && $request->searchChannel != 'All', function ($query) use ($request) {
                return $query->where('channel', $request->searchChannel);
            })
            ->when($request->filled('searchPaymentStatus') && $request->searchPaymentStatus != 'All', function ($query) use ($request) {
                return $query->where('property_booking_status', $request->searchPaymentStatus);
            })
             ->when($user->role_id != 1 && $user->role_id != 8, function ($query) use ($user) {
                return $query->whereNull('travelagent_id');
            })
            ->when(
                    $request->filled('searchPropertyId') && $request->searchPropertyId != 'All',
                    function ($query) use ($request) {
                        return $query->where('property_id', $request->searchPropertyId)
                                    ->where('pType', $request->pType);
                    }
                )
            ->when(
                $request->filled('searchtype') && $checkin_date && $checkout_date,
                function ($q) use ($request, $checkin_date, $checkout_date) {
                    return $request->searchtype === 'checkin'
                        ? $q->whereBetween('checkin_date', [$checkin_date, $checkout_date])
                        : $q->whereBetween('created_at', [$checkin_date, $checkout_date]);
                }
            )
            ->when(
                !$request->filled('searchtype') && $checkin_date && $checkout_date,
                fn($q) => $q->where('checkin_date', '>=', $checkin_date)
                            ->where('checkout_date', '<=', $checkout_date)
            )
    
            ->when($user->role_id != 1, function ($query) use ($user) {
                    if (in_array($user->role_id, [3, 4, 5, 2])) {
                        return $query->where('property_bookings.parent_user_id', $user->parent_user_id);
                    } elseif ($user->role_id == 6) {
                        return $query->where('property_bookings.owner_id', $user->id);
                    } elseif ($user->role_id == 7) {
                        return $query->where('property_bookings.parent_user_id', $user->id);
                    } elseif ($user->role_id == 8) {
                        return $query->where('property_bookings.travelagent_id', $user->id);
                    }
                })
    
    
    
            ->where('payable_amount', '>', 0)
            ->whereNull('deleted_at')
            ->with('paymentRequests')
            ->orderBy('created_at', 'desc');
    
            //$paginatedResults = $query->paginate(50);
            $paginatedResults = $query->paginate(50)->appends($request->query());
       
        $unitProperties = TblHomeUnit::select('id', 'unit_name as property_name', 'location', 'home_type', 'state')
            ->get()
            ->mapWithKeys(fn($row) => ['unit_' . $row->id => $row]);
    
        $multiUnitProperties = TblHomeMultiUnit::select('id', 'unit_name as property_name', 'location', 'home_type', 'state')
            ->get()
            ->mapWithKeys(fn($row) => ['multiunit_' . $row->id => $row]);
    
        // Step 2: Process records
        $finalData = [];
    
    
    
        if (!function_exists('formatInr')) {
            function formatInr($amount)
            {
                $amount = (float) $amount;
        
                if ($amount == 0) return '0';
        
                $isNegative = $amount < 0;
                $amount = abs(round($amount));
        
                $num = explode('.', $amount);
                $last3 = substr($num[0], -3);
                $restUnits = substr($num[0], 0, -3);
        
                if ($restUnits != '') {
                    $last3 = ',' . $last3;
                }
        
                $restUnits = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $restUnits);
                $formatted = $restUnits . $last3;
        
                return $isNegative ? '-' . $formatted : $formatted;
            }
        }
        
        
        
        if (!function_exists('formatMarkapInr')) {
            function formatMarkapInr($amount)
            {
                $amount = (float) $amount;
        
                $isNegative = $amount < 0;
                $amount = abs(round($amount));
        
                if ($amount == 0) return 'INR 0';
        
                $num = explode('.', $amount);
                $last3 = substr($num[0], -3);
                $restUnits = substr($num[0], 0, -3);
        
                if ($restUnits != '') {
                    $last3 = ',' . $last3;
                }
        
                $restUnits = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $restUnits);
                $formatted = $restUnits . $last3;
        
                return ($isNegative ? '- INR ' : 'INR ') . $formatted;
            }
        }
    
    
    
    
        foreach ($paginatedResults->items() as $booking) {
            //dd($booking);
            $guest = json_decode($booking->customer_detail);
            $paidAmount = PropertyBookingPaymentRequest::where('property_booking_id', $booking->id)
                ->where('booking_request_status', 'Payment Received')
                ->sum('amount');
    
            $key = $booking->pType . '_' . $booking->property_id;
          //  dd($key);
            $property = $booking->pType === 'unit'
                ? ($unitProperties[$key] ?? null)
                : ($multiUnitProperties[$key] ?? null);
    
            $finalData[] = [
                'booking_id' => $booking->booking_id,
                'property_booking_status' => $booking->property_booking_status,
                'checkin_date' => $booking->checkin_date,
                'checkout_date' => $booking->checkout_date,
                'no_of_nights' => $booking->no_of_nights,
                'no_of_adult' => $booking->no_of_adult,
                'no_of_pet' => $booking->no_of_pet,
                'no_of_children' => $booking->no_of_children,
                'booking_id' => $booking->booking_id,
                'home_name' => $property->property_name ?? '',
                'location' => $property->location ?? '',
                'guest_name' => ($guest->first_name ?? '') . ' ' . ($guest->last_name ?? ''),
                'channel' => $booking->channel,
              // 'base_price' => 'INR ' . number_format((float) ($booking->total_amount - $booking->website_markup_price)),
                'base_price' => 'INR ' . formatInr($booking->total_amount - $booking->website_markup_price),
              // 'website_markup_price' => 'INR ' . formatInr($booking->website_markup_price),
                
                'website_markup_price' => formatMarkapInr($booking->website_markup_price),
                
                'payable_amount' => 'INR ' . formatInr($booking->payable_amount),
                'paid_amount' => ($booking->channel != 'PMS') ? 'INR ' . formatInr($booking->paid_amount) : ($paidAmount ? 'INR ' . $paidAmount : ''),
                'tax' => $booking->tax ? $booking->tax . '%' : '',
                'tax_amount' => 'INR ' . formatInr($booking->tax_amount),
            ];
        }
   
        $unitsQuery = TblHomeUnit::select('id', 'ru_property_id', 'unit_name')
            ->whereNotNull('ru_property_id');
        $units = $this->propertyService->applyUserRoleFilter($unitsQuery)
            ->get()
            ->map(function ($unit) {
                $unit->pType = 'unit';
                return $unit;
            });
    
        $multiUnitsQuery = TblHomeMultiUnit::select('id', 'ru_property_id', 'unit_name')
            ->whereNotNull('ru_property_id');
        $multiUnits = $this->propertyService->applyUserRoleFilter($multiUnitsQuery)
            ->get()
            ->map(function ($unit) {
                $unit->pType = 'multiunit';
                return $unit;
            });
    
        $propertyList = $units->concat($multiUnits);
        return view('pms.report.sale-report', [
            'list' => $finalData,
            'propertyList' => $propertyList,
            'isLoading' => false,
            'pagination' => $paginatedResults
        ]);
    }
    
    
    
    function saleReportList(Request $request){
        
        $checkin_date = null;
        $checkout_date = null;
        
        if ($request->filled('searchDateRange') && str_contains($request->searchDateRange, ' to ')) {
            [$from, $to] = explode(' to ', $request->searchDateRange);
    
            try {
                $checkin_date = \Carbon\Carbon::createFromFormat('d/m/Y', trim($from))->format('Y-m-d');
                $checkout_date = \Carbon\Carbon::createFromFormat('d/m/Y', trim($to))->format('Y-m-d');
            } catch (\Exception $e) {
                $checkin_date = null;
                $checkout_date = null;
            }
        }
        
        
        
        $reqParameter = $request;
        
         $query = PropertyBooking::query()
            ->when(isset($reqParameter->searchChannel) && $reqParameter->searchChannel != '' && $reqParameter->searchChannel != 'All', function ($query) use ($reqParameter) {
                return $query->where('channel', $reqParameter->searchChannel);
            })
            ->when(isset($reqParameter->searchPaymentStatus) && $reqParameter->searchPaymentStatus != '' && $reqParameter->searchPaymentStatus != 'All', function ($query) use ($reqParameter) {
                return $query->where('property_booking_status', $reqParameter->searchPaymentStatus);
            })
            ->when(isset($reqParameter->searchPropertyId) && $reqParameter->searchPropertyId != ''&& $reqParameter->searchPropertyId != 'All', function ($query) use ($reqParameter) {
                return $query->where('property_id', $reqParameter->searchPropertyId);
            })
            ->when(isset($reqParameter->booking_id) && $reqParameter->booking_id != '', function ($query) use ($reqParameter) {
                return $query->where('booking_id', $reqParameter->booking_id);
            })
            ->when(!empty($reqParameter->group_id) && $reqParameter->group_id != 'All', function ($query) use ($reqParameter) {
                $propertyIds = DB::table('tbl_home_groups')->whereNull('deleted_at')->where('group_id', $reqParameter->group_id)->pluck('home_id'); 
                return $query->whereIn('property_bookings.property_id', $propertyIds);
            })
            ->when(isset($checkin_date) && isset($checkout_date) && $checkin_date != '' && $checkout_date != '', function ($query) use ($reqParameter,$checkin_date, $checkout_date) {
                if ($reqParameter->searchtype == 'checkin') {
                    //return $query->whereBetween('property_bookings.checkout_date', [$checkin_date, $checkout_date]);
                }
                if ($reqParameter->searchtype == 'BookingDate') {
                    return $query->whereDate('property_bookings.created_at', '>=', $checkin_date);
                }
            })
            ->where('property_bookings.payable_amount', '>', 0)
            ->where('property_bookings.paid_amount', '>', 0)
            ->leftJoin('tbl_home_units as tbl_homes', 'tbl_homes.id', '=', 'property_bookings.property_id')
            ->with('paymentRequests')->whereNull('property_bookings.deleted_at')
            ->orderBy('property_bookings.created_at', 'desc')
            ->select([
                'tbl_homes.unit_name as home_name',
                'tbl_homes.ru_property_id',
                'tbl_homes.home_type',
                'tbl_homes.state',
                'tbl_homes.location',
                'property_bookings.*'
            ]);
        
        $paginatedBookings = $query->paginate(50000)->appends($request->query());    
        
      
        $finalData = [];
        foreach ($paginatedBookings as $value) {
            
            $bookingDateFormat = Carbon::createFromFormat('d F Y h:i:A', $value->created_at);
            $bookingDate = $bookingDateFormat->format('Y-m-d');
            $guest_detail = $value->customer_detail;
            $paymentModes = $value->paymentRequests->pluck('payment_mode')->implode(', ');
        
            $checkinDate = date('Y-m-d', strtotime($value->checkin_date));
            $checkoutDate = date('Y-m-d', strtotime($value->checkout_date));
            $date_difference_count = MasterHelper::getDateDifference($checkinDate, $checkoutDate);
        
            $basePrice = 0;
            $extra_guest_charge = 0;
            $discount_amount = 0;
            $base_price_after_discount = 0;
            $channel_commisson = 0;
            $total_due = 0;
            $balance_amount = 0;
            $tax_amount = round($value->tax_amount);
            $payable_amount = $value->payable_amount;
            $tax = $value->tax;
        
            $isWebsiteOrPMS = in_array($value->channel, ['Website', 'Offline', 'Travel Agent', 'Repeat Guest', 'Reference', 'Website Direct', 'Website Inquiry', 'Meta Ads', 'HyperGuest', 'Instagram']);
        
            if ($isWebsiteOrPMS) {
                if ($value->tax_inclusive == 1) {
                    $basePrice = round($value->taxable_amount);
                    $base_price_after_discount = $basePrice;
                }
                else {
                   
                    if($value->website_markup_price){
                        $basePrice = $value->total_amount + (float) str_replace('-', '', $value->website_markup_price);
                    }
                    else{
                        $basePrice = $value->total_amount;
                    }
                    
                    $extra_guest_charge = $value->extra_guest_charge;
                    $discount_amount = $value->discount_amount;
                    $base_price_after_discount = $value->channel === 'Website' ? $value->total_amount - $value->tax_amount : $value->total_amount;
                }
                $total_due = $payable_amount;
                $balance_amount = $payable_amount - $value->paid_amount;
            }
            else {
                $basePrice = $payable_amount;
                $extra_guest_charge = $value->extra_guest_charge;
                $discount_amount = $value->discount_amount;
                $base_price_after_discount = round($value->taxable_amount);
                
                if ($value->ru_response) {
                    $channelArray = json_decode($value->ru_response, true);
                    if (isset($channelArray['StayInfos']['StayInfo']['ReservationBreakdown']['ChannelCommission'])) {
                        $channel_commisson = $channelArray['StayInfos']['StayInfo']['ReservationBreakdown']['ChannelCommission'];
                    }
                    $basePrice = $channelArray['StayInfos']['StayInfo']['Costs']['ClientPrice'];
                    $base_price_after_discount = $channelArray['StayInfos']['StayInfo']['Costs']['ClientPrice'];
                    $payable_amount = $channelArray['StayInfos']['StayInfo']['Costs']['ClientPrice'];
                    $total_due = $channelArray['StayInfos']['StayInfo']['Costs']['ClientPrice'] - $channelArray['StayInfos']['StayInfo']['Costs']['AlreadyPaid'];
                    $balance_amount = $channelArray['StayInfos']['StayInfo']['Costs']['ClientPrice'] - $channelArray['StayInfos']['StayInfo']['Costs']['AlreadyPaid'];
                }
                
                if($value->channel == 'Airbnb'){
                    $no_of_nights = MasterHelper::getDateDifference(date('Y-m-d', strtotime($value->checkin_date)), date('Y-m-d', strtotime($value->checkout_date)));
                    if($value->ru_response){
                        
                        $price_per_night = round($basePrice / (int)$no_of_nights,2);
                        $tax =  ($bookingDate < '2025-09-22')?1.12:1.05;
                       
                        if ($price_per_night > 7500) {
                            $tax = 1.18;
                        }
                        $basePrice = round($basePrice / $tax, 2);
                        $base_price_after_discount = $basePrice;
                       
                        $price_per_night = round($base_price_after_discount / (int)$no_of_nights);
                    
                        $tax =  ($bookingDate < '2025-09-22')?12:5;
                     
                        if ($price_per_night > 7500) {
                            $tax = 18;
                        }
                        $tax_amount = ($base_price_after_discount * $tax) / 100;
                    }
                    else{
                        $price_per_night = 0;
                        $basePrice = 0;
                        $base_price_after_discount = 0;
                        $tax_amount = 0;
                    }
                }
            
            }
            if ($value->channel == 'MakeMyTrip') {
                if(!is_array($guest_detail)){
                    $guest_detail = json_decode($guest_detail, true);
                }
                if ($value->ru_response) {
                    $ruResponse = json_decode($value->ru_response, true);
                    if (isset($ruResponse['StayInfos']['StayInfo']['ReservationBreakdown'])) {
                        $reservationBreakdown = $ruResponse['StayInfos']['StayInfo']['ReservationBreakdown'];
                        if (isset($reservationBreakdown['ChannelBreakdown'])) {
                            $channelBreakDown = $reservationBreakdown['ChannelBreakdown'];
                            if (isset($channelBreakDown['DayPrices'])) {
                                $dayPrices = $channelBreakDown['DayPrices'];
                                $basePrice = 0;
                                $discount_amount = 0;
                                $extra_guest_charge = 0;
                                if (isset($dayPrices[0])) { 
                                    foreach ($dayPrices as $dayPrice) {
                                        if (isset($dayPrice['RentInfo']['Rent'])) {
                                            $rent = $dayPrice['RentInfo']['Rent'];
                                            if (isset($rent[0])) {
                                                foreach ($rent as $rentval) {
                                                    if (isset($rentval['@attributes']['Name'])) {
                                                        if ($rentval['@attributes']['Name'] == 'Original Price') {
                                                           $basePrice = $basePrice + (int)$rentval['@attributes']['Amount'];
                                                        }
                                                        if (str_contains($rentval['@attributes']['Name'], 'Discounts')) {
                                                            $ruDiscount = (int)(str_replace('-', '', $rentval['@attributes']['Amount']));
                                                            $discount_amount = $discount_amount + $ruDiscount;
                                                        }
                                                    }    
                                                }
                                            }
                                            else {
                                                if ($rent['@attributes']['Name'] == 'Original Price') {
                                                   $basePrice = $basePrice + (int)$rent['@attributes']['Amount'];
                                                }
                                            }
                                        }
                                        if (isset($dayPrice['Fees']['Fee'])) {
                                            if ($dayPrice['Fees']['Fee']['@attributes']['Name'] == 'Extra Guest') {
                                                $extra_guest_charge = $extra_guest_charge + (int)$dayPrice['Fees']['Fee']['@attributes']['Amount'];
                                            }
                                        }
                                    }
                                }
                                else {
                                    $dayPrice = $dayPrices;
                                    if (isset($dayPrice['RentInfo']['Rent'])) {
                                        $rent = $dayPrice['RentInfo']['Rent'];
                                        if (isset($rent[0])) {
                                            foreach ($rent as $rentval) {
                                                if (isset($rentval['@attributes']['Name'])) {
                                                    if ($rentval['@attributes']['Name'] == 'Original Price') {
                                                       $basePrice = $basePrice + (float)$rentval['@attributes']['Amount'];
                                                    }
                                                    if (str_contains($rentval['@attributes']['Name'], 'Discounts')) {
                                                        $ruDiscount = (float)(str_replace('-', '', $rentval['@attributes']['Amount']));
                                                        $discount_amount = $discount_amount + $ruDiscount;
                                                    }
                                                }    
                                            }
                                        }
                                        else {
                                            if ($rent['@attributes']['Name'] == 'Original Price') {
                                               $basePrice = $basePrice + (float)$rent['@attributes']['Amount'];
                                            }
                                        }
                                    }
                                    if (isset($dayPrice['Fees']['Fee'])) {
                                        if ($dayPrice['Fees']['Fee']['@attributes']['Name'] == 'Extra Guest') {
                                            $extra_guest_charge = $extra_guest_charge + (float)$dayPrice['Fees']['Fee']['@attributes']['Amount'];
                                        }
                                    }
                                }
                            }
                        }
                        $basePrice = round($basePrice,2);
                        $base_price_after_discount = ($basePrice + $extra_guest_charge) - $discount_amount;
                        $no_of_nights = MasterHelper::getDateDifference(date('Y-m-d', strtotime($value->checkin_date)), date('Y-m-d', strtotime($value->checkout_date)));
                        $price_per_night = round($base_price_after_discount / (int)$no_of_nights,2);
                        //$tax = 12;
                        $tax =  ($bookingDate < '2025-09-22')?12:5;
                        if ($price_per_night > 7500) {
                            $tax = 18;
                        }
                        $tax_amount = ($base_price_after_discount * $tax) / 100;
                    }
                    $channel_commisson = ($base_price_after_discount * 15) / 100;
                    $detailOne = [
                        'booking_id' => $value->booking_id,
                        'ru_property_id' => $value->ru_property_id,
                        'home_name' => $value->home_name,
                        'internal_name' => $value->home_name,
                        'location' => $value->location,
                        'created_by_name' => $value->created_by_name,
                        'created_at' => $value->created_at,
                        'checkin_date' => $value->checkin_date,
                        'checkout_date' => $value->checkout_date,
                        'guest_email_id' => $guest_detail['email'],
                        'guest_name' => $guest_detail['first_name'] . ' ' . $guest_detail['last_name'],
                        'guest_mobile_no' => (string) $guest_detail['mobile_number'] . ' ',
                        'channel' => $value->channel,
                        'base_price' => round($basePrice,2),
                        'extra_guest_charge' => round($extra_guest_charge,2),
                        'discount_amount' => round($discount_amount,2),
                        'base_price_after_discount' => round($base_price_after_discount,2),
                        'tax' => $tax ? $tax . "%" : '',
                        'tax_amount' => round($tax_amount,2),
                        'tcs' => round($base_price_after_discount * 0.005, 2),
                        'tds' => round($base_price_after_discount * 0.001, 2), 
                        'payable_amount' => round($payable_amount,2),
                        'commission' => round($channel_commisson,2),
                        'total_due' => 0,
                        'paid' => $value->paid_amount,
                        'balance' => $balance_amount
                    ];
                }
                else{
                    $detailOne = [
                        'booking_id' => $value->booking_id,
                        'ru_property_id' => $value->ru_property_id,
                        'home_name' => $value->home_name,
                        'internal_name' => $value->home_name,
                        'location' => $value->location,
                        'created_by_name' => $value->created_by_name,
                        'created_at' => $value->created_at,
                        'checkin_date' => $value->checkin_date,
                        'checkout_date' => $value->checkout_date,
                        'guest_email_id' => $guest_detail['email'],
                        'guest_name' => $guest_detail['first_name'] . ' ' . $guest_detail['last_name'],
                        'guest_mobile_no' => (string) $guest_detail['mobile_number'] . ' ',
                        'channel' => $value->channel,
                        'base_price' => 0,
                        'extra_guest_charge' => 0,
                        'discount_amount' => 0,
                        'base_price_after_discount' => 0,
                        'tax' => $tax && $basePrice >'',
                        'tax_amount' => '',
                         'tcs' => '',
                        'tds' => '', 
                        'payable_amount' => $value->payable_amount,
                        'commission' => 0,
                        'total_due' => 0,
                        'paid' => $value->payable_amount,
                        'balance' => 0
                    ];
                }
                
                
            }
            elseif ($value->channel == 'Agoda') {
                if ($value->ru_response) {
                    $ruResponse = json_decode($value->ru_response, true);
                    if (isset($ruResponse['StayInfos']['StayInfo']['ReservationBreakdown'])) {
                        $reservationBreakdown = $ruResponse['StayInfos']['StayInfo']['ReservationBreakdown'];
                        $discount_amount = 0;
                        $extra_guest_charge = 0;
                        $basePrice = (float)$ruResponse['StayInfos']['StayInfo']['Costs']['ClientPrice'];
                        $no_of_nights = MasterHelper::getDateDifference(date('Y-m-d', strtotime($value->checkin_date)), date('Y-m-d', strtotime($value->checkout_date)));
                        $price_per_night = round($basePrice / (float)$no_of_nights,2);
                        //$tax = 1.12;
                        $tax =  ($bookingDate < '2025-09-22')?1.12:1.05;
                        if ($price_per_night > 7500) {
                            $tax = 1.18;
                        }
                        $basePrice = round($basePrice / $tax,2);
                        $base_price_after_discount = ($basePrice + $extra_guest_charge) - $discount_amount;
                        $price_per_night = round($base_price_after_discount / (float)$no_of_nights);
                        //$tax = 12;
                        $tax =  ($bookingDate < '2025-09-22')?12:5;
                        if ($bookingDate < '2025-09-22') {
                            $secondDetailOne['tax'] = $base_price_after_discount > 7500 ? '18%' : '12%';
                        }
                        else {
                            $secondDetailOne['tax'] = $base_price_after_discount > 7500 ? '18%' : '5%';
                        }
                        if ($price_per_night > 7500) {
                            $tax = 18;
                        }
                        $tax_amount = ($base_price_after_discount * $tax) / 100;
                    }
                    $channel_commisson = ($base_price_after_discount * 17.5) / 100;
                    $detailOne = [
                        'booking_id' => $value->booking_id,
                        'ru_property_id' => $value->ru_property_id,
                        'home_name' => $value->home_name,
                        'internal_name' => $value->internal_name,
                        'location' => $value->location,
                        'created_by_name' => $value->created_by_name,
                        'created_at' => $value->created_at,
                        'checkin_date' => $value->checkin_date,
                        'checkout_date' => $value->checkout_date,
                        'guest_email_id' => $guest_detail['email'],
                        'guest_name' => $guest_detail['first_name'] . ' ' . $guest_detail['last_name'],
                        'guest_mobile_no' => (string) $guest_detail['mobile_number'] . ' ',
                        'channel' => $value->channel,
                        'base_price' => $basePrice,
                        'extra_guest_charge' => $extra_guest_charge,
                        'discount_amount' => $discount_amount,
                        'base_price_after_discount' => $base_price_after_discount,
                        'tax' => $tax && $basePrice > 0 ? $tax . "%" : '',
                        'tax_amount' => round($tax_amount,2),
                         'tcs' => round($base_price_after_discount * 0.005, 2),
                        'tds' => round($base_price_after_discount * 0.001, 2), 
                        'payable_amount' => round($payable_amount),
                        'commission' => round($channel_commisson,2),
                        'total_due' => 0,
                        'paid' => $value->paid_amount,
                        'balance' => $balance_amount
                    ];
                }
            }
            else {
                if(!is_array($guest_detail)){
                    $guest_detail = json_decode($guest_detail, true);
                }
                $detailOne = [
                    'booking_id' => $value->booking_id,
                    'ru_property_id' => $value->ru_property_id,
                    'home_name' => $value->home_name,
                    'internal_name' => $value->internal_name,
                    'location' => $value->location,
                    'created_by_name' => $value->created_by_name,
                    'created_at' => $value->created_at,
                    'checkin_date' => $value->checkin_date,
                    'checkout_date' => $value->checkout_date,
                    'guest_email_id' => $guest_detail['email'],
                    'guest_name' => $guest_detail['first_name'] . ' ' . $guest_detail['last_name'],
                    'guest_mobile_no' => (string) $guest_detail['mobile_number'] . ' ',
                    'channel' => $value->channel,
                    'base_price' => $basePrice,
                    'extra_guest_charge' => $extra_guest_charge,
                    'discount_amount' => $discount_amount,
                    'base_price_after_discount' => $base_price_after_discount,
                    'tax' => $tax. "%",
                    'tax_amount' => $tax_amount,
                    'tcs' => round($base_price_after_discount * 0.005),
                    'tds' => round($base_price_after_discount * 0.001), 
                    'payable_amount' => $payable_amount,
                    'commission' => $channel_commisson,
                    'total_due' => $total_due,
                    'paid' => $value->paid_amount,
                    'balance' => $balance_amount,
                    'website_markup' => $value->website_markup_price
                ];
            }
            $detailTwo = [
                'payment_amount1' => '',
                'payment_mode1' => '',
                'payment_date1' => '',
                'payment_amount2' => '',
                'payment_mode2' => '',
                'payment_date2' => '',
                'payment_amount3' => '',
                'payment_mode3' => '',
                'payment_date3' => '',
                'payment_amount4' => '',
                'payment_mode4' => '',
                'payment_date4' => '',
            ];
        
            if (!in_array($value->channel, ['PMS', 'Travel Agent', 'Repeat Guest', 'Reference', 'Website Direct', 'Website Inquiry', 'Meta Ads', 'Instagram'])) {
                $detailTwo['payment_amount1'] = ($value->channel == 'MakeMyTrip') ? $payable_amount : $payable_amount;
                if($value->channel =='Website'){
                    $detailTwo['payment_mode1'] = 'Razorpay';
                }
                else{
                    $detailTwo['payment_mode1'] = 'NEFT';
                }
                $detailTwo['payment_date1'] = $value->created_at;
            }
            else {
                foreach ($value->paymentRequests->take(4) as $key => $pDetail) {
                    $index = $key + 1;
                    $detailTwo["payment_amount{$index}"] = $pDetail->amount;
                    $detailTwo["payment_mode{$index}"] = $pDetail->payment_mode;
                    $detailTwo["payment_date{$index}"] = date('d F Y h:i:A', strtotime($pDetail->updated_at));
                }
            }
            $detailTwo['invoice_no'] = '';
            $detailTwo['booking_status'] = $value->property_booking_status;
    
            // Check if booking spans across two months
            $checkin = new DateTime($checkinDate);
            $checkout = new DateTime($checkoutDate);
            $checkinMonth = $checkin->format('m');
            $checkoutMonth = $checkout->format('m');
            
            $checkinYear = $checkin->format('y');
            
          
            if ($checkinMonth != $checkoutMonth && $checkinYear == date('y') ) {
                // Calculate the split date (end of the check-in month)
                
                if ($value->channel === 'Airbnb' || $value->channel === 'RU' || $value->channel === 'MakeMyTrip' && empty($value->ru_response)) {
                    $finalData[] = array_merge($detailOne, $detailTwo);
                    continue;
                }
                $splitDate = (new DateTime($checkinDate))->modify('last day of this month');
                $splitDateStr = $splitDate->format('Y-m-d');
                if ($splitDate > $checkout) {
                    $splitDate = $checkout;
                    $splitDateStr = $splitDate->format('Y-m-d');
                }
                // Calculate nights for each period
                $firstPeriodNights = $firstPeriodNightsSplit =  MasterHelper::getDateDifference($checkinDate, $splitDateStr) + 1; // Include split date
                $secondPeriodNights = MasterHelper::getDateDifference($splitDateStr, $checkoutDate);
                // Only split if both periods have at least one night
                
                $bookingTotalNights = MasterHelper::getDateDifference($checkinDate, $checkoutDate);
                if ($firstPeriodNights > 0 && $secondPeriodNights > 0) {
                    // Calculate proportional amounts
                    $totalNights = $firstPeriodNights + $secondPeriodNights;
                    $firstPeriodRatio = $firstPeriodNights / $totalNights;
                    $secondPeriodRatio = $secondPeriodNights / $totalNights;
                    
                    $firstPerNightPrice = round($detailOne['base_price_after_discount']/($bookingTotalNights), 2);
                    $firstBasePriceAfterDiscount = $firstPerNightPrice*$firstPeriodNights;
                    
                    $firstPerNightPrice = round($detailOne['base_price']/($bookingTotalNights), 2);
                    $firstBasePrice = $firstPerNightPrice*$firstPeriodNights;
                    
                  
                    $firstExtraGuestCharge = 0.00;
                    if($detailOne['extra_guest_charge'] > 0){
                        $firstExtraGuestChargePerNight = round($detailOne['extra_guest_charge']/($bookingTotalNights), 2);
                        $firstExtraGuestCharge = $firstExtraGuestChargePerNight*$firstPeriodNights;
                    }
                    
                    $firstDiscountAmount = 0.00;
                    if($detailOne['discount_amount'] > 0){
                        $firstDiscountAmountPerNight = round($detailOne['discount_amount']/($bookingTotalNights), 2);
                        $firstDiscountAmount = $firstDiscountAmountPerNight*$firstPeriodNights;
                    }
                    
                    $firstTaxAmountPerNight =  round($detailOne['tax_amount']/($bookingTotalNights), 2);
                    $firstTaxAmount = $firstTaxAmountPerNight*$firstPeriodNights;
                    
                    $firstPayableAmountPerNight =  round($detailOne['payable_amount']/($bookingTotalNights), 2);
                    $firstPayableAmount = $firstPayableAmountPerNight*$firstPeriodNights;
                    
                    $firstComissionAmount = 0.00;
                    if($detailOne['commission'] > 0){
                        $firstComissionPerNight = round($detailOne['commission']/($bookingTotalNights), 2);
                        $firstComissionAmount = $firstComissionPerNight*$firstPeriodNights;
                    }
                    
                    $firstBalanceAmount = 0.00;
                    if($detailOne['balance'] > 0){
                        $firstBalancePerNight = round($detailOne['balance']/($bookingTotalNights), 2);
                        $firstBalanceAmount = $firstBalancePerNight*$firstPeriodNights;
                    }
                    
                    
                    $firstPaidAmount = 0.00;
                    if($detailOne['paid'] > 0){
                        $firstPaidPerNight = round($detailOne['paid']/($bookingTotalNights), 2);
                        $firstPaidAmount = $firstPaidPerNight*$firstPeriodNights;
                    }
                    
                    
                    $firstTcsAmount = 0.00;
                    if($detailOne['tcs'] > 0){
                        $firstTcsPerNight = round($detailOne['tcs']/($bookingTotalNights), 2);
                        $firstTcsAmount = $firstTcsPerNight*$firstPeriodNights;
                    }
                    
                    $firstTdsAmount = 0.00;
                    if($detailOne['tds'] > 0){
                        $firstTdsPerNight = round($detailOne['tds']/($bookingTotalNights), 2);
                        $firstTdsAmount = $firstTdsPerNight*$firstPeriodNights;
                    }
                    
            
                    // First booking (checkin to end of month)
                    $firstDetailOne = $detailOne;
                    $firstDetailOne['checkin_date'] = $checkinDate;
                    $firstDetailOne['checkout_date'] = $splitDateStr;
                    $firstDetailOne['base_price'] = $firstBasePrice;
                    $firstDetailOne['extra_guest_charge'] = $firstExtraGuestCharge;
                    $firstDetailOne['discount_amount'] = $firstDiscountAmount;
                    $firstDetailOne['base_price_after_discount'] = $firstBasePriceAfterDiscount;
                    $firstDetailOne['tax_amount'] = $firstTaxAmount;
                    $firstDetailOne['payable_amount'] = $firstPayableAmount;
                    $firstDetailOne['commission'] = $firstComissionAmount;
                    $firstDetailOne['total_due'] = $firstPayableAmount;
                    $firstDetailOne['paid'] = $firstPaidAmount;
                    $firstDetailOne['balance'] = $firstBalanceAmount;
                    $firstDetailOne['booking_id'] = $value->booking_id; 
    
                    // Recalculate tax for first period
                    if ($bookingDate < '2025-09-22') {
                        $firstDetailOne['tax'] = $firstPerNightPrice > 7500 ? '18%' : '12%';
                    }
                    else {
                        $firstDetailOne['tax'] = $firstPerNightPrice > 7500 ? '18%' : '5%';
                    }
                    $firstDetailOne['tax_amount'] = $firstTaxAmount;
                    $firstDetailOne['tcs'] = $firstTcsAmount;
                    $firstDetailOne['tds'] = $firstTdsAmount;
                    
                    // Second booking (start of next month to checkout)
                    $secondDetailOne = $detailOne;
                    
                    
                    $firstPeriodNights = $secondPeriodNights -1 ;
                    
                    
                    $firstPerNightPrice = round($detailOne['base_price_after_discount']/($bookingTotalNights), 2);
                    $firstBasePriceAfterDiscount = $firstPerNightPrice*$firstPeriodNights;
                    
                    $firstPerNightPrice = round($detailOne['base_price']/($bookingTotalNights), 2);
                    $firstBasePrice = $firstPerNightPrice*$firstPeriodNights;
                    
                    
                    $firstExtraGuestCharge = 0.00;
                    if($detailOne['extra_guest_charge'] > 0){
                        $firstExtraGuestChargePerNight = round($detailOne['extra_guest_charge']/($bookingTotalNights), 2);
                        $firstExtraGuestCharge = $firstExtraGuestChargePerNight*$firstPeriodNights;
                    }
                    
                    $firstDiscountAmount = 0.00;
                    if($detailOne['discount_amount'] > 0){
                        $firstDiscountAmountPerNight = round($detailOne['discount_amount']/($bookingTotalNights), 2);
                        $firstDiscountAmount = $firstDiscountAmountPerNight*$firstPeriodNights;
                    }
                    
                    $firstTaxAmountPerNight =  round($detailOne['tax_amount']/($bookingTotalNights), 2);
                    $firstTaxAmount = $firstTaxAmountPerNight*$firstPeriodNights;
                    
                    $firstPayableAmountPerNight =  round($detailOne['payable_amount']/($bookingTotalNights), 2);
                    $firstPayableAmount = $firstPayableAmountPerNight*$firstPeriodNights;
                    
                    $firstComissionAmount = 0.00;
                    if($detailOne['commission'] > 0){
                        $firstComissionPerNight = round($detailOne['commission']/($bookingTotalNights), 2);
                        $firstComissionAmount = $firstComissionPerNight*$firstPeriodNights;
                    }
                    
                    $firstBalanceAmount = 0.00;
                    if($detailOne['balance'] > 0){
                        $firstBalancePerNight = round($detailOne['balance']/($bookingTotalNights), 2);
                        $firstBalanceAmount = $firstBalancePerNight*$firstPeriodNights;
                    }
                    
                    
                    $firstPaidAmount = 0.00;
                    if($detailOne['paid'] > 0){
                        $firstPaidPerNight = round($detailOne['paid']/($bookingTotalNights), 2);
                        $firstPaidAmount = $firstPaidPerNight*$firstPeriodNights;
                    }
                    
                    
                    $firstTcsAmount = 0.00;
                    if($detailOne['tcs'] > 0){
                        $firstTcsPerNight = round($detailOne['tcs']/($bookingTotalNights), 2);
                        $firstTcsAmount = $firstTcsPerNight*$firstPeriodNights;
                    }
                    
                    $firstTdsAmount = 0.00;
                    if($detailOne['tds'] > 0){
                        $firstTdsPerNight = round($detailOne['tds']/($bookingTotalNights), 2);
                        $firstTdsAmount = $firstTdsPerNight*$firstPeriodNights;
                    }
            
                    $secondDetailOne['checkin_date'] = (new DateTime($splitDateStr))->modify('+1 day')->format('Y-m-d');
                    $secondDetailOne['checkout_date'] = $checkoutDate;
                    $secondDetailOne['base_price'] = $firstBasePrice;
                    $secondDetailOne['extra_guest_charge'] = $firstExtraGuestCharge;
                    $secondDetailOne['discount_amount'] = $firstDiscountAmount;
                    $secondDetailOne['base_price_after_discount'] = $firstBasePriceAfterDiscount;
                    $secondDetailOne['tax_amount'] = $firstTaxAmount;
                    $secondDetailOne['payable_amount'] = $firstPayableAmount;
                    $secondDetailOne['commission'] = $firstComissionAmount;
                    $secondDetailOne['total_due'] = $firstPayableAmount;
                    $secondDetailOne['paid'] = $firstPaidAmount;
                    $secondDetailOne['balance'] = $firstBalanceAmount;
                    $secondDetailOne['booking_id'] = $value->booking_id; // Unique booking ID for second part
                    // Recalculate tax for second period
                   
                    if ($bookingDate < '2025-09-22') {
                        $secondDetailOne['tax'] = $firstPerNightPrice > 7500 ? '18%' : '12%';
                    }
                    else {
                        $secondDetailOne['tax'] = $firstPerNightPrice > 7500 ? '18%' : '5%';
                    }
                    $secondDetailOne['tax_amount'] = $firstTaxAmount;
                    $secondDetailOne['tcs'] = $firstTcsAmount;
                    $secondDetailOne['tds'] = $firstTdsAmount;
                    
                    $firstPerNightPrice = round($detailOne['base_price']/($bookingTotalNights), 2);
                    $firstBasePrice = $firstPerNightPrice*$firstPeriodNights;
                    
                    
                    $detailOneSplit = $detailTwoSplit = $detailTwo;
                    
                    
                   
                    if($detailOneSplit['payment_amount1']> 0 ){
                        $firstPerNightPrice = round($detailOneSplit['payment_amount1']/($bookingTotalNights), 2);
                        $detailOneSplit['payment_amount1'] = $firstPerNightPrice*$firstPeriodNightsSplit;
                    }
                    
                    if($detailOneSplit['payment_amount2']> 0 ){
                        $firstPerNightPrice = round($detailOneSplit['payment_amount2']/($bookingTotalNights), 2);
                        $detailOneSplit['payment_amount2'] = $firstPerNightPrice*$firstPeriodNightsSplit;
                    }
                    
                    if($detailOneSplit['payment_amount3']> 0 ){
                        $firstPerNightPrice = round($detailOneSplit['payment_amount3']/($bookingTotalNights), 2);
                        $detailOneSplit['payment_amount3'] = $firstPerNightPrice*$firstPeriodNightsSplit;
                    }
                    
                    if($detailOneSplit['payment_amount4']> 0 ){
                        $firstPerNightPrice = round($detailOneSplit['payment_amount4']/($bookingTotalNights), 2);
                        $detailOneSplit['payment_amount4'] = $firstPerNightPrice*$firstPeriodNightsSplit;
                    }
                    
                    //---second split-----//
                    
                 
                    if($detailTwoSplit['payment_amount1']> 0 ){
                        $firstPerNightPrice = round($detailTwoSplit['payment_amount1']/($bookingTotalNights), 2);
                     
                        $detailTwoSplit['payment_amount1'] = $firstPerNightPrice*$firstPeriodNights;
                    }
                    
                  
                    
                    if($detailTwoSplit['payment_amount2']> 0 ){
                        $firstPerNightPrice = round($detailTwoSplit['payment_amount2']/($bookingTotalNights), 2);
                        $detailTwoSplit['payment_amount2'] = $firstPerNightPrice*$firstPeriodNights;
                    }
                    
                    if($detailTwoSplit['payment_amount3']> 0 ){
                        $firstPerNightPrice = round($detailTwoSplit['payment_amount3']/($bookingTotalNights), 2);
                        $detailTwoSplit['payment_amount3'] = $firstPerNightPrice*$firstPeriodNights;
                    }
                    
                    if($detailTwoSplit['payment_amount4']> 0 ){
                        $firstPerNightPrice = round($detailTwoSplit['payment_amount4']/($bookingTotalNights), 2);
                        $detailTwoSplit['payment_amount4'] = $firstPerNightPrice*$firstPeriodNights;
                    }
                    
                    // Add both bookings to finalData
                    $finalData[] = array_merge($firstDetailOne, $detailOneSplit);
                    $finalData[] = array_merge($secondDetailOne, $detailTwoSplit);
                }
                else {
                    // If one period has zero nights, add original booking
                    
                    if(isset($detailOne)){
                        $finalData[] = array_merge($detailOne, $detailTwo);
                    }
                    
                }
            }
            else {
                // Booking within same month, add as is
                
                if(isset($detailOne)){
                   $finalData[] = array_merge($detailOne, $detailTwo);
                }
                
            }
        }
     
      
        $finalData = array_map(function ($row) {
            if (in_array($row['channel'], [
                'PMS', 'Travel Agent', 'Repeat Guest', 'Reference',
                'Website Direct', 'Website Inquiry', 'Meta Ads',
                'HyperGuest', 'Instagram', 'Website'
            ])) {
                $row['tcs'] = '';
                $row['tds'] = '';
            }
            return $row;
        }, $finalData); 
        
        $finalData = array_values($finalData);
        
         if (isset($checkin_date) && isset($checkout_date) && $checkin_date != '' && $checkout_date != '') {
            $filteredData = array_filter($finalData, function ($row) use ($reqParameter, $checkin_date, $checkout_date) {
                $createdAt = DateTime::createFromFormat('j F Y h:i:A', $row['created_at']);

                $cdate = $createdAt->format('Y-m-d');
                
               
                $rowCheckin = new DateTime($row['checkin_date']);
                $rowCheckout = new DateTime($row['checkout_date']);
                $filterCheckin = new DateTime($checkin_date);
                $filterCheckout = new DateTime($checkout_date);
               
                if ($reqParameter->searchtype == 'checkin') {
                    // Check if booking period overlaps with filter period
                    return $rowCheckin <= $filterCheckout && $rowCheckin >= $filterCheckin;
                }
                else{
                    return $createdAt >= $filterCheckin && $createdAt <= $filterCheckout;
                }
                return true; // Include row if no specific searchtype condition
            });
            
            $filteredData = array_map(function ($row) {
                $row['checkin_date'] = date('d F Y', strtotime($row['checkin_date']));
                $row['checkout_date'] = date('d F Y', strtotime($row['checkout_date']));
                
              
                return $row;
            }, $filteredData);

            // Reset array keys to ensure sequential indexing
            $finalData = array_values($filteredData);
        }
        
      
        $finalData = array_map(function ($row) {
            $row['checkin_date'] = date('d F Y', strtotime($row['checkin_date']));
            $row['checkout_date'] = date('d F Y', strtotime($row['checkout_date']));
            $row['tax'] = $row['tax'] == '%'?'':$row['tax'];
            
            $row['base_price'] = $row['channel'] == 'RU'?'0':$row['base_price'];
          
                
            return $row;
        }, $finalData); 
        
        $finalData = array_values($finalData);
        $totals = [
            'base_price' => 0,
            'extra_guest_charge' => 0,
            'discount_amount' => 0,
            'base_price_after_discount' => 0,
            'tax_amount' => 0,
            'tcs' => 0,
            'tds' => 0,
            'payable_amount' => 0,
            'commission' => 0,
            'total_due' => 0,
            'paid' => 0,
            'balance' => 0,
            'payment_amount1' => 0,
            'payment_amount2' => 0,
            'payment_amount3' => 0,
            'payment_amount4' => 0,
        ];
        
        foreach ($finalData as $row) {
            foreach ($totals as $key => $val) {
                if (isset($row[$key]) && is_numeric($row[$key])) {
                    $totals[$key] += $row[$key];
                }
            }
        }
        
        $totalRow = [
            'booking_id' => '',
            'ru_property_id' => '',
            'home_name' => '',
            'internal_name' => '',
            'location' => '',
            'created_by_name' => '',
            'created_at' => '',
            'checkin_date' => '',
            'checkout_date' => '',
            'guest_email_id' => '',
            'guest_name' => '',
            'guest_mobile_no' => '',
            'channel' => 'TOTAL',
            'base_price' => $totals['base_price'],
            'extra_guest_charge' => $totals['extra_guest_charge'],
            'discount_amount' => $totals['discount_amount'],
            'base_price_after_discount' => $totals['base_price_after_discount'],
            'tax' => '',
            'tax_amount' => $totals['tax_amount'],
            'tcs' => $totals['tcs'],
            'tds' => $totals['tds'],
            'payable_amount' => $totals['payable_amount'],
            'commission' => $totals['commission'],
            'total_due' => $totals['total_due'],
            'paid' => $totals['paid'],
            'balance' => $totals['balance'],
            'payment_amount1' => $totals['payment_amount1'],
            'payment_mode1' => '',
            'payment_date1' => '',
            'payment_amount2' => $totals['payment_amount2'],
            'payment_mode2' => '',
            'payment_date2' => '',
            'payment_amount3' => $totals['payment_amount3'],
            'payment_mode3' => '',
            'payment_date3' => '',
            'payment_amount4' => $totals['payment_amount4'],
            'payment_mode4' => '',
            'payment_date4' => '',
            'invoice_no' => '',
            'booking_status' => '',
        ];
        $finalData[] = $totalRow;
      
        $unitsQuery = TblHomeUnit::select('id', 'ru_property_id', 'unit_name')->whereNotNull('ru_property_id');
        $units = $this->propertyService->applyUserRoleFilter($unitsQuery)->get()
        ->map(function ($unit) {
            $unit->pType = 'unit';
            return $unit;
        });

        $multiUnitsQuery = TblHomeMultiUnit::select('id', 'ru_property_id', 'unit_name')->whereNotNull('ru_property_id');
        $multiUnits = $this->propertyService->applyUserRoleFilter($multiUnitsQuery)->get()
        ->map(function ($unit) {
            $unit->pType = 'multiunit';
            return $unit;
        });
          
          
        $finalData = collect($finalData);
        
        //add- paginator result here
        
        $propertyList = $units->concat($multiUnits);
        return view('pms.report.sale-report', [
            'list' => collect($finalData),
            'propertyList' => $propertyList,
            'isLoading' => false,
            'pagination' => $paginatedBookings
        ]);
    }


    public function saleReportExportFile(Request $request){
         //dd($request->all());
        return  Excel::download(new SaleReportExport($request->all()), 'salereport.xlsx');
    }


     public function salePoliceVerification(Request $request){
       return view('pms.report.police-verification');
    }


    public function policeVerificationReport(Request $request){
        try{
            $list = PropertyBooking::query()
                ->when(isset($request->property_id), function ($query) use ($request) {
                    return $query->where('property_id', $request->property_id);
                })
                ->leftJoin('tbl_homes', 'tbl_homes.id', '=', 'property_bookings.property_id')->with('paymentRequests')
                ->orderBy('property_bookings.created_at', 'desc')
                ->get(['tbl_homes.home_name', 'tbl_homes.home_type', 'tbl_homes.state', 'tbl_homes.location', 'property_bookings.*']);
            $finalData = array();
            foreach($list as $key=>$value){
                $guest_detail = $value->customer_detail;
                $detail = array();

                $name = $guest_detail['first_name'].' '.$guest_detail['last_name'];
                $email = $guest_detail['email'];
                $mobile_no = $guest_detail['mobile_number'];
                $detail['guest_name'] = $guest_detail['first_name'].' '.$guest_detail['last_name'];
                $detail['guest_email_id'] = $guest_detail['email'];
                $detail['guest_mobile_no'] = $guest_detail['mobile_number'];
                $detail['checkin_date'] = $value->checkin_date;
                $detail['checkout_date'] = $value->checkout_date;

                if(isset($request->name) || isset($request->email) || isset($request->mobile_no)){
                    if(isset($request->name)  && !isset($request->email) && !isset($request->email)){
                        if(str_contains(strtolower($name), strtolower($request->name))){
                            array_push($finalData, $detail);
                        }
                    }
                    if(isset($request->email) && !isset($request->name) && !isset($request->mobile_no)){
                        if($email !=[]){
                            if(str_contains($email, $request->email)){
                                array_push($finalData, $detail);
                            }
                        }
                    }
                    if(isset($request->mobile_no) && !isset($request->name) && !isset($request->email)){
                        if(str_contains($mobile_no, $request->mobile_no)){
                            array_push($finalData, $detail);
                        }
                    }
                    if(isset($request->name) && isset($request->email) && !isset($request->mobile_no)){
                        if($email !=[]){
                            if(str_contains(strtolower($name), strtolower($request->name)) && str_contains($email, $request->email)){
                                array_push($finalData, $detail);
                            }
                        }
                    }
                    if(!isset($request->name) && isset($request->email) && isset($request->mobile_no)){
                        if($email !=[]){
                            if(str_contains(strtolower($email), strtolower($request->email)) && str_contains(strtolower($mobile_no), strtolower($request->mobile_no))){
                                array_push($finalData, $detail);
                            }
                        }
                    }

                    if(isset($request->name) && !isset($request->email) && isset($request->mobile_no)){
                        if(str_contains(strtolower($name), strtolower($request->name)) && str_contains(strtolower($mobile_no), strtolower($request->mobile_no))){
                            array_push($finalData, $detail);
                        }

                    }

                    if(isset($request->name) && isset($request->email) && isset($request->mobile_no)){
                        if($email !=[]){
                            if(str_contains(strtolower($name), strtolower($request->name)) && str_contains(strtolower($email), strtolower($request->email)) && str_contains(strtolower($mobile_no), strtolower($request->mobile_no))){
                                array_push($finalData, $detail);
                            }
                        }
                    }
                }
                else{
                    array_push($finalData, $detail);
                }
            }
            return response()->json([
                'status'=>true,
                'data'=>$finalData,
                'message' => 'Booking Enquiry Listed Successfully.'
            ], 200);
        }
        catch(Exception $e){
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function policeVerificationExport(Request $request){
        return Excel::download(new PoliceVerificationReport($request->all()), 'policereport.xlsx');
    }
    
    
    
    


//  public function PropertyBillingReportList(Request $request){
//         $req = $request->all();

//         // Selected month
//         $selectedMonth = isset($req['month_drop_down']) && $req['month_drop_down'] != ''
//             ? date('Y-m-01', strtotime($req['month_drop_down']))
//             : date('Y-m-01');

//         $monthStart = Carbon::parse($selectedMonth)->startOfMonth();
//         $monthEnd   = Carbon::parse($selectedMonth)->endOfMonth();
//         $currentDate = Carbon::now();

//         $units = TblHomeUnit::select('id', 'ru_property_id','is_published_date', 'unit_name', 'ru_status')->whereNotNull('ru_property_id')->get();
//         $units = $units->map(function ($unit) use ($monthStart, $monthEnd, $currentDate, $selectedMonth) {
//             if($unit->is_published_date <=  $selectedMonth){
//                     if($selectedMonth < $currentDate->format('Y-m-01')){
//                         $count = Carbon::parse($selectedMonth)->diffInDays($monthEnd) + 1;
//                     }
//                     else{
//                         $count = $currentDate->diffInDays($monthStart) + 1;
//                     }
                    
//                     $logs = TblPropertyPublishLog::where('property_id', $unit->id)->where('pType', $unit->pType)->get();
//                     $countDaysPublished = 0;
//                     foreach($logs as $log){
//                         $adate1 = Carbon::parse($log->adate1);
//                         $adate2 = Carbon::parse($log->adate2);
//                         if($adate1 != $adate2){
//                             if($adate1->greaterThan($monthEnd) || $adate2->lessThan($monthStart)){
//                                 continue;
//                             }
//                             if(empty($log->adate2)){
//                                 $countDaysPublished += Carbon::now()->diffInDays($adate1);
//                             }
//                             else{
//                                 $start = $adate1->lessThan($monthStart) ? $monthStart : $adate1;
//                                 $end = $adate2->greaterThan($monthEnd) ? $monthEnd : $adate2;
//                                 $countDaysPublished += $end->diffInDays($start)-1;
//                             }
//                         }
//                         else{
//                             $countDaysPublished += 0;
//                         }    
//                     }
//                     $unit->days_published_in_month = $count - $countDaysPublished;
//                 }
//                 else{
//                     $unit->days_published_in_month = 0;
//                 }        
//             return $unit;
//         });
 
//         $multiUnits = collect([]);
//         $propertyList = $units->concat($multiUnits)->sortByDesc('id')->values();

//         // Pagination
//         $perPage = 100;
//         $currentPage = request()->get('page', 1);
//         $pagedData = $propertyList->forPage($currentPage, $perPage);

//         $items = new LengthAwarePaginator(
//             $pagedData,
//             $propertyList->count(),
//             $perPage,
//             $currentPage,
//             ['path' => request()->url(), 'query' => request()->query()]
//         );

//         return view('pms.report.property-billing', compact('items', 'selectedMonth'));
//     }



public function PropertyBillingReportList(Request $request)
{
    
    $selectedMonth = $request->month_drop_down
        ? Carbon::parse($request->month_drop_down)->startOfMonth()
        : Carbon::now()->startOfMonth();

    $monthStart = $selectedMonth->copy()->startOfMonth();
    $monthEnd   = $selectedMonth->copy()->endOfMonth();
    $today      = Carbon::now()->startOfDay(); // Today at 00:00

    $properties = TblHomeUnit::select('id', 'ru_property_id', 'is_published_date', 'unit_name', 'ru_status')
        ->whereNotNull('ru_property_id')->orderBy('id', 'DESC')
        ->get();

    $items = [];

    foreach ($properties as $property) {
        $publishedDate = $property->is_published_date 
            ? Carbon::parse($property->is_published_date)->startOfDay() 
            : null;

        
        if (!$publishedDate || $publishedDate->greaterThan($monthEnd)) {
            $property->days_published_in_month = 0;
            $items[] = $property;
            continue;
        }

      
        $effectiveStart = $publishedDate->greaterThan($monthStart) ? $publishedDate : $monthStart;

        
        $previousLog = TblPropertyPublishLog::where('property_id', $property->id)
            ->where('activity_date', '<', $effectiveStart)
            ->orderBy('activity_date', 'desc')
            ->first();

        $lastStatus = $previousLog ? $previousLog->status : 1; 
        $lastChangeDate = $effectiveStart->copy();
        $totalDays = 0;

       
        $logs = TblPropertyPublishLog::where('property_id', $property->id)
            ->where('activity_date', '>=', $effectiveStart)
            ->where('activity_date', '<=', $monthEnd)
            ->orderBy('activity_date')
            ->get();

        
        foreach ($logs as $log) {
            $from = Carbon::parse($lastChangeDate)->startOfDay();
            $to   = Carbon::parse($log->activity_date)->startOfDay();

            if ($lastStatus == 1) {
                $days = $from->diffInDays($to) + 1;
                if ($from->isSameDay($to)) $days = 1;
                $totalDays += $days;
            }

            $lastStatus = $log->status;
            $lastChangeDate = $log->activity_date;
        }

        $finalEnd = ($selectedMonth->isCurrentMonth()) ? $today : $monthEnd;

        if ($lastStatus == 1) {
            $from = Carbon::parse($lastChangeDate)->startOfDay();
            $to   = $finalEnd;

            $days = $from->diffInDays($to) + 1;
            if ($from->isSameDay($to)) $days = 1;
            $totalDays += $days;
        }

        // Cap at possible days
        $possibleDays = $effectiveStart->diffInDays($finalEnd) + 1;
        $totalDays = min($totalDays, $possibleDays);

        $property->days_published_in_month = $totalDays;
        $items[] = $property;
        
    }

    return view('pms.report.property-billing', compact('items', 'selectedMonth'));
}



}