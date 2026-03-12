@extends('pms.layouts.app')
@section('content')
<meta name="_token" content="{{ csrf_token() }}">
<style>
    .ulTab {
        list-style-type: none;
        margin: 0;
        padding: 0;
        overflow-x: auto;
    }
    @media (max-width: 991.98px) {
        .ulTab {
            display: flex;
        }
    }
    .ulTab li {
        margin: 10px 5px;
    }
    .ulTab li a {
        border: 0px;
        padding: 10px 15px;
        background-color: #fff;
        width: 100%;
        border-radius: 6px !important;
        text-align: left;
        border: 1px solid #0E0E0E;
        display: block;
        text-decoration: none;
    }
    .ulTab li a.active {
        border: 0px;
        padding: 10px 15px;
        color: #fff;
        background-color: #0e0e0e;
    }
    .is-invalid {
        border: 1px solid red;
        border-radius: 6px;
    }
    .border-danger {
        border: 1px solid red;
    }
    .small-input-group input {
        max-width: 100px;
    }
</style>

@php $routeName = Route::currentRouteName(); @endphp
<section class="section">
    <div class="container-fluid">
        <div class="title">
            <div class="row gx-2 align-items-center">
                <div class="col">
                    <h1 class="fs-5 mb-0">New Booking</h1>
                </div>
                <div class="col-auto">
                    <a href="{{ route('pms.booking.list') }}" class="btn d-flex btn-small rounded-2 btn-secondary">
                        <i class="bi bi-list-task me-2"></i>
                        Manage
                    </a>
                </div>
            </div>
        </div>
        <div class="content-box p-3">
            <div class="row g-3 g-md-5">
                <div class="col-12 col-md-3">
                    <ul class="ulTab">
                        <li class="list-group-item">
                            <a href="{{ route('pms.booking.bylocation') }}" class="{{ $routeName == 'pms.booking.bylocation' ? 'active' : '' }}">By Location</a>
                        </li>
                        <li class="list-group-item">
                            <a href="{{ route('pms.booking.byproperty') }}" class="{{ $routeName == 'pms.booking.byproperty' ? 'active' : '' }}">By Property</a>
                        </li>
                    </ul>
                </div>
                <div class="col-12 col-md">
                    <div class="form-box">
                        <div class="booking-filter">
                            <form id="searchForm">
                                <div class="row gy-4">
                                    <div class="col-12">
                                        <div class="links-box">
                                            <div id="locationLoading" class="d-flex justify-content-center py-4">
                                                <div class="spinner-border" role="status"></div>
                                            </div>
                                            <div class="row g-2 g-md-3" id="locationList">
                                                <!-- Locations will be loaded here -->
                                            </div>
                                            <div class="invalid-feedback d-block" id="locationError"></div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="search-location-properties">
                                            <div class="row gy-3 gx-2 gx-md-3">
                                                <div class="col-6 col-lg-auto">
                                                    <div class="form-field mb-0">
                                                        <label for="checkInDate">Arrival<span class="text-danger">*</span></label>
                                                        <input type="date" id="checkInDate" name="check-in-date" class="form-control flatpickr" required>
                                                        <div class="invalid-feedback" id="checkInDateError"></div>
                                                    </div>
                                                </div>
                                                <div class="col-6 col-lg-auto">
                                                    <div class="form-field mb-0">
                                                        <label for="checkOutDate">Departure<span class="text-danger">*</span></label>
                                                        <input type="date" id="checkOutDate" name="check-out-date" class="form-control flatpickr" required>
                                                        <div class="invalid-feedback" id="checkOutDateError"></div>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-lg">
                                                    <div class="row gx-2 gy-3 g-md-3">
                                                        <div class="col-12 col-sm-auto">
                                                            <div class="form-field mb-0">
                                                                <label for="no_adults">No. of Adults(0-10)</label>
                                                                <select name="no_adults" id="no_adults" class="form-control form-select">
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-12 col-sm-auto">
                                                            <div class="form-field mb-0">
                                                                <label for="no_children">No. of Children(Up to 10 yrs)</label>
                                                                <select name="no_children" id="no_children" class="form-control form-select">
                                                                    <option value="" selected>Please Select</option>
                                                                    <option value="0" selected>0</option>
                                                                    <option value="1">1</option>
                                                                    <option value="2">2</option>
                                                                    <option value="3">3</option>
                                                                    <option value="4">4</option>
                                                                </select>
                                                            </div>
                                                        </div>


                                                        <div class="col-12 col-sm-auto">
                                                            <div class="form-field mb-0">
                                                                <label for="no_pets">No. of Pets</label>
                                                                 <select name="no_pets" id="no_pets" class="form-select">
                                                                    @for($i = 0; $i <= 10; $i++)
                                                                        <option value="{{ $i }}">{{ $i }}</option>
                                                                    @endfor
                                                                </select>
                                                            </div>
                                                        </div>

                                                    </div>
                                                </div>

                                                <div class="col-12 col-lg-auto align-self-end">
                                                            <button type="button" class="btn w-100 btn-primary fw-bold miw-120" id="searchBtn">
                                                                SEARCH
                                                            </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div id="searchResults" class="booking-search-results mt-4 pt-4 border-top d-none">
                            <div id="loadingSpinner" class="d-flex justify-content-center py-4 d-none">
                                <div class="spinner-border" role="status"></div>
                            </div>
                            <div id="noRecordMessage" class="message text-center d-none">
                                <h6 class="fw-bold">No Record Found!</h6>
                            </div>
                            <form id="bookingForm">
                                <div class="row gy-4">
                                    <div class="col-12">
                                        <div class="links-box">
                                            <div class="row g-2 g-md-3" id="propertyList">
                                                <!-- Properties will be loaded here -->
                                            </div>
                                            <div class="invalid-feedback d-block" id="propertyError"></div>
                                        </div>
                                    </div>
                                    <div id="rendered-property-details" class="mt-4"></div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<style>
