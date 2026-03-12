<?php

namespace App\Exports;

use App\Models\PropertyBooking;
use App\Models\PropertyBookingPaymentRequest;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use App\helper\MasterHelper;
use Carbon\Carbon;
use DB;
use DateTime;

class SaleReportExport implements FromCollection, WithHeadings, WithStyles, WithColumnFormatting{
   // use Exportable;

    protected $request;
    public $data;

    public function __construct($request){
        $this->request = $request;
    }

    public function collection(){
        $reqParameter = (object) $this->request;
        
        $checkin_date = null;
        $checkout_date = null;
        
        if (!empty($reqParameter->searchDateRange) && str_contains($reqParameter->searchDateRange, ' to ')) {
            [$from, $to] = explode(' to ', $reqParameter->searchDateRange);
        
            try {
                $checkin_date = \Carbon\Carbon::createFromFormat('d/m/Y', trim($from))->format('Y-m-d');
                $checkout_date = \Carbon\Carbon::createFromFormat('d/m/Y', trim($to))->format('Y-m-d');
            } catch (\Exception $e) {
                $checkin_date = null;
                $checkout_date = null;
            }
        }
        
        
        
        
        
        //$reqParameter->booking_id = '145031551';
        $list = PropertyBooking::query()
            ->when(isset($reqParameter->searchChannel) && $reqParameter->searchChannel != '' && $reqParameter->searchChannel != 'All', function ($query) use ($reqParameter) {
                return $query->where('channel', $reqParameter->searchChannel);
            })
            ->when(isset($reqParameter->searchPaymentStatus) && $reqParameter->searchPaymentStatus != '' && $reqParameter->searchPaymentStatus != 'All', function ($query) use ($reqParameter) {
                return $query->where('property_booking_status', $reqParameter->searchPaymentStatus);
            })
            ->when(isset($reqParameter->searchPropertyId) && $reqParameter->searchPropertyId != '' && $reqParameter->searchPropertyId != 'All', function ($query) use ($reqParameter) {
                return $query->where('property_id', $reqParameter->searchPropertyId);
            })
            ->when(isset($reqParameter->booking_id) && $reqParameter->booking_id != '', function ($query) use ($reqParameter) {
                return $query->where('booking_id', $reqParameter->booking_id);
            })
            ->when(!empty($reqParameter->group_id) && $reqParameter->group_id != 'All', function ($query) use ($reqParameter) {
                $propertyIds = DB::table('tbl_home_groups')->whereNull('deleted_at')->where('group_id', $reqParameter->group_id)->pluck('home_id'); 
                return $query->whereIn('property_bookings.property_id', $propertyIds);
            })
            ->when(isset($checkin_date) && isset($checkout_date) && $checkin_date != '' && $checkout_date != '', function ($query) use ($reqParameter, $checkin_date,$checkout_date) {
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
            ->get(['tbl_homes.unit_name as home_name', 'tbl_homes.ru_property_id', 'tbl_homes.home_type', 'tbl_homes.state', 'tbl_homes.location', 'property_bookings.*']);
        
      
        $finalData = [];
        foreach ($list as $value) {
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
                    //$basePrice = round($date_difference_count * $value->per_night_price);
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
            if ($value->channel == 'MakeMyTrip' && !$value->created_by_name) {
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
                       
                        'location' => $value->location,
                       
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
                       
                        'location' => $value->location,
                       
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
                        
                        'location' => $value->location,
                        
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
                   
                    'location' => $value->location,
                   
                    'created_at' => $value->created_at,
                    'checkin_date' => $value->checkin_date,
                    'checkout_date' => $value->checkout_date,
                    'guest_email_id' => $guest_detail['email'],
                    'guest_name' => $guest_detail['first_name'] . ' ' . $guest_detail['last_name'],
                    'guest_mobile_no' => (string) $guest_detail['mobile_number'] . ' ',
                    'channel' => $value->channel,
                    'base_price' => $basePrice,
                     'website_markup' => $value->website_markup_price,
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
        
            if (!in_array($value->channel, ['Offline', 'Travel Agent', 'Repeat Guest', 'Reference', 'Website Direct', 'Website Inquiry', 'Meta Ads', 'Instagram'])) {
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
                    $finalData[] = array_merge($detailOne, $detailTwo);
                }
            }
            else {
                // Booking within same month, add as is
                $finalData[] = array_merge($detailOne, $detailTwo);
            }
        }
        
        $finalData = array_map(function ($row) {
            if (in_array($row['channel'], [
                'Offline', 'Travel Agent', 'Repeat Guest', 'Reference',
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
                $rowCheckin = new DateTime($row['checkin_date']);
                $rowCheckout = new DateTime($row['checkout_date']);
                $filterCheckin = new DateTime($checkin_date);
                $filterCheckout = new DateTime($checkout_date);
                $createdAt = DateTime::createFromFormat('j F Y h:i:A', $row['created_at']);
                $cdate = $createdAt->format('Y-m-d');
                
                if ($reqParameter->searchtype == 'checkin') {
                    // Check if booking period overlaps with filter period
                   // return $rowCheckin <= $filterCheckout && $rowCheckout >= $filterCheckin;
                   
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
            $row['base_price'] = $row['channel'] == 'RU'?'':$row['base_price'];
          
                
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
           
            'location' => '',
            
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
        //$finalData[] = $totalRow;
        return collect($finalData);
    }

  
    /**
     * Write code on Method
     *
     * @return response()
     */
     
    public function headings(): array{
        return [
          "Booking ID", "RU ID", "Property Name", "Location", "Booking Date", "Checkin Date", "Checkout Date",
          "Guest Email ID", "Guest Name", "Guest Mobile No.", "Channel", "Base Price", "Website Markup", "Extra Charges",
          "Discount", "Base price After Disc", "Tax", "Tax Amount", "TCS", "TDS", "Payable", "Commission", "Total Amount",
          "Paid", "Balance Amount", "Payment Amt. (1)", "Payment Mode (1)", "Payment Date (1)",
          "Payment Amt. (2)", "Payment Mode (2)", "Payment Date (2)",
          "Payment Amt. (3)", "Payment Mode (3)", "Payment Date (3)",
          "Payment Amt. (4)", "Payment Mode (4)", "Payment Date (4)",
          "Invoice No.", "Booking Status"
        ];
    }
    
   
    public function columnFormats(): array{
        return [
            'F' => NumberFormat::FORMAT_TEXT,
            'N' => NumberFormat::FORMAT_NUMBER_00,
            'O' => NumberFormat::FORMAT_NUMBER_00,
            'P' => NumberFormat::FORMAT_NUMBER_00,
            'Q' => NumberFormat::FORMAT_NUMBER_00,
            'S' => NumberFormat::FORMAT_NUMBER_00,
            'T' => NumberFormat::FORMAT_NUMBER_00,
            'U' => NumberFormat::FORMAT_NUMBER_00,
            'V' => NumberFormat::FORMAT_NUMBER_00,
            'W' => NumberFormat::FORMAT_NUMBER_00,
            'X' => NumberFormat::FORMAT_NUMBER_00,
            'Y' => NumberFormat::FORMAT_NUMBER_00,
            'Z' => NumberFormat::FORMAT_NUMBER_00,
            'AA' => NumberFormat::FORMAT_NUMBER_00,
            'AD' => NumberFormat::FORMAT_NUMBER_00,
            'AF' => NumberFormat::FORMAT_NUMBER_00,
        ];
    }

    public function styles(Worksheet $sheet){
        $sheet->getStyle('A1:AI1')->getFont()->setBold(true);
        $columns = array_merge(range('A', 'Z'), ['AA','AB','AC','AD','AE','AF','AG','AH','AI']);

        foreach ($columns as $col) {
            $sheet->getColumnDimension($col)->setWidth(30); // ya 50, jo chahiye
        }
        $sheet->getStyle('A1:AI' . $sheet->getHighestRow())
        ->getAlignment()
        ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
        ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        
        $lastRow = $sheet->getHighestRow();
      //  $sheet->getStyle("A{$lastRow}:AI{$lastRow}")->getFont()->setBold(true);
        return [];
    }
}
