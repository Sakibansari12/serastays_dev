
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
                <div class="col-6 col-lg-3">
                    <div class="form-field mb-0">
                        <label for="checkInDate">Arrival<span class="text-danger">*</span></label>
                        <input type="date" id="checkInDate" name="check_in_date" class="form-control flatpickr" value="{{ $req['date_from'] }}">
                        <div class="invalid-feedback" id="checkInDateError" ></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="form-field mb-0">
                        <label for="checkOutDate">Departure<span class="text-danger">*</span></label>
                        <input type="text" id="checkOutDate" name="check_out_date" class="form-control flatpickr" value="{{ $req['date_to'] }}">
                        <div class="invalid-feedback" id="checkOutDateError"></div>
                    </div>
                </div>
                {{-- <div class="col-6 col-lg-3">
                    <div class="form-field mb-0">
                        <label for="check-in-date">Check-In - Check-Out<span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="check-in-date" name="check_in_date">
                    </div>
                </div> --}}

                <div class="col-12 col-lg-6">
                    <div class="row gx-2 gy-3 g-md-3">
                        <div class="col-12 col-sm">
                            <div class="form-field mb-0">
                                <label for="no_adults">No. of Adults(0-10)</label>
                                <select name="no_adults" class="form-control form-select" onchange="getAjaxPrice()">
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
                                <select name="no_children" class="form-control form-select">
                                    <option value="">Please Select</option>
                                    <option value="0">0</option>
                                    <option value="1" {{ isset($bookingChildren) && $bookingChildren == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($bookingChildren) && $bookingChildren == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($bookingChildren) && $bookingChildren == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($bookingChildren) && $bookingChildren == 4 ? 'selected' : '' }}>4</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-12">
                    <div class="row gx-2 gy-3 g-md-3">
                        <div class="col-12 col-lg-6">
                            <div class="form-field mb-0">
                                <label for="email_address">Email Address<span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email_address" name="email_address" value="{{ $customerDetail['email'] ?? '' }}">
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="form-field form-group mb-0">
                                <label for="mobile_number">Mobile Number<span class="text-danger">*</span></label>
                                <div class="row gx-2">
                                    @php
                                        $countries = DB::table('countries')->get();
                                    @endphp
                                    <div class="col-auto">
                                        <select id="countryCode" class="form-control form-select pe-3" name="country_code">
                                            @foreach ($countries as $country)
                                                <option value="{{ $country->phonecode }}"
                                                    {{ $country->phonecode == ($customerDetail['country_code'] ?? 91) ? 'selected' : '' }}>
                                                    {{ $country->iso }} (+{{ $country->phonecode }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col">
                                        <input type="text" class="form-control" id="mobile_number" name="mobile_number" value="{{ $customerDetail['mobile_number'] ?? '' }}" maxlength="13" oninput="this.value = this.value.replace(/(?!^\+)\D/g, '')">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <div class="form-field mb-0">
                                <label for="first_name">First Name<span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="first_name" name="first_name" value="{{ $customerDetail['first_name'] ?? '' }}">
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="form-field mb-0">
                                <label for="last_name">Last Name<span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="last_name" name="last_name" value="{{ $customerDetail['last_name'] ?? '' }}">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="updateBooking">
                    @if(!empty($properties))
                        @php
                            $price = $properties->price ?? 0;
                            $perNight = $properties->per_night_price ?? 0;
                            $noOfNights = $no_of_nights ?? 1;
                            $addons = $properties->additionalCharge ?? [];
                        @endphp

                        <div class="col-12 text-end mt-3">
                            <div class="row justify-content-end">
                                <div class="col-auto">
                                    <table class="table fs-13 table-sm table-borderless w-auto booking-price-info">
                                        <tbody>
                                            <tr>
                                                <th>Price Per Night:</th>
                                                <td id="pernightprice">Rs. {{ number_format($perNight ?? 0)}}</td>
                                            </tr>
                                            <tr>
                                                <td>Number of Nights:</td>
                                                <td id="noofnight">{{ number_format($noOfNights ?? 0) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Base Price:</th>
                                                <td id="baseprice">Rs. {{ number_format($price ?? 0) }}</td>
                                                 <input type="hidden" class="form-control" id="discount_amount" value="0" onkeyup="calculate()"/>
                                            </tr>
                         
                                            <tr style="display:none;">
                                                <td>Discount:</td>
                                                <td>
                                                    <div class="input-group small-input-group">
                                                        <span class="input-group-text">Rs</span>
                                                        <input type="number" class="form-control" id="discount_amount" value="0" onkeyup="calculate()"/>
                                                    </div>
                                                    <small id="base-discount-warning" class="text-danger d-none">Discount cannot exceed base price.</small>
                                                </td>
                                            </tr>

                                            <tr>
                                                <th>Sub Total:</th>
                                                <th id="sub_total1">Rs. {{ number_format($price ?? 0) }} <input type="hidden" name="asub" id="asub" /></th>
                                            </tr>

                                            @if(count($addons) > 0)
                                            <tr>
                                                <th>Add-ons</th>
                                                <td></td>
                                            </tr>
                                            
                                            @foreach($addons as $index => $addon)
                                            <tr>
                                                <td>
                                                    <div class="form-check">
                                                        <!--<input type="checkbox" name="additional_charges[]" class="form-check-input float-none" id="{{ $addon['id'] }}" value="{{ $addon['price']*$noOfNights }}" onchange="calculate()" />-->
                                                        <!--<input type="checkbox"-->
                                                        <!--   name="additional_charges[]"-->
                                                        <!--   class="form-check-input float-none"-->
                                                        <!--   id="{{ $addon['id'] }}"-->
                                                        <!--   value="{{ $addon['price'] * $noOfNights }}"-->
                                                        <!--   onchange="calculate()">-->
                                                        @php
                                                            $selectedAddonIds = collect($selectedAddons)->pluck('id')->toArray();
                                                        @endphp
                                                        <!--<input type="checkbox"-->
                                                        <!--    class="form-check-input float-none addon-checkbox"-->
                                                        <!--    id="{{ $addon['id'] }}"-->
                                                        <!--    data-id="{{ $addon['id'] }}"-->
                                                        <!--    data-name="{{ $addon['name'] }}"-->
                                                        <!--    data-price="{{ $addon['price'] }}"-->
                                                        <!--    data-type="{{ $addon['type'] }}"-->
                                                        <!--    onchange="calculate()"-->
                                                        <!--    {{ in_array($addon['id'], $selectedAddonIds ?? []) ? 'checked' : '' }}>-->
                                                        <input type="checkbox"
                                                            class="form-check-input float-none addon-checkbox"
                                                            id="{{ $addon['id'] }}"
                                                            data-id="{{ $addon['id'] }}"
                                                            data-name="{{ $addon['name'] }}"
                                                            data-price="{{ $addon['price'] }}"
                                                            data-type="{{ $addon['type_option'] }}"   
                                                            
                                                            {{ in_array($addon['id'], $selectedAddonIds ?? []) ? 'checked' : '' }}>

                                                        <label for="{{ $addon['id'] }}" class="fw-normal text-nowrap mb-0 ps-2">{{ $addon['name'] }}:</label>
                                                    </div>
                                                </td>
                                                <td>@if($addon['type_option'] == 'Per_Night')
                                                        Rs. {{ number_format(($addon['price'] ?? 0) * ($noOfNights ?? 0), 0) }}
                                                    @else   
                                                    Rs. {{ number_format($addon['price'] ?? 0, 0) }}
                                                    @endif</td>
                                            </tr>
                                            @endforeach

                                            <tr style="display:none;">
                                                <td>Discount:</td>
                                                <td>
                                                    <div class="input-group small-input-group">
                                                        <span class="input-group-text">Rs</span>
                                                        <input type="number" class="form-control" id="add_ons_discount_amount" value="0" data-bs-toggle="tooltip" data-bs-title="Default tooltip" onkeyup="calculate()" /><br>
                                                    </div>
                                                    <small id="add-discount-warning" class="text-danger d-none">Discount cannot exceed add-ons total.</small>
                                                </td>
                                            </tr>

                                            <tr>
                                                <th>Sub Total:</th>
                                                <th id="sub_total2">Rs. 0<input type="hidden" name="asub" id="asub" /></th>
                                            </tr>
                                            @endif

                                            <tr>
                                                <th>Total Taxable Amount:</th>
                                                <td id="taxable_amount">Rs. 0</td>
                                            </tr>

                                            <tr>
                                                <td>GST (<span id="tax_percent">0</span>%):</td>
                                                <td id="gstamount">Rs. 0</td>
                                            </tr>

                                            <tr class="fs-6">
                                                <th class="text-primary">Total Amount Payable:</th>
                                                <th class="text-primary" id="total_payable_amount">Rs. 0</th>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        @php
                            $gst_slab
                        @endphp

                        <script>
                            noOfNights = {{ $noOfNights }};
                            price = {{ $price }};
                            perNightPrice = {{ $perNight }};
                            slabList =  @json($gst_slab);
                            function getSlabGST(slabAmount) {
                                for (let item of slabList) {
                                    if (slabAmount >= item.slabs_start && slabAmount <= item.slabs_upto) {
                                        return item.gst_percentage;
                                    }
                                }
                                return 0;
                            }
                            function calculate() {
                                // console.log('hi')
                                const baseDiscountInput = document.getElementById("discount_amount");
                                const addOnDiscountInput = document.getElementById("add_ons_discount_amount");
                                const baseDiscountWarning = document.getElementById("base-discount-warning");
                                const addOnDiscountWarning = document.getElementById("add-discount-warning");
                                const basePrice = {{ $price }};
                                const baseDiscount = parseFloat(baseDiscountInput.value) || 0;
                            
                                let addonElement;
                                let addOnTotal = 0;
                                let addOnSubTotal = 0;
                                let addOnDiscount = 0;
                            
                                // @if(count($addons) > 0)
                                //     @foreach($addons as $addon)
                                //         addonElement = document.getElementById("{{ $addon['id'] }}");
                                //         if (addonElement && addonElement.checked) {
                            
                                //             $('.addon-checkbox:checked').each(function () {
                                //                 const price = parseFloat($(this).data('price')) || 0;
                                //                 const type  = $(this).data('type'); // per_night | per_stay
                                            
                                //                 if (type === 'per_night') {
                                //                     addOnTotal += price * noOfNights;
                                //                 } else if (type === 'per_stay') {
                                //                     addOnTotal += price;
                                //                 }
                                //             });
                                //         }
                                //     @endforeach
                            
                                //     addOnDiscount = addOnDiscountInput ? parseFloat(addOnDiscountInput.value) || 0 : 0;
                                // @else
                                //     addOnTotal = 0;
                                //     addOnSubTotal = 0;
                                // @endif
                                addOnTotal = 0;

                                $('.addon-checkbox:checked').each(function () {
                                    const price = parseFloat($(this).data('price')) || 0;
                                
                                    let type = $(this).data('type'); // NOW COMES FROM type_option
                                    type = type.toString().toLowerCase().replace(/\s+/g, '_');
                                
                                    if (type === 'per_night') {
                                        addOnTotal += price * noOfNights;
                                    } 
                                    else if (type === 'per_stay') {
                                        addOnTotal += price;
                                    }
                                });
                                
                                console.log('Addon total:', addOnTotal);

                                $('#asub').val(addOnTotal);
                            
                                let hasError = false;

                                // Validate Base Discount
                                if (baseDiscount > basePrice) {
                                    baseDiscountInput.classList.add("border-danger");
                                    baseDiscountWarning.classList.remove("d-none");
                                    hasError = true;
                                } else {
                                    baseDiscountInput.classList.remove("border-danger");
                                    baseDiscountWarning.classList.add("d-none");
                                }

                                // Validate Add-on Discount only if add-ons exist rrr
                                if (addOnDiscount > addOnTotal) {
                                    if (addOnDiscountInput && addOnDiscountWarning) {  // Check if elements exist
                                        addOnDiscountInput.classList.add("border-danger");
                                        addOnDiscountWarning.classList.remove("d-none");
                                    }
                                    hasError = true;
                                } else {
                                    if (addOnDiscountInput && addOnDiscountWarning) {  // Check if elements exist
                                        addOnDiscountInput.classList.remove("border-danger");
                                        addOnDiscountWarning.classList.add("d-none");
                                    }
                                }

                                // If error found, reset all outputs and stop
                                if (hasError) {
                                    const subTotal1 = document.getElementById("sub_total1");
                                    const subTotal2 = document.getElementById("sub_total2");
                                    const taxableAmount = document.getElementById("taxable_amount");
                                    const taxPercent = document.getElementById("tax_percent");
                                    const gstAmount = document.getElementById("gstamount");
                                    const totalPayableAmount = document.getElementById("total_payable_amount");

                                    if (subTotal1) subTotal1.innerText = `Rs. 0`;
                                    if (subTotal2) subTotal2.innerText = `Rs. 0`;
                                    if (taxableAmount) taxableAmount.innerText = `Rs. 0`;
                                    if (taxPercent) taxPercent.innerText = `0`;
                                    if (gstAmount) gstAmount.innerText = `Rs. 0`;
                                    if (totalPayableAmount) totalPayableAmount.innerText = `Rs. 0`;

                                    return;
                                }

                                // Valid — continue calculation
                                const baseSubTotal = basePrice - baseDiscount;
                                addOnSubTotal = addOnTotal - addOnDiscount;

                                // If no add-ons, sub_total2 should be Rs. 0
                                const subTotal2 = document.getElementById("sub_total2");
                                if (subTotal2) {
                                    subTotal2.innerText = `Rs. ${addOnSubTotal.toLocaleString("en-IN")}`;
                                }

                                const totalTaxable = baseSubTotal + addOnSubTotal;

                                const subTotal1 = document.getElementById("sub_total1");
                                if (subTotal1) {
                                    subTotal1.innerText = `Rs. ${baseSubTotal.toLocaleString("en-IN")}`;
                                }

                                const taxableAmount = document.getElementById("taxable_amount");
                                if (taxableAmount) {
                                    taxableAmount.innerText = `Rs. ${totalTaxable.toLocaleString("en-IN")}`;
                                }

                                // GST Calculation
                                const slabAmount = totalTaxable / {{ $noOfNights }};
                                const taxPercent = getSlabGST(slabAmount);
                                const taxAmount = (totalTaxable * taxPercent) / 100;

                                const taxPercentElement = document.getElementById("tax_percent");
                                if (taxPercentElement) {
                                    taxPercentElement.innerText = taxPercent;
                                }

                                const gstAmountElement = document.getElementById("gstamount");
                                if (gstAmountElement) {
                                    gstAmountElement.innerText = `Rs. ${Math.round(taxAmount).toLocaleString("en-IN")}`;
                                }

                                // Final Total
                                const totalPayable = totalTaxable + taxAmount;
                                const totalPayableAmount = document.getElementById("total_payable_amount");
                                if (totalPayableAmount) {
                                    totalPayableAmount.innerText = `Rs. ${Math.round(totalPayable).toLocaleString("en-IN")}`;
                                }
                            }
                            $(document).on('change', '.addon-checkbox', function () {
                                    calculate();
                                });
                            // Initial call
                            calculate();
                        </script>
                    @endif
                </div>

                <div class="row">
                    <div class="col-6 col-lg-3">
                        <div class="form-field">
                            <label for="checkInTime">Check-In Time</label>
                            <input
                                type="time"
                                name="checkin_time"
                                id="checkInTime"
                                class="form-control"
                                value="{{ $checkinTime ?? '' }}"
                                
                            >
                        </div>
                    </div>
                
                    <div class="col-6 col-lg-3">
                        <div class="form-field">
                            <label for="checkOutTime">Check-Out Time</label>
                            <input
                                type="time"
                                name="checkout_time"
                                id="checkOutTime"
                                class="form-control"
                                value="{{ $checkoutTime ?? '' }}"
                                
                            >
                        </div>
                    </div>
                </div>
                
                <div class="col-12">
                    <div class="form-field">
                        <label for="booking_note">Note</label>
                        <textarea
                            name="booking_note"
                            id="booking_note"
                            cols="30"
                            rows="4"
                            class="form-control"
                        >{{ $bookingNote ?? '' }}</textarea>
                    </div>
                </div>

            </div>
        </form>
    </div>

</div>