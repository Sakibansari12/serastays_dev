
<style>
    .ulTab{list-style-type:none;margin:0;padding:0;overflow-x:auto}@media (max-width: 991.98px){.ulTab{display:-webkit-box;display:-ms-flexbox;display:flex}}.ulTab li{margin:10px 5px}.ulTab li button,.ulTab li a{border:0px;padding:10px 15px;background-color:#fff;width:100%;border-radius:6px!important;text-align:left;border:1px solid #0E0E0E;display:block;text-decoration:none}.ulTab li button.active,.ulTab li a.active{border:0px;padding:10px 15px;color:#fff;background-color:#0e0e0e}.ulTab li button[disabled],.ulTab li a[disabled]{opacity:1;color:#000}@media (max-width: 991.98px){.ulTab li button,.ulTab li a{white-space:nowrap}}
    .ulTab {
        display: block !important; /* Ensure the menu is always visible */
    }
    .datepicker__month-button{
        text-indent: 0px !important;
    }

    .datepicker__month-button .datepicker__month-button--prev{
    display: none;
    }
    .datepicker__month-button:after {
        background-repeat: no-repeat;
        background-position: center;
        float: left;
        text-indent: 0;
        content: "";
        width: 15px;
        height: 15px;
    }
    .datepicker__month-button--next:after{
        background-image: url(./right.svg);
        background-size: cover;
    }
    .datepicker__month-button--prev:after{
        background-image: url(./left.svg);
        background-size: cover;
    }
    .close-datepicker{
        border-radius: 2px;
        background-color: #15274C;
        border: none;
        -webkit-box-shadow: none;
        box-shadow: none;
        font-size: 10px;
        color: #fff;
        margin-top: 2px;
        margin-left: 8px;
        padding: 6px 13px;
        text-decoration: none;
        text-shadow: none;
        text-transform: uppercase;
    }
    .close-datepicker:hover{
        background-color: #002164;
        color: #fff;
    }
</style>

<div class="row modalCalendar" id="modalCalendar">
    <div class="search-location-properties mt-4 mb-4" id="search-form">
        <form id="searchFormId">
            <input type="hidden" id="locationId" name="locationId" value="{{ $properties->location_id }}">
            <input type="hidden" id="propertyId" name="propertyId" value="{{ $properties->id }}">
            <input type="hidden" id="bookingId" name="id" value="{{ $bookingId}}">
            <input type="hidden" id="per_night_price" name="per_night_price" value="{{ $properties->per_night_price }}">
            <input type="hidden" id="base_price" name="base_price" value="{{ $properties->base_price }}">

            <input type="hidden" id="pTypeBooking" name="pType" value="{{ $properties->pType}}">
            <div class="row gy-3 gx-2 gx-md-3">
                <div class="col-6 col-lg-6">
                    <div class="form-field mb-0">
                        <label for="checkInDate">Arrival<span class="text-danger">*</span></label>
                        <input type="date" id="checkInDate" name="check_in_date" class="form-control flatpickr" value="{{ $req['date_from'] }}">
                        <div class="invalid-feedback" id="checkInDateError" ></div>
                    </div>
                </div>
                <div class="col-6 col-lg-6">
                    <div class="form-field mb-0">
                        <label for="checkOutDate">Departure<span class="text-danger">*</span></label>
                        <input type="text" id="checkOutDate" name="check_out_date" class="form-control flatpickr" value="{{ $req['date_to'] }}">
                        <div class="invalid-feedback" id="checkOutDateError"></div>
                    </div>
                </div>

                <div class="col-12 col-lg-12">
                    <div class="row gx-2 gy-3 g-md-3">
                        <div class="col-12 col-sm">
                            <div class="form-field mb-0">
                                <label for="no_adults">No. of Adults(0-10)</label>
                                <select name="no_adults" id="no_adults" class="form-control form-select" onchange="getAjaxPrice()">
                                    <option value="">Please Select</option>
                                    @for($i = 1; $i <= $properties->maximum_number_of_guests; $i++)
                                        <!--<option value="{{ $i }}" {{ $i == 1 ? 'selected' : '' }}>{{ $i }}</option>-->
                                        <option value="{{ $i }}"
                                            {{
                                                (isset($bookingAdults) && $bookingAdults == $i)
                                                || (!isset($bookingAdults) && $i == 1)
                                                ? 'selected'
                                                : ''
                                            }}>
                                            {{ $i }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <div class="col-12 col-sm">
                            <div class="form-field mb-0">
                                <label for="no_children">No. of Children(Up to 10 yrs)</label>
                                <select name="no_children" id="no_children" class="form-control form-select" >
                                    <option value="">Please Select</option>
                                    <option value="0">0</option>
                                    <option value="1" {{ isset($bookingChildren) && $bookingChildren == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($bookingChildren) && $bookingChildren == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($bookingChildren) && $bookingChildren == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($bookingChildren) && $bookingChildren == 4 ? 'selected' : '' }}>4</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-12 col-sm">
                            <div class="form-field mb-0">
                                <label for="no_pets">No. of Pets</label>
                                <select name="no_pets"  id="no_pets" class="form-control form-select" onchange="getAjaxPrice()">
                                    <option value="">Please Select</option>
                                    <option value="0">0</option>
                                    <option value="1" {{ isset($bookingPets) && $bookingPets == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($bookingPets) && $bookingPets == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($bookingPets) && $bookingPets == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($bookingPets) && $bookingPets == 4 ? 'selected' : '' }}>4</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="rendered-property-details" class="mt-4 col-lg-12"></div>
            </div>
        </form>
    </div>
</div>
