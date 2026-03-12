<?php

namespace App\Imports;

use App\Models\PropertyBooking;
use App\Models\TblHomeUnit;
use App\Models\TblHomeMultiUnit;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Carbon\Carbon;

class BookingImport implements ToModel, WithHeadingRow{
    protected $request;

    public function __construct($params){
        $this->request = $params;
    }

    public function model(array $row){
        // Skip Leads
        
        if($row['property_id'] != $this->request['old_ru_property_id']){
            return null;
        }
        
        if (strtolower($row['status']) === 'lead') {
            return null;
        }

        // Find property
        $home = TblHomeUnit::where('ru_property_id', $this->request['new_ru_property_id'])->first();

        if (!$home) {
            $home = TblHomeMultiUnit::where('ru_property_id', $this->request['new_ru_property_id'])->first();
        }

        if (!$home) {
            return null; // property not found
        }

        // Parse dates
        $checkin  = $this->parseDate($row['check_in']);
        $checkout = $this->parseDate($row['check_out']);

        $noOfNights = Carbon::parse($checkin)->diffInDays(Carbon::parse($checkout));

        // Price
        $totalAmount = $this->parseAmount($row['total_price']);
        $perNight    = $noOfNights > 0 ? round($totalAmount / $noOfNights) : 0;

        $propertyBooking = [
            'location_id'            => $home->location_id,
            'property_id'            => $home->id,
            'pType'                  => $home->pType,
            'booking_id'             => $row['reservation_id'],
            'booking_status'         => 'paid',
            'booking_created_by'     => 'ru',
            'booking_from'           => 'ru',
            'ru_booking_status'      => 'Confirmed',
            'property_booking_status'=> 'Confirmed',
            'payment_status'         => 'Paid',
            'channel'                => $this->detectChannel($row['channel_name']),
            'customer_name'          => trim($row['guest_name'].' '.$row['guest_surname']),
            'customer_detail'        => json_encode([
                'first_name' => $row['guest_name'],
                'last_name'  => $row['guest_surname'] === 'not provided' ? '' : $row['guest_surname'],
                'email'      => $row['guest_email_address'],
                'mobile_number' => '',
                'country_code'  => '',
            ]),
            'checkin_date' => $checkin,
            'checkout_date' => $checkout,
            'no_of_nights' => $noOfNights,
            'no_of_adult'  => $row['number_of_guests'],
            'base_price' => $totalAmount,
            'total_amount'  => $totalAmount,
            'payable_amount' => $totalAmount,
            'paid_amount'            => $totalAmount,
            'per_night_price'        => $perNight,
            'ru_building_id'         => $home->ru_building_id,
        ];
        // Insert or Update (same as webhook)
        
        if($checkin < '2026-02-28'){
            $booking = PropertyBooking::where('booking_id', $row['reservation_id'])->first();
            if ($booking) {
                $booking->update($propertyBooking);
                return null;
            }
           
            blockPropertyAvailabilityInRu($home->ru_property_id, date('Y-m-d', strtotime($checkin)), date('Y-m-d', strtotime($checkout))); 
            return new PropertyBooking($propertyBooking);
        }    
    }

    // ---------------- Helpers ---------------- //

    private function parseDate($value){
        return Carbon::createFromFormat('n/j/Y', $value)->format('Y-m-d');
    }

    private function parseAmount($value){
        return (float) preg_replace('/[^0-9.]/', '', $value);
    }

    private function detectChannel($channel){
        if (str_contains(strtolower($channel), 'airbnb')) {
            return 'Airbnb';
        }
        if (str_contains(strtolower($channel), 'makemytrip')) {
            return 'MakeMyTrip';
        }

        return 'RU';
    }
}