<div class="search-properties mt-4 mb-4" id="search-property">
    <form id="searchPropertyFormId">
        <div class="row gy-3 gx-2 gx-md-3">
            <div class="col-6 col-lg-3">
                <div class="form-field mb-0">
                    <label for="email_address">Email Address<span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email_address" name="email_address">
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="form-field form-group mb-0">
                    <label for="mobile_number">Mobile Number<span class="text-danger">*</span></label>
                    <div class="row gx-2">
                        @php
                            $countries = DB::table('countries')->get();
                        @endphp
                        <div class="col-auto">
                            <select id="countryCode" class="form-control form-select pe-2" name="country_code">
                                @foreach ($countries as $country)
                                    <option value="{{ $country->phonecode }}"
                                        {{ $country->phonecode == 91 ? 'selected' : '' }}>
                                        {{ $country->iso }} (+{{ $country->phonecode }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col">
                            <input type="text" class="form-control" id="mobile_number" name="mobile_number" maxlength="13" oninput="this.value = this.value.replace(/(?!^\+)\D/g, '')">
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="form-field mb-0">
                    <label for="first_name">First Name<span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="first_name" name="first_name">
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="form-field mb-0">
                    <label for="last_name">Last Name<span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="last_name" name="last_name">
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-xl-12">
                <div class="form-group mt-3">
                    <div class="form-check">
                        <input class="form-check-input company_info_check" type="checkbox" value="checked" id="company_info" name="company_info">
                        <label class="form-check-label" for="company_info">
                            <b>Check this if you wish to enter company info</b>
                        </label>
                    </div>
                </div>

                <div class="company-info-fields" style="display: none;">
                    <div class="row mt-3">
                        <div class="col-6 col-lg-3 mt-2">
                            <label for="company_name" class="form-label">Company Name<span class="text-danger">*</span></label>
                            <input type="text" name="company_name" id="company_name" class="form-control">
                        </div>
                        <div class="col-6 col-lg-3 mt-2">
                            <label for="gst_no" class="form-label">GST No<span class="text-danger">*</span></label>
                            <input type="text" name="gst_no" id="gst_no" class="form-control">
                            <small id="gsterror" class="text-danger"></small>
                        </div>

                        <div class="col-6 col-lg-3 mt-2">
                            <div class="form-field">
                                <label for="state">State<sup>*</sup></label>
                                <select name="state" id="state" class="form-control">
                                    <option value="">Select State</option>
                                    @foreach($states as $state)
                                        <option value="{{ $state->id }}"
                                            {{ old('state', $detail->state_id ?? '') == $state->id ? 'selected' : '' }}>
                                            {{ $state->state_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3 mt-2">
                            <div class="form-field">
                                <label for="city">City<sup>*</sup></label>
                                <select name="city" id="city" class="form-control">
                                    <option value="">Select City</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-6 mt-2">
                            <label for="address" class="form-label">Address<span class="text-danger">*</span></label>
                            <input type="text" name="address" id="address" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>


        @if(!empty($properties))
            @php
                $price = $properties->price ?? 0;
                $perNight = $properties->per_night_price ?? 0;
                $noOfNights = $no_of_nights ?? 1;
                $addons = $properties->additionalCharge ?? [];
                $no_adults = $no_adults ?? 1;
                $no_children = $no_children ?? 0;
                $total_pet_charge = $properties->total_pet_charge ?? 0;
            @endphp

            <div class="col-12 text-end mt-3">
                <div class="row justify-content-end">
                    <div class="col-auto">
                        <table class="table fs-13 table-sm table-borderless w-auto booking-price-info">
                            <tbody>
                                <tr>
                                    <th>Price Per Night:</th>
                                    <td id="pernightprice">Rs. {{ formatIN($perNight ?? 0)}}</td>
                                </tr>
                                <tr>
                                    <td>Number of Nights:</td>
                                    <td id="noofnight">{{ formatIN($noOfNights ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <th>Base Price:</th>
                                    <td id="baseprice">Rs. {{ formatIN($price ?? 0) }}</td>
                                </tr>
                                <tr id="extra_guest_row" style="display: none;">
                                    <td>Extra Guest Charges:</td>
                                    <td id="extra_guest_charges">Rs. 0</td>
                                </tr>

                                 @if(count($addons) > 0)
                                    <tr class="addon-row">
                                        <th>Add-ons</th>
                                        <td></td>
                                    </tr>

                                    @foreach($addons as $index => $addon)
                                    @php
                                    if($addon['type_option'] == 'Per_Night'){
                                    $finalPrice = $addon['price'] * $noOfNights;
                                    }else{
                                    $finalPrice = $addon['price'];
                                    }
                                    @endphp

                                    <tr class="addon-row">
                                        <td>
                                            <div class="form-check">
                                                <input
                                                    type="checkbox"
                                                    class="form-check-input addon-checkbox"
                                                    id="addon_{{ $addon['id'] }}"
                                                    value="{{ $finalPrice }}"
                                                    onchange="calculate()"
                                                    checked
                                                >
                                                <label for="addon_{{ $addon['id'] }}" class="ps-2">
                                                    {{ $addon['name'] }}
                                                </label>
                                            </div>
                                        </td>
                                        <td>Rs. {{ formatIN($finalPrice) }}</td>
                                    </tr>
                                    @endforeach
                                    @endif

                                @if($properties->total_pet_charge > 0)
                                    <tr id="pet_charge_row">
                                        <td>Pet Fee:</td>
                                        <td id="pet_charge">Rs. {{ formatIN($properties->total_pet_charge ?? 0) }}</td>
                                    </tr>
                                @endif




                                <tr>
                                    <td>Offer Price:</td>
                                    <td>
                                        <div class="input-group small-input-group">
                                            <span class="input-group-text">Rs</span>
                                            <input type="number" class="form-control" id="offer_price" value="0"   onkeyup="calculateOfferPrice(event)" />
                                        </div>
                                        <small id="offer_price_error" class="text-danger d-none">Offer Price cannot be less than 0.</small>
                                    </td>
                                </tr>

                                <tr id="offered_price_row" style="display: none;">
                                    <th>Per Night Price:</th>
                                    <th id="offered_per_night_price">Rs. 0</th>
                                </tr>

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

            @php  $gst_slab  @endphp


        @endif

        <div class="row">
            <div class="col-6 col-lg-3">
                <div class="form-field">
                    <label for="checkInTime">Check-In Time</label>
                    <input type="time" name="check-in-time" id="checkInTime" class="form-control flatpickr">
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="form-field">
                    <label for="checkOutTime">Check-Out Time</label>
                    <input type="time" name="check-out-time" id="checkOutTime" class="form-control flatpickr">
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="form-field">
                <label for="booking_note">Note</label>
                <textarea name="booking_note" id="booking_note" cols="30" rows="4" class="form-control"></textarea>
            </div>
        </div>

        <input type="hidden" id="no_adults" value="{{ $no_adults ?? 0 }}">
        <input type="hidden" id="max_guests" value="{{ $properties->maximum_number_of_guests ?? 0 }}">
        <input type="hidden" id="website_markup_price" value="{{ $properties->website_markup_price ?? 0 }}">
        <input type="hidden" id="extra_guest_charge_per_person" value="{{ $properties->extra_guest_charges ?? 0 }}">


        <div class="col-12">
            <button type="button" class="btn btn-save btn-primary" id="bookingFormBtn">
                SUBMIT
            </button>
        </div>

    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

    noOfNights = {{ $noOfNights }};
    price = {{ $price }};
    perNightPrice = {{ $perNight }};
    slabList =  @json($gst_slab);
    totalPetCharge = {{ $total_pet_charge ?? 0 }};
    noAdults = parseInt({{ $no_adults ?? 0 }}) || 0;
    maxGuests = parseInt({{ $properties->maximum_number_of_guests ?? 0 }}) || 0;
    extraGuestChargePerPerson = parseFloat({{ $properties->extra_guest_charges ?? 0 }}) || 0;
    offeredPerNightPrice = null;
    offeredPrice = null;
    offeredBasePrice = null;
    offeredTaxableAmount = null;
    offeredTaxPercent = null;
    offeredTaxAmount = null;
    offeredTotalAmount = null;
    isOfferApplicable  = false;
    offeredGSTAmount = null;
    petCharge = parseInt({{ $properties->total_pet_charge ?? 0 }}) || 0;
    taxableAmount = price + petCharge;
    gstPercent = getSlabGST(price);
    gstAmount = Math.round((price * gstPercent) / 100);
    totalPayableAmount = price + gstAmount + totalPetCharge;




    calculateInitialAmounts(); // Calculate initial amounts on page load
    calculate();

    function getSlabGST(slabAmount) {
        for (let item of slabList) {
            if (slabAmount >= item.slabs_start && slabAmount <= item.slabs_upto) {
                return item.gst_percentage;
            }
        }
        return 0;
    }


    function calculateInitialAmounts() {
        taxableAmount = price;
        gstPercent = getSlabGST(price);
        gstAmount = Math.round((price * gstPercent) / 100);
        totalPayableAmount = price + gstAmount + totalPetCharge;


        let totalGuests = noAdults;
        let guestsIncluded = parseInt({{ $properties->guests_included ?? 0 }}) || 0;
        let extraGuestChargesTotal = 0;

        if (totalGuests > guestsIncluded) {
            const extraGuests = totalGuests - guestsIncluded;
            extraGuestChargesTotal = extraGuests * extraGuestChargePerPerson * {{ $noOfNights }};
        }

        let extraGuestChargesDisplay = document.getElementById("extra_guest_charges");
        let extraGuestRow = document.getElementById("extra_guest_row");


        if (extraGuestChargesTotal > 0) {
            if (!extraGuestChargesDisplay) {
                extraGuestChargesDisplay = document.createElement('div');
                extraGuestChargesDisplay.id = 'extra_guest_charges';
                document.body.appendChild(extraGuestChargesDisplay);
            }
            extraGuestChargesDisplay.innerText = `Rs. ${extraGuestChargesTotal.toLocaleString("en-IN")}`;
            if (extraGuestRow) {
                extraGuestRow.style.display = "";
            }
        }
        else {
            if (extraGuestRow) {
                extraGuestRow.style.display = "none";
            }
        }


        taxableAmount = taxableAmount + extraGuestChargesTotal +petCharge;
        document.getElementById("taxable_amount").textContent = "Rs. " + taxableAmount.toFixed(2);
        document.getElementById("tax_percent").textContent = gstPercent.toFixed(2);
        document.getElementById("gstamount").textContent = "Rs. " + gstAmount.toFixed(2);
        document.getElementById("total_payable_amount").textContent = "Rs. " + totalPayableAmount;

        isOfferApplicable = false;
        offeredPerNightPrice = null;
        offeredTaxableAmount = null;
        offeredTaxPercent = null;
        offeredTaxAmount = null;
        offeredTotalAmount = null;
    }

    function calculate() {

    let addonTotal = 0;

    document.querySelectorAll('.addon-checkbox:checked').forEach(function(el){
        addonTotal += parseFloat(el.value) || 0;
    });

    let totalGuests = noAdults;
    let guestsIncluded = parseInt({{ $properties->guests_included ?? 0 }}) || 0;
    let extraGuestChargesTotal = 0;

    if (totalGuests > guestsIncluded) {
        const extraGuests = totalGuests - guestsIncluded;
        extraGuestChargesTotal = extraGuests * extraGuestChargePerPerson * noOfNights;
    }

    taxableAmount = price + addonTotal + extraGuestChargesTotal + petCharge;

    gstPercent = getSlabGST(taxableAmount);
    gstAmount = Math.round((taxableAmount * gstPercent) / 100);
    totalPayableAmount = taxableAmount + gstAmount;

    let taxableEl = document.getElementById("taxable_amount");
    if (taxableEl) {
        taxableEl.textContent = "Rs. " + taxableAmount.toLocaleString("en-IN");
    }

    let taxPercentEl = document.getElementById("tax_percent");
    if (taxPercentEl) {
        taxPercentEl.textContent = gstPercent.toFixed(2);
    }

    let gstAmountEl = document.getElementById("gstamount");
    if (gstAmountEl) {
        gstAmountEl.textContent = "Rs. " + gstAmount.toLocaleString("en-IN");
    }

    let totalPayableEl = document.getElementById("total_payable_amount");
    if (totalPayableEl) {
        totalPayableEl.textContent = "Rs. " + totalPayableAmount.toLocaleString("en-IN");
    }
}


    function calculateOfferPrice(event) {
        event.target.value = event.target.value.replace(/[^0-9.]/g, '');
        let offerPrice = parseFloat(event.target.value)

        if(offerPrice < 0  || isNaN(offerPrice)) {
            isOfferApplicable = false;
            let offer_price_error =  document.getElementById("offer_price_error");
            offerPrice < 0 ? offer_price_error.classList.remove("d-none") : offer_price_error.classList.add("d-none");
            document.getElementById("offered_price_row").classList.add("d-none");
            $('.addon-row').removeClass('d-none');
            calculateInitialAmounts();
            calculate();
            let submitButton = document.getElementById("bookingFormBtn");
            offerPrice < 0 ? submitButton.disabled = true : submitButton.disabled = false;

            let pet_charge_row =  document.getElementById("pet_charge_row");

            if(pet_charge_row){
                petCharge > 0 ? pet_charge_row.classList.remove("d-none") : pet_charge_row.classList.add("d-none");
            }



        }
        else {
            isOfferApplicable = true;
            document.getElementById("offer_price_error").classList.add("d-none");
            let pet_charge_row =  document.getElementById("pet_charge_row");
            if(pet_charge_row){
                pet_charge_row.classList.add("d-none")
            }

            // addons hide
            $('.addon-row').addClass('d-none');

            offeredPrice = parseInt(event.target.value  || 0);
            offeredPerNightPriceForTaxSlab = offeredPrice / noOfNights;


            offeredTaxPercent = offeredPerNightPriceForTaxSlab > 7500 ? 18 : 5;
            offeredTaxAmount = ((offeredPrice * offeredTaxPercent) / 100);

            offeredTaxableAmount = offeredPrice - offeredTaxAmount;
            offeredPerNightPrice = (offeredTaxableAmount/noOfNights);

            document.getElementById("taxable_amount").textContent = "Rs. " + offeredTaxableAmount.toFixed(2);
            document.getElementById("tax_percent").textContent = offeredTaxPercent.toFixed(2);
            document.getElementById("gstamount").textContent = "Rs. " + offeredTaxAmount.toFixed(2);
            document.getElementById("total_payable_amount").textContent = "Rs. " + Math.round(offeredPrice.toFixed(2));
            document.getElementById("offered_price_row").style.display = "";
            document.getElementById("offered_per_night_price").textContent = "Rs. " + offeredPerNightPrice.toFixed(2);
            document.getElementById("offered_price_row").classList.remove("d-none");
        }
    }
</script>



<script>

    function showError(elementId, message) {
        $(`#${elementId}`).addClass('is-invalid');
        $(`#${elementId}Error`).text(message).show();
    }

    function clearError(elementId) {
        $(`#${elementId}`).removeClass('is-invalid');
        $(`#${elementId}Error`).text('').hide();
    }
    // Booking form submission
    $('#bookingFormBtn').on('click', function(e) {
        e.preventDefault();

        let isValid = true;
        if (!$('#email_address').val()) {
            showError('email_address', 'Please enter email address');
            isValid = false;
        }
        else if (!/^\S+@\S+\.\S+$/.test($('#email_address').val())) {
            showError('email_address', 'Please enter a valid email address');
            isValid = false;
        }
        else {
            clearError('email_address');
        }

        if (!$('#mobile_number').val()) {
            showError('mobile_number', 'Please enter mobile number');
            isValid = false;
        }
        else if (!/^\d+$/.test($('#mobile_number').val())) {
            showError('mobile_number', 'Please enter a valid mobile number');
            isValid = false;
        }
        else {
            clearError('mobile_number');
        }

        if (!$('#first_name').val()) {
            showError('first_name', 'Please enter first name');
            isValid = false;
        } else if (!/^[a-zA-Z]+$/.test($('#first_name').val())) {
            showError('first_name', 'First name must contain only letters');
            isValid = false;
        } else {
            clearError('first_name');
        }

        if (!$('#last_name').val()) {
            showError('last_name', 'Please enter last name');
            isValid = false;
        } else if (!/^[a-zA-Z]+$/.test($('#last_name').val())) {
            showError('last_name', 'Last name must contain only letters');
            isValid = false;
        } else {
            clearError('last_name');
        }

        if ($('#company_info').is(':checked')) {
            const requiredFields = ['company_name', 'gst_no', 'state', 'city', 'address'];
            const gstRegex = /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}[Z]{1}[0-9A-Z]{1}$/;
            // initCityDropdown();

            requiredFields.forEach(function(field) {
                const val = $('#' + field).val().trim();

                if (!val) {
                    showError(field, 'This field is required');
                    isValid = false;
                }
                else {
                    // Extra validation for GST No.
                    if (field === 'gst_no') {
                        if (!gstRegex.test(val)) {
                            $('#gsterror').text('Invalid GST number format');
                            isValid = false;
                        }
                        else {
                            $('#gsterror').text('');
                        }
                    }
                    else {
                        clearError(field);
                    }
                }
            });
            if (!$('#city').val()) {
                e.preventDefault();
                showError('city', 'Please select a city');
                return false;
            }

            company_details = {
                company_name: $('#company_name').val().trim(),
                gst_no: $('#gst_no').val().trim(),
                state: $('#state option:selected').text(),
                city: $('#city option:selected').text(),
                address: $('#address').val().trim()
            };
        }
        else {
            company_details = {
                company_name: null,
                gst_no: null,
                state: null,
                city: null,
                address: null
            };
        }

        if (!isValid) return;
        let checkInDate = $('#checkInDate').val().trim();
        let checkOutDate = $('#checkOutDate').val().trim();
        let tax = $("#tax_percent").text();
        let gstText = $('#gstamount').text(); // "Rs. 0"
        let taxAmount = parseFloat(gstText.replace(/[^0-9]/g, '')) || 0;
        let taxable_amount = $('#taxable_amount').text(); // "Rs. 0"
        let totalAmount = parseFloat(taxable_amount.replace(/[^0-9]+/g, '')); // Removes everything except numbers and dot
        let total_payable_amount = $('#total_payable_amount').text(); // "Rs. 0"
        let totalPayableAmount = parseFloat(total_payable_amount.replace(/[^0-9]/g, '')) || 0;

        let no_adults = $('select[name="no_adults"]').val();
        let website_markup_price = $('#website_markup_price').val();
        let no_children = $('select[name="no_children"]').val() || 0;
        let no_pets = $('select[name="no_pets"]').val() || 0;

        let extraguest = $('#extra_guest_charges').text(); // "Rs. 0"
        let extraguestcharges = parseFloat(extraguest.replace(/[^0-9]/g, '')) || 0;
        // console.log(discountAmount);

        isSubmitLoading = true;
        $('#bookingFormBtn').html('<span class="spinner-border spinner-border-sm" role="status"></span>');

        let formData = {
            locationId: "{{ $properties->location_id ?? '' }}",
            propertyId: "{{ $properties->id ?? '' }}",
            checkInDate: checkInDate,
            checkOutDate: checkOutDate,
            noOfNights: "{{ $noOfNights ?? 1 }}",
            tax: tax,
            taxAmount: taxAmount,
            netAmount: totalAmount,
            netPayableAmount: totalPayableAmount,

            type: 'Property',
            no_children: no_children ?? 0,
            no_pets: no_pets ?? 0,
            total_pet_charge: petCharge,
            no_adult: no_adults,
            website_markup_price: website_markup_price,
            per_night_price: "{{$perNight ?? 0}}",
            initial_price: "{{$price ?? 0}}",
            dont_block: $('#cbk-block').is(':checked') ? 1 : 0,
            is_invoice: 0,
            base_price: "{{$price ?? 0}}",
            extra_guest_charge: extraguestcharges,
            totalTaxableAmount: totalAmount,
            booking_note: $('#booking_note').val(),
            checkin_time: $('#checkInTime').val() || '12:00',
            checkout_time: $('#checkOutTime').val() || '11:00',
            email_address: $('#email_address').val(),
            country_code: $('#countryCode').val(),
            mobile_number: $('#mobile_number').val(),
            first_name: $('#first_name').val(),
            last_name: $('#last_name').val(),
            pType : "{{ $properties->pType ?? '' }}",
            company_detail : company_details,
            offer_price: isOfferApplicable ? offeredPrice : null,
            offered_per_night_price: isOfferApplicable ? offeredPerNightPrice : null,
            offered_tax_percent: isOfferApplicable ? offeredTaxPercent : null,
            offered_tax_amount: isOfferApplicable ? offeredTaxAmount : null,
            offered_total_amount: isOfferApplicable ? offeredPrice : null,
            offer_applicable: isOfferApplicable ? 1 : 0,
            offered_taxable_amount: isOfferApplicable ? offeredTaxableAmount : null


        };


        // console.log('Form Data before submission:', formData); // Debug formData

        $.ajax({
            url: '{{ route("pms.bookingbyproperty") }}',
            type: 'POST',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
            },
            success: function(res) {
                if (res.status) {
                    toastr.success(res.message, 'Success', { timeOut: 1000 });
                    setTimeout(function() {
                        window.location.href = '{{ route("pms.booking.list") }}';
                    }, 2000);
                }
            },
            error: function(error) {

                isSubmitLoading = false;
                $('#bookingFormBtn').html('SUBMIT');
            }
        });
    });
</script>

<script>
    $(document).ready(function() {

        let checkInTime = "{{$properties->checkin_time}}" || '00:00';
        let checkOutTime = "{{$properties->checkout_time}}" || '00:00';


        // Flatpickr for time inputs
        const checkInTimeInput = document.getElementById("checkInTime");
        let fpTimecheckInTime = flatpickr(checkInTimeInput, {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            clickOpens: false,
            onChange: function(selectedDates, timeStr) {
                // console.log('Check-in Time Selected:', timeStr);
            }
        });

        checkInTimeInput.addEventListener("click", () => {
            if (fpTimecheckInTime.isOpen) {
                fpTimecheckInTime.close();
            } else {
                fpTimecheckInTime.open();
            }
        });

        const checkOutTimeInput = document.getElementById("checkOutTime");
        let fpTimecheckOutTime = flatpickr(checkOutTimeInput, {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            clickOpens: false,
            onChange: function(selectedDates, timeStr) {
                // console.log('Check-out Time Selected:', timeStr);
            }
        });

        checkOutTimeInput.addEventListener("click", () => {
            if (fpTimecheckOutTime.isOpen) {
                fpTimecheckOutTime.close();
            } else {
                fpTimecheckOutTime.open();
            }
        });

        function timeFormat(value) {
            if (!value) return "12:00"; // Default time
            if (typeof value === 'string') {
                // Ensure string is in HH:mm format
                const [hours, minutes] = value.split(':');
                return `${hours.padStart(2, '0')}:${minutes?.padStart(2, '0') || '00'}`;
            } else if (typeof value === 'object' && value.hours && value.minutes) {
                // Convert object to HH:mm
                return `${String(value.hours).padStart(2, '0')}:${String(value.minutes).padStart(2, '0')}`;
            }
            return "12:00"; // Fallback
        }

        function currFormat(num) {
            return new Intl.NumberFormat('en-IN', {
                maximumFractionDigits: 0,
                currency: 'INR'
            }).format(num);
        }

        function currFormatTotal(num) {
            return new Intl.NumberFormat('en-IN', {
                maximumFractionDigits: 0,
                currency: 'INR'
            }).format(num);
        }

        updateTimeFields();
        function updateTimeFields() {
            // console.log('Updating time fields:', { checkInTime, checkOutTime });
            if (checkInTime) {
                $('#checkInTime').val(checkInTime);
                fpTimecheckInTime.setDate(checkInTime, false, 'H:i');
            }
            if (checkOutTime) {
                $('#checkOutTime').val(checkOutTime);
                fpTimecheckOutTime.setDate(checkOutTime, false, 'H:i');
            }
        }
    });

</script>

<script>
    $(document).on('change', '#company_info', function () {
        if ($(this).is(':checked')) {
            $('.company-info-fields').slideDown();
        } else {
            $('.company-info-fields').slideUp();
        }
    });

    initCityDropdown();
    function initCityDropdown() {
        const stateSelect = document.getElementById('state');
        const citySelect = document.getElementById('city');

        if (!stateSelect || !citySelect) {
            console.warn('State or City select not found');
            return;
        }

        stateSelect.addEventListener('change', function () {
            const stateId = this.value;
            citySelect.innerHTML = '<option value="">Select City</option>';

            if (stateId) {
                $.ajax({
                    url: `{{ url("pms/user/get-cities") }}/${stateId}`,
                    type: 'GET',
                    dataType: 'json',
                    success: function (data) {
                        data.forEach(city => {
                            const option = document.createElement('option');
                            option.value = city.id;
                            option.textContent = city.city_name;
                            citySelect.appendChild(option);
                        });
                    },
                    error: function () {
                        citySelect.innerHTML = '<option value="">No cities found</option>';
                    }
                });
            }
        });

        // Trigger city load if a state is already selected
        if (stateSelect.value) {
            stateSelect.dispatchEvent(new Event('change'));
        }
    }


</script>
