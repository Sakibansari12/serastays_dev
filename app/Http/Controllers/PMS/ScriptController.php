<?php

namespace App\Http\Controllers\PMS;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Pagination\Paginator;

use Maatwebsite\Excel\Facades\Excel;
use App\Imports\BookingImport;
use Carbon\Carbon;
use ScssPhp\ScssPhp\Compiler;
use App\Services\PropertyService;
use URL;
use Carbon\CarbonPeriod;

use App\helper\MasterHelper;
use App\Models\TblHomeUnit;
use App\Models\RuPropertyPrice;
use App\Models\RuPropertyAvailability;
use App\Models\RuPropertyMinstay;
use App\Models\RuPropertyBlocked;
use App\Models\PropertyBooking;
use DateTime;

class ScriptController extends Controller{
    protected $propertyService;

    public function __construct(){
        $this->propertyService = new PropertyService();
    }

    
    public function index(Request $request){
        set_time_limit(0);
        $properties = TblHomeUnit::whereNotNull('ru_property_id')->where('id', '67')->get(['id', 'ru_property_id']);
       
        foreach($properties as $property){
            $priceDetail = RuPropertyPrice::where('ru_property_id', $property->ru_property_id)->orderBy('id', 'desc')->first();
            $avaliabilityDetail = RuPropertyAvailability::where('ru_property_id', $property->ru_property_id)->orderBy('id', 'desc')->first();
            $minstayDetail = RuPropertyMinstay::where('ru_property_id', $property->ru_property_id)->orderBy('id', 'desc')->first();
            
          
            $dateTo = '2026-06-31';
            
            if($minstayDetail){
                
                
                
                $dateFrom = $minstayDetail->minstay_date;
                $start = strtotime($dateFrom);
                $end = strtotime($dateTo);
                for ($i = $start; $i <= $end; $i = strtotime('+1 day', $i)) {
                    $price_date = date('Y-m-d', $i);
                    
                    $minstayDetail = [
                            'is_minstay_count' => 2,
                            'home_id' => $property->id,
                            'type' => 'unit',
                            'minstay_date' => $price_date,
                            'ru_property_id' => $property->ru_property_id,
                        ];
                        
                        
                  
                    RuPropertyMinstay::updateOrCreate(
                        [
                            'ru_property_id' => $property->ru_property_id,
                            'minstay_date' => $price_date,
                        ],
                        $minstayDetail  
                    );
                }
                
                $minStayXml = "<Push_PutAvbUnits_RQ>
                        <Authentication>
                        <UserName>".config('ru.RU_USER_NAME')."</UserName>
                        <Password>".config('ru.RU_PASSWORD')."</Password>
                        </Authentication>
                        <MuCalendar PropertyID='".$property->ru_property_id."'>
                        <Date From='".$dateFrom."' To='".$dateTo."'>
                            <U>1</U>
                            <MS>2</MS>
                            <C>4</C>
                        </Date>
                        </MuCalendar>
                    </Push_PutAvbUnits_RQ>";
                $ruResponse = MasterHelper::makeXmlRequest($minStayXml);
                
            }
            if($priceDetail){
                $dateFrom = $priceDetail->price_date;
                
                $start = strtotime($dateFrom);
                $end = strtotime($dateTo);
    
                for ($i = $start; $i <= $end; $i = strtotime('+1 day', $i)) {
                    $price_date = date('Y-m-d', $i);
    
                    RuPropertyPrice::updateOrCreate(
                        [
                            'ru_property_id' => $property->ru_property_id,
                            'price_date' => $price_date,
                        ],
                        [
                            'price' => $priceDetail->price,
                            'property_id' => $property->id,
                            'type' => 'unit',
                            'price_date' => $price_date,
                             'ru_property_id' => $property->ru_property_id,
                        ]
                    );
                }
                
                $priceXml = "<Push_PutPrices_RQ>
                        <Authentication>
                        <UserName>".config('ru.RU_USER_NAME')."</UserName>
                        <Password>".config('ru.RU_PASSWORD')."</Password>
                        </Authentication>
                        <Prices PropertyID='".$property->ru_property_id."'>
                        <Season DateFrom='".$dateFrom."' DateTo='".$dateTo."'>
                            <Price>".$priceDetail->price."</Price>
                            <Extra>0</Extra>
                        </Season>
                        </Prices>
                </Push_PutPrices_RQ>";
                $ruPropertyPriceResponse = MasterHelper::makeXmlRequest($priceXml);
                
            }
            
            if($avaliabilityDetail){
                $dateFrom = $avaliabilityDetail->avaliability_date;
                $start = strtotime($dateFrom);
                $end = strtotime($dateTo);
                for ($i = $start; $i <= $end; $i = strtotime('+1 day', $i)) {
                    $price_date = date('Y-m-d', $i);
    
                    RuPropertyAvailability::updateOrCreate(
                        [
                            'ru_property_id' => $property->ru_property_id,
                            'availability_date' => $price_date,
                        ],
                        [
                            'is_available' => 'yes',
                            'property_id' => $property->id,
                            'type' => 'unit',
                            'availability_date' => $price_date,
                             'ru_property_id' => $property->ru_property_id,
                        ]
                    );
                }
                
                $xmlAvaliability = "<Push_PutAvbUnits_RQ>
                    <Authentication>
                        <UserName>".config('ru.RU_USER_NAME')."</UserName>
                        <Password>".config('ru.RU_PASSWORD')."</Password>
                    </Authentication>
                    <MuCalendar PropertyID='".$property->ru_property_id."'>
                        <Date From='".$dateFrom."' To='".$dateTo."'>
                            <U>1</U>
                            <C>4</C>
                        </Date>
                    </MuCalendar>
                </Push_PutAvbUnits_RQ>";
                $ruResponse = MasterHelper::makeXmlRequest($xmlAvaliability);
                
            }
            
            
            
        }
        
        dd('done');
        
    }
    
    
    public function importBookingFromFileForm(Request $request){
        
       return view('pms.import-booking');
    }
    
    
    public function importBookingFromFileSave(Request $request){
        set_time_limit(0);
        $request->validate([
            'old_ru_property_id' => 'required|numeric',
            'new_ru_property_id' => 'required|numeric',
            'file' => 'required',
        ]);

        Excel::import(
            new BookingImport($request->all()),
            $request->file('file')
        );
        return response()->json(['success' => true, 'message' => 'Data imported successfully!']);
    }
    
    
    public function syncPriceInRu(Request $request){
        try {
            set_time_limit(0);
            
            
            $units= TblHomeUnit::whereNotNull('ru_property_id')->get();
            foreach($units  as $unit){
                $listingId = $unit->ru_property_id;
                $priceSeasonsXml = '';
                $data = RuPropertyPrice::where('ru_property_id', $listingId)->whereDate('price_date', '>=', now()->toDateString())->get();
                foreach ($data as $row) {
                    $date = $row->price_date;
                    $price = $row->price;
                    $priceSeasonsXml .= "
                    <Season DateFrom='{$date}' DateTo='{$date}'>
                        <Price>{$price}</Price>
                        <Extra>0</Extra>
                    </Season>";
                }
                if ($priceSeasonsXml) {
                    $priceXml = "
                    <Push_PutPrices_RQ>
                        <Authentication>
                            <UserName>" . config('ru.RU_USER_NAME') . "</UserName>
                            <Password>" . config('ru.RU_PASSWORD') . "</Password>
                        </Authentication>
                        <Prices PropertyID='{$listingId}'>
                            {$priceSeasonsXml}
                        </Prices>
                    </Push_PutPrices_RQ>";
                    
                    
                    $res = MasterHelper::makeXmlRequest($priceXml);
              
                }
            }
            
            return response()->json(['success' => true]);
    
        } catch (\Exception $e) {
            Log::error('RU Sync Failed', [
                'listing_id' => $request['listing_id'] ?? null,
                'error' => $e->getMessage()
            ]);
    
            return response()->json(['success' => false]);
        }
    }
    
    
    public function asignBookingIds(){
        $propertyBookings = PropertyBooking::with('property')->where('property_booking_status', '!=', 'Canceled')->where(DB::raw('DATE(created_at)'), '>=', date('Y-m-01'))->get();        
        foreach($propertyBookings as $propertyBookingId) {
            $blocked = RuPropertyBlocked::where('date_from', date('Y-m-d', strtotime($propertyBookingId->checkin_date)))->where('date_to', date('Y-m-d', strtotime($propertyBookingId->checkout_date)))->where('property_id', $propertyBookingId->property_id)->first();
            if($blocked){
                if($blocked->booking_id == null){
                    $blocked->booking_id = $propertyBookingId->id;
                    $blocked->save();
                }
                
            }
            else{
                if($propertyBookingId->property){
                    $block = New RuPropertyBlocked();
                    $block->property_id = $propertyBookingId->property->id;
                    $block->ru_property_id = $propertyBookingId->property->ru_property_id;
                    $block->date_from = (new DateTime($propertyBookingId->checkin_date))->format('Y-m-d');
                    $block->date_to   = (new DateTime($propertyBookingId->checkout_date))->format('Y-m-d');
                    $block->type = 'unit';
                    $block->reason = "By Booking";
                    $block->save();  
                }
                            
            }
        }
        
        dd('done');
    }


  
}