.swal-toast-success {
    background-color: #28a745 !important; /* green */
    color: white;
}
.swal-toast-error {
    background-color: #dc3545 !important; /* red */
    color: white;
}
.swal-toast-warning {
    background-color: #ffc107 !important; /* yellow */
    color: black;
}
.swal-toast-info {
    background-color: #17a2b8 !important; /* blue */
    color: white;
}
</style>
<script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/dayjs@1/dayjs.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script>
$(document).ready(function() {
    // console.log('Document ready executed');
    try {
        // State variables
        let location = [];
        let homeList = [];
        let homePrices = {};
        let vLocationId = '';
        let vHomeId = '';
        let currentDay = dayjs();
        let checkInDate = '';
        let checkOutDate = '';
        let checkOutMinDate = currentDay.format();
        let noRecord = false;
        let isLoading = false;
        let isSearchLoading = false;
        let isSubmitLoading = false;
        let noOfNights = '';
        let tax = 0;
        let taxAmount = 0;
        let totalAmount = '';
        let discountAmount = '';
        let price = '';
        let no_children = '';
        let no_adults = 1;
        let petChargePerPet = 0;
        let totalPetCharge = 0;
        let no_pets = 0;
        let gstText = 'Exclusive';
        let isInvoiceRequired = 0;
        let state = null;
        let gstSlab = [];
        let guestIncluded = '';
        let extraGuestCharge = 0;
        let extraGuestChargePerNight = '';
        let totalGuest = '';
        let extraAddedGuestNumber = '';
        let isHomePriceLoading = false;
        let isPropertyBookingForm = false;
        let addOnsTotalAmount = '';
        let addOnsDiscountTotalAmount = '';
        let adOnsDiscountAmount = '';
        let isBlock = 0;
        let booking_note = '';
        let checkInTime = '';
        let checkOutTime = '';
        let pType = '';

        // Flatpickr for date inputs
        const checkInDateInput = document.getElementById("checkInDate");
        let fpcheckInDate = flatpickr(checkInDateInput, {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            minDate: "today",
            // clickOpens: false,
            onChange: function(selectedDates, dateStr) {
                if (selectedDates.length) {
                    let minCheckOutDate = dayjs(dateStr).add(1, 'day').format('YYYY-MM-DD');
                    fpcheckOutDate.set('minDate', minCheckOutDate);
                    if (checkOutDateInput.value && dayjs(checkOutDateInput.value).isSameOrBefore(dayjs(dateStr))) {
                        checkOutDateInput.value = '';
                    }
                    // console.log('Check-in Date Selected:', dateStr);
                    // Set checkout calendar view to minCheckOutDate and open
                    fpcheckOutDate.jumpToDate(minCheckOutDate);
                    fpcheckOutDate.open();
                }
            }
        });

        checkInDateInput.addEventListener("click", () => {
            if (fpcheckInDate.isOpen) {
                fpcheckInDate.close();
            } else {
                fpcheckInDate.open();
            }
        });

        const checkOutDateInput = document.getElementById("checkOutDate");
        let fpcheckOutDate = flatpickr(checkOutDateInput, {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            onChange: function(selectedDates, dateStr) {
                // console.log('Check-out Date Selected:', dateStr);
            }
        });

        checkOutDateInput.addEventListener("click", () => {
            if (fpcheckOutDate.isOpen) {
                fpcheckOutDate.close();
            } else {
                fpcheckOutDate.open();
            }
        });

        // Flatpickr for time inputs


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

        // Helper functions
        function showError(elementId, message) {
            $(`#${elementId}`).addClass('is-invalid');
            $(`#${elementId}Error`).text(message).show();
        }

        function clearError(elementId) {
            $(`#${elementId}`).removeClass('is-invalid');
            $(`#${elementId}Error`).text('').hide();
        }

        function showToast(message, type = 'success') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type,
                title: message,
                showConfirmButton: false,
                timer: 3000,
                customClass: {
                    popup: `swal-toast-${type}`
                }
            });
        }

        // Get location list
        function getLocation() {
            $('#locationLoading').removeClass('d-none');
            $.ajax({
                url: '{{ route("pms.booking.locationfetch") }}',
                type: 'GET',
                success: function(res) {
                    // console.log('Location fetch response:', res);
                    if (res.status) {
                        location = res.data || [];
                        renderLocationList();
                    } else {
                        showToast('Failed to load locations', 'error');
                        $('#locationList').html('<div class="col-12"><p>No locations available.</p></div>');
                    }
                },
                error: function(error) {
                    console.error('Location fetch error:', error);
                    showToast('Error fetching locations: ' + (error.responseJSON?.message || 'Unknown error'), 'error');
                    $('#locationList').html('<div class="col-12"><p>No locations available.</p></div>');
                },
                complete: function() {
                    $('#locationLoading').addClass('d-none');
                }
            });
        }

        function renderLocationList() {
            let html = '';
            location.forEach((obj, idx) => {
                html += `
                    <div class="col-6 col-md-4 col-lg-3 col-xxl-auto">
                        <div class="label-radio">
                            <input type="radio" name="location[]" id="lr${idx}" value="${obj.id}" ${vLocationId === obj.id ? 'checked' : ''}>
                            <label for="lr${idx}">
                                <h3>${obj.location_name}</h3>
                            </label>
                        </div>
                    </div>
                `;
            });
            $('#locationList').html(html);

            $('input[name="location[]"]').change(function() {
                vLocationId = $(this).val();
                $('#locationError').hide();
                $('input[name="location[]"]').closest('.label-radio').removeClass('border-danger');
                onLocationChange();
            });
        }

        function onLocationChange() {
            if (checkInDate && checkOutDate) {
                homeList = [];
                $('#propertyList').html('');
                $('#searchResults').addClass('d-none');
                $('#propertyBookingForm').addClass('d-none');
            }
        }

        // Search form submission
        $('#searchBtn').on('click', function(e) {
            // console.log('Search button clicked');
            e.preventDefault();

            // Validate form
            let isValid = true;
            if (!$('input[name="location[]"]:checked').val()) {
                $('input[name="location[]"]').closest('.label-radio').addClass('border-danger');
                $('#locationError').hide();
                isValid = false;
            } else {
                $('input[name="location[]"]').closest('.label-radio').removeClass('border-danger');
                $('#locationError').hide();
            }

            if (!$('#checkInDate').val()) {
                showError('checkInDate', 'Please select check-in date');
                isValid = false;
            } else {
                clearError('checkInDate');
            }

            if (!$('#checkOutDate').val()) {
                showError('checkOutDate', 'Please select check-out date');
                isValid = false;
            }
            else {
                clearError('checkOutDate');
            }

            if (!isValid) return;

            isSearchLoading = true;
            isLoading = true;
            noRecord = true;

            $('#searchBtn').html('<span class="spinner-border spinner-border-sm" role="status"></span>');
            $('#loadingSpinner').removeClass('d-none');
            $('#noRecordMessage').addClass('d-none');
            $('#propertyBookingForm').addClass('d-none');
            $('#searchResults').removeClass('d-none');

            vHomeId = '';
            isPropertyBookingForm = false;

            checkInDate = $('#checkInDate').val();
            checkOutDate = $('#checkOutDate').val();
            no_adults = $('#no_adults').val();
            no_pets = $('#no_pets').val();
            no_children = $('#no_children').val();

            $.ajax({
                url: '{{ route("pms.booking.bylocationPropertyList") }}',
                type: 'POST',
                data: {
                    location_id: vLocationId,
                    checkin_date: checkInDate,
                    checkout_date: checkOutDate,
                    no_children: no_children,
                    no_adults: no_adults,
                    no_pets: no_pets,
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                success: function(res) {
                    // console.log('Property list response:', res);
                    if (res.status) {
                        homeList = res.data.property_list || [];
                        gstSlab = res.data.gst_slab || [];
                        noOfNights = res.data.no_of_nights || 0;
                        discountAmount = res.data.discount_amount || 0;
                        state = res.data.states || null;

                        // console.log('GST Slab from backend:', gstSlab); // Debug GST slab

                        if (res.data.is_gst_allowed == 1) {
                            gstText = "Inclusive";
                        }

                        noRecord = !homeList.length;
                        renderPropertyList();

                        if (noRecord) {
                            $('#noRecordMessage').removeClass('d-none');
                        }
                    } else {
                        showToast('Failed to load properties', 'error');
                    }
                },
                error: function(error) {
                    console.error('Property list error:', error);
                    showToast(error.responseJSON?.message || 'An error occurred', 'error');
                },
                complete: function() {
                    isSearchLoading = false;
                    isLoading = false;
                    $('#searchBtn').html('SEARCH');
                    $('#loadingSpinner').addClass('d-none');
                }
            });
        });

        function renderPropertyList() {
            let html = '';
            homeList.forEach((obj, idx) => {
                html += `
                    <div class="col-6 col-md-4 col-lg-3 col-xxl-auto">
                        <div class="label-radio">
                            <input type="radio" name="home[]" id="hr${idx}" value="${obj.id}" ${vHomeId === obj.id ? 'checked' : ''}>
                            <label for="hr${idx}">
                                <h3>${obj.home_name}</h3>
                                <p><strong>₹${currFormat(obj.price)}</strong> ₹${currFormat(obj.per_night_price)}/night</p>
                                <p><i class="bi bi-person"></i> ${obj.maximum_number_of_guests} Max Occupancy</p>
                            </label>
                        </div>
                    </div>
                `;
            });
            $('#propertyList').html(html);

            $('input[name="home[]"]').change(function() {
                vHomeId = $(this).val();
                $('#propertyError').hide();
                onHomeRadio(null, vHomeId, $('input[name="home[]"]').index(this));
            });
        }

         function onHomeRadio(e, id, idx) {
            if (id) {
                isPropertyBookingForm = true;
                $('#propertyBookingForm').removeClass('d-none');
            }
            isHomePriceLoading = true;

            $('#priceLoadingSpinner').removeClass('d-none');
            $('#propertyFormContent').addClass('d-none');

            let homeListFilter = homeList.filter((item) => {
                if (id == item.id) {
                    return item;
                }
            });

            let property = homeListFilter[0] || {};

            let checkInDate = $('#checkInDate').val();
            let checkOutDate = $('#checkOutDate').val();
            let no_adults = $('#no_adults').val();
            let no_pets = $('#no_pets').val();
            let no_children = $('#no_children').val();



            let maxGuests = property.maximum_number_of_guests || 20;
            let noAdultsSelect = $('#no_adults');
            noAdultsSelect.empty(); // Clear existing options
            for (let i = 1; i <= maxGuests; i++) {
                noAdultsSelect.append(`<option value="${i}" ${i == no_adults ? 'selected' : ''}>${i}</option>`);
            }

            let formData = {
                check_in_date: checkInDate,
                check_out_date:checkOutDate,
                no_adults: $('#no_adults').val(),
                no_pets: no_pets,
                no_children: no_children,
                location_id: vLocationId,
                propertyId: property.id,
                pType: property.pType,
            };

            $.ajax({
                url: "{{ route('pms.booking.searchProperties') }}",
                method: "POST",
                data: formData,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                success: function(response) {
                    $('#search-btn-loader').addClass('d-none');
                    $('#search-btn-text').text('SEARCH').removeClass('opacity-50');
                    if (response.status) {
                        if(response.data.propertyDetail){
                            $('#rendered-property-details').empty(); // Clear old content
                            if (typeof calculate === 'function') {
                                calculate();
                            }
                            $('#rendered-property-details').html(response.html);
                        }
                        // Inject the returned HTML into a div
                    }
                    else {
                        alert(response.message || 'No properties found.');
                    }
                },
                error: function(xhr) {
                    $('#search-btn-loader').addClass('d-none');

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;

                        if (errors.check_in_date) {
                            $('#check-in-date').addClass('is-invalid');
                            // Optionally show error below input
                            if (!$('#check-in-date').next('.invalid-feedback').length) {
                                $('#check-in-date').after('<div class="invalid-feedback">' + errors.check_in_date[0] + '</div>');
                            }
                        }
                    }
                    else {
                        // alert('Something went wrong. Please try again.');
                        $('#rendered-property-details').empty();
                        $('#rendered-property-details').html('No record found.');
                        console.error(xhr.responseText);
                    }
                }
            });



        }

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

        function renderPriceDetails() {

            // Calculate original total before discount
            const originalTotal = Number(price || 0) + Number(extraGuestCharge || 0);

            // Ensure totalAmount is calculated from originalTotal
            totalAmount = originalTotal - Number(discountAmount || 0);

            // Ensure totalAmount is not negative
            if (totalAmount < 0) {
                totalAmount = 0;
                discountAmount = originalTotal; // Cap discount at originalTotal
            }

            let html = `
                <tr>
                    <th>Price Per Night:</th>
                    <td>₹${currFormat(homePrices.per_night_price || 0)}</td>
                </tr>
                <tr>
                    <td>Number of Nights:</td>
                    <td>${noOfNights}</td>
                </tr>
                <tr>
                    <td>Base Price:</td>
                    <td>₹${currFormat(price || 0)}</td>
                </tr>
            `;

            // Add Extra Guest Charges row if extraGuestCharge > 0
            if (extraGuestCharge > 0) {
                html += `
                    <tr>
                        <td>Extra Guest Charges:</td>
                        <td>₹${currFormat(extraGuestCharge)}</td>
                    </tr>
                `;
            }

            html += `
                <tr>
                    <td>Discount:</td>
                    <td>
                        <div class="input-group small-input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" name="discount_amount" class="form-control" value="${discountAmount || ''}" data-max="${originalTotal.toFixed()}" min="0">
                            <div class="invalid-feedback">The value should be less than or equal to ₹${currFormatTotal(originalTotal)}</div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>Sub Total:</th>
                    <th>₹${currFormatTotal(totalAmount)}</th>
                </tr>
            `;

            if (homePrices.additional_charge && homePrices.additional_charge.length) {
                html += `
                    <tr>
                        <th>Add-ons</th>
                        <td></td>
                    </tr>
                `;

                homePrices.additional_charge.forEach((obj, index) => {
                    html += `
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input float-none" id="add-charge-${index}"
                                        name="additional_charge[${index}]" value="1" data-price="${obj.price}" ${obj.isAdditionalChargeChecked ? 'checked' : ''}>
                                    <label for="add-charge-${index}" class="fw-normal text-nowrap mb-0 ps-2">${obj.name}:</label>
                                </div>
                            </td>
                            <td>₹${currFormat(obj.final_price)}</td>
                        </tr>
                    `;
                });


                // Pet Fees
                if (homePrices.total_pet_charge && homePrices.total_pet_charge > 0) {
                    html += `
                        <tr>
                            <td>
                                <div class="form-check">
                                    <label for="addon_pet_charge" class="ps-2">
                                        Pet Fees:
                                    </label>
                                </div>
                            </td>
                            <td>₹${currFormat(homePrices.total_pet_charge)}</td>
                        </tr>
                    `;
                }



                html += `
                    <tr>
                        <td>Discount:</td>
                        <td>
                            <div class="input-group small-input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" name="add_ons_discount_amount" class="form-control" value="${adOnsDiscountAmount || ''}" data-max="${addOnsTotalAmount?.toFixed() || 0}" min="0">
                                <div class="invalid-feedback">The value should be less than or equal to ₹${currFormatTotal(addOnsTotalAmount || 0)}</div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th>Sub Total:</th>
                        <th>₹${currFormatTotal(addOnsDiscountTotalAmount || 0)}</th>
                    </tr>
                `;
            }

            const totalTaxable = totalTaxableAmount();
            const totalPayable = totalPayableAmount();

            html += `
                <tr>
                    <th>Total Taxable Amount:</th>
                    <td>₹${currFormatTotal(totalTaxable || 0)}</td>
                </tr>
                <tr>
                    <td>GST (${tax}%):</td>
                    <td>₹${currFormat(taxAmount || 0)}</td>
                </tr>
                <tr class="fs-6">
                    <th class="text-primary">Total Amount Payable:</th>
                    <th class="text-primary">₹${currFormatTotal(totalPayable || 0)}</th>
                </tr>
            `;

            $('#priceDetails').html(html);

            // Rebind event listeners for discount_amount
            $('input[name="discount_amount"]').off('input change keydown focus blur').on({
                input: function(e) {
                    const input = e.target;
                    const newValue = Number(input.value) || 0;
                    const max = Number(input.dataset.max) || originalTotal;

                    // Update discountAmount only if valid
                    if (newValue > max) {
                        input.classList.add('is-invalid');
                        $(input).next('.invalid-feedback').show();
                        discountAmount = 0; // Reset discountAmount
                        totalAmount = originalTotal; // Reset totalAmount
                    } else {
                        input.classList.remove('is-invalid');
                        $(input).next('.invalid-feedback').hide();
                        discountAmount = newValue;
                        totalAmount = originalTotal - discountAmount;
                    }

                    getSlabBaseGst(gstSlab);
                    // Defer rendering to blur or change
                },
                change: function(e) {
                    // Render on change (e.g., Enter or Tab)
                    renderPriceDetails();
                },
                keydown: function(e) {
                    if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                        e.preventDefault(); // Prevent number input arrow issues
                    }
                },
                focus: function() {
                    $(this).select(); // Select text for easy editing
                },
                blur: function() {
                    const input = this;
                    const max = Number(input.dataset.max) || originalTotal;

                    // If value is invalid or empty, clear the field and reset discount
                    if (Number(input.value) > max || !input.value) {
                        input.value = ''; // Clear the input
                        discountAmount = 0; // Reset discountAmount
                        totalAmount = originalTotal; // Reset totalAmount
                        input.classList.remove('is-invalid'); // Remove error styling
                        $(input).next('.invalid-feedback').hide(); // Hide error message
                    }

                    renderPriceDetails(); // Render to update table
                }
            });

            // Rebind event listeners for add_ons_discount_amount
            $('input[name="add_ons_discount_amount"]').off('input change keydown focus blur').on({
                input: function(e) {
                    const input = e.target;
                    const newValue = Number(input.value) || 0;
                    const max = Number(input.dataset.max) || 0;

                    // Update addOnsDiscountAmount only if valid
                    if (newValue > max) {
                        input.classList.add('is-invalid');
                        $(input).next('.invalid-feedback').show();
                        adOnsDiscountAmount = 0; // Reset adOnsDiscountAmount



                        addOnsDiscountTotalAmount = addOnsTotalAmount; // Reset addOnsDiscountTotalAmount
                    } else {
                        input.classList.remove('is-invalid');
                        $(input).next('.invalid-feedback').hide();
                        adOnsDiscountAmount = newValue;


                        addOnsDiscountTotalAmount = addOnsTotalAmount - adOnsDiscountAmount;
                    }

                    getSlabBaseGst(gstSlab);
                    // Defer rendering to blur
                },
                change: function() {
                    renderPriceDetails();
                },
                keydown: function(e) {
                    if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                        e.preventDefault();
                    }
                },
                focus: function() {
                    $(this).select();
                },
                blur: function() {
                    const input = this;
                    const max = Number(input.dataset.max) || 0;

                    // If value is invalid or empty, clear the field and reset discount
                    if (Number(input.value) > max || !input.value) {
                        input.value = ''; // Clear the input
                        adOnsDiscountAmount = 0; // Reset adOnsDiscountAmount
                        addOnsDiscountTotalAmount = addOnsTotalAmount; // Reset addOnsDiscountTotalAmount
                        input.classList.remove('is-invalid'); // Remove error styling
                        $(input).next('.invalid-feedback').hide(); // Hide error message
                    }

                    renderPriceDetails(); // Render to update table
                }
            });

            $('input[name^="additional_charge"]').off('change').on('change', onChangeAdditionalChargeCheckbox);
        }

        function getSlabBaseGst(list) {
            let totalTaxable = totalTaxableAmount();
            let slabAmount = totalTaxable >= 1 && noOfNights > 0 ? totalTaxable / noOfNights : 1;
            // console.log('GST Calculation Inputs:', {
            //     slabAmount,
            //     totalTaxable,
            //     noOfNights,
            //     gstSlab: list
            // });

            // Reset tax and taxAmount
            tax = 0;
            taxAmount = 0;

            if (slabAmount < 1 || !list || !list.length) {
                // console.log('No valid slabs or slabAmount < 1, setting tax to 0');
                taxAmount = 0;
            } else {
                // console.log('Checking GST slabs:', list);
                let matched = false;
                list.forEach((item, idx) => {
                    let start = Number(item.slabs_start) || 0;
                    let end = Number(item.slabs_upto) || Infinity;
                    // console.log('Slab Check:', {
                    //     index: idx,
                    //     slabs_start: start,
                    //     slabs_upto: end,
                    //     gst_percentage: item.gst_percentage,
                    //     slabAmount
                    // });

                    if (slabAmount >= start && slabAmount <= end) {
                        tax = Number(item.gst_percentage) || 0;
                        taxAmount = (totalTaxable * tax) / 100;
                        matched = true;
                        // console.log('Slab Matched:', {
                        //     tax,
                        //     taxAmount,
                        //     slabAmount,
                        //     start,
                        //     end
                        // });
                    }
                });

                if (!matched) {
                    // console.log('No slab matched for slabAmount:', slabAmount);
                }
            }

            // console.log('Final GST Result:', { tax, taxAmount, totalTaxable });
        }

        function onChangeAdditionalChargeCheckbox(e) {
            const index = $(e.target).attr('id').split('-')[2];
            const isChecked = e.target.checked ? 1 : 0;

            if (homePrices.additional_charge[index]) {
                homePrices.additional_charge[index].isAdditionalChargeChecked = isChecked;
            }

            let additionalPrice = 0;
            if (homePrices.additional_charge) {
                additionalPrice = homePrices.additional_charge.reduce((value, item) => {

                    let finalPrice = 0;
                    if (Number(item.isAdditionalChargeChecked) && item.type_option == 'Per_Night') {
                        finalPrice = item.price * noOfNights;
                    } else if (Number(item.isAdditionalChargeChecked)) {
                        finalPrice = item.price;
                    }
                    return value + finalPrice;
                }, 0);
            }


            addOnsTotalAmount = additionalPrice;
            addOnsDiscountTotalAmount = additionalPrice;
            adOnsDiscountAmount = '';
            $('input[name="add_ons_discount_amount"]').val('').removeClass('is-invalid');

            getSlabBaseGst(gstSlab);
            renderPriceDetails();
        }

        function totalTaxableAmount() {
            return Number(totalAmount || 0) + Number(addOnsDiscountTotalAmount || 0);
        }

        function totalPayableAmount() {
            return totalTaxableAmount() + Number(taxAmount || 0);
        }

        // Handle no_adults change
        $('#no_adults').on('change', function() {
            no_adults = $(this).val();
            if (vHomeId) {
                // Re-run onHomeRadio to recalculate prices
                onHomeRadio(null, vHomeId, $('input[name="home[]"]:checked').index());
            }
        });

        // Booking form submission
        $('#bookingFormBtn').on('click', function(e) {
            e.preventDefault();

            let isValid = true;
            if (!$('#email_address').val()) {
                showError('email_address', 'Please enter email address');
                isValid = false;
            } else if (!/^\S+@\S+\.\S+$/.test($('#email_address').val())) {
                showError('email_address', 'Please enter a valid email address');
                isValid = false;
            } else {
                clearError('email_address');
            }

            if (!$('#mobile_number').val()) {
                showError('mobile_number', 'Please enter mobile number');
                isValid = false;
            } else if (!/^\d+$/.test($('#mobile_number').val())) {
                showError('mobile_number', 'Please enter a valid mobile number');
                isValid = false;
            } else {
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

            if (!$('input[name="home[]"]:checked').val()) {
                $('#propertyError').text('Please select a property').show();
                $('input[name="home[]"]').closest('.label-radio').addClass('border-danger');
                isValid = false;
            } else {
                $('#propertyError').hide();
                $('input[name="home[]"]').closest('.label-radio').removeClass('border-danger');
            }

            if (!isValid) return;

            isSubmitLoading = true;
            $('#bookingFormBtn').html('<span class="spinner-border spinner-border-sm" role="status"></span>');

            let formData = {
                locationId: vLocationId,
                propertyId: vHomeId,
                checkInDate: checkInDate,
                checkOutDate: checkOutDate,
                noOfNights: noOfNights,
                no_pets: no_pets,
                total_pet_charge: homePrices.total_pet_charge,
                tax: tax,
                taxAmount: taxAmount,
                website_markup_price: homePrices.website_markup_price,
                netAmount: totalAmount,
                netPayableAmount: totalPayableAmount(),
                discount_amount: discountAmount,
                additional_charges: homePrices.additional_charge,
                type: 'Location',
                no_children: no_children,
                no_adult: no_adults,
                per_night_price: homePrices.per_night_price,
                initial_price: homePrices.initial_price,
                dont_block: $('#cbk-block').is(':checked') ? 1 : 0,
                is_invoice: isInvoiceRequired,
                id: '',
                tot_additional_charge_amount: addOnsDiscountTotalAmount,
                base_price: price,
                extra_guest_charge: extraGuestCharge,
                totalTaxableAmount: totalTaxableAmount(),
                booking_note: $('#booking_note').val(),
                checkin_time: $('#checkInTime').val() || '12:00',
                checkout_time: $('#checkOutTime').val() || '11:00',
                email_address: $('#email_address').val(),
                mobile_number: $('#mobile_number').val(),
                first_name: $('#first_name').val(),
                last_name: $('#last_name').val(),
                country_code: $('#countryCode').val(),
                type: pType,
            };

            // console.log('Form Data before submission:', formData); // Debug formData

            $.ajax({
                url: '{{ route("pms.booking.save") }}',
                type: 'POST',
                data: formData,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                success: function(res) {
                    if (res.status) {
                        showToast(res.message, 'success');
                        setTimeout(function() {
                            window.location.href = '{{ route("pms.booking.list") }}';
                        }, 2000);
                    }
                },
                error: function(error) {
                    console.error('Booking submission error:', error);
                    showToast(error.responseJSON?.message || 'An error occurred', 'error');
                    isSubmitLoading = false;
                    $('#bookingFormBtn').html('SUBMIT');
                }
            });
        });

        // Initialize on page load
        getLocation();
    } catch (error) {
        console.error('Document ready error:', error);
    }
});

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
@endsection
