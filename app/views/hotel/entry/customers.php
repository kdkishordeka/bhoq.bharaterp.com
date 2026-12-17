<?php
$hotel_permissions = [
    "customers" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_CUSTOMERS),
        "create" => UserSettings::canCreate(UserSettings::HOTEL_CUSTOMERS),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_CUSTOMERS),
        "delete" => UserSettings::canDelete(UserSettings::HOTEL_CUSTOMERS)
    ],
    "reports" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_REPORTS)
    ]
];
require view_path . "/global/head.php";
?>

<head>
    <style>
        td.customer-info-cell {
            white-space: normal;
            word-wrap: break-word;
        }
    </style>
</head>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Hotel Customers</h4>
                    <h6>Manage Hotel Customers</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <?php if ($hotel_permissions["reports"]["read"]): ?>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="/assets/img/icons/excel.svg" alt="img"></a></li>
                <?php endif; ?>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" onclick="customerDataTable.ajax.reload()"><i class="ti ti-refresh"></i></a></li>
            </ul>
            <?php if ($hotel_permissions["customers"]["create"]): ?>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_customer_btn"><i class="ti ti-circle-plus me-1"></i>NEW CUSTOMER</a>
            </div>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width: 15px">Sl No</th>
                                <th>Full Name</th>
                                <th>Mobile Number<br>Email-ID</th>
                                <th>Gender</th>
                                 <th>Nationality</th>
                                 <th>Country</th>
                                <th style="width: 20px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
  
</div>

<!-- Add/Edit Customer Sidebar -->
<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="customer_details_sidebar">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between" style="margin-bottom: 20px;">
                    <div class="page-title">
                        <h4 id="sidebar_title">Add New Customer</h4>
                    </div>
                    <div class="page-btn">
                        <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back To List</a>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body" style="padding: 15px;">
                        <form id="customer_form">
                            <input type="hidden" name="ID" id="ID" value="0" />
                            <input type="hidden" name="UUID" id="UUID" />
                           
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Full Name <span class="text-danger">*</span>:</label>
                                        <input type="text" class="form-control" name="FULL_NAME" id="FULL_NAME" placeholder="Enter Full Name">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Mobile Number <span class="text-danger">*</span>:</label>
                                        <input type="text" class="form-control" name="MOBILE_NUMBER" id="MOBILE_NUMBER" placeholder="Enter Mobile Number">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Email:</label>
                                        <input type="email" class="form-control" name="EMAIL" id="EMAIL" placeholder="Enter Email Address">
                                    </div>
                                </div>
                                 <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Alternate Mobile:</label>
                                        <input type="text" class="form-control" name="ALTERNATE_MOBILE" id="ALTERNATE_MOBILE" placeholder="Alternate Contact">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Date of Birth:</label>
                                        <input type="date" class="form-control" name="DATE_OF_BIRTH" id="DATE_OF_BIRTH">
                                    </div>
                                </div>
                                 <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Gender:</label>
                                        <select class="form-control" name="GENDER" id="GENDER">
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Nationality:</label>
                                        <input type="text" class="form-control" name="NATIONALITY" id="NATIONALITY" value="Indian">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Country:</label>
                                        <input type="text" class="form-control" name="COUNTRY" id="COUNTRY" value="India">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="input-blocks">
                                        <label>Address:</label>
                                        <input type="text" class="form-control" name="ADDRESS_LINE1" id="ADDRESS_LINE1" placeholder="Address Line 1">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="input-blocks">
                                        <input type="text" class="form-control" name="CITY" id="CITY" placeholder="City">
                                    </div>
                                </div>
                                 <div class="col-md-4">
                                    <div class="input-blocks">
                                        <input type="text" class="form-control" name="STATE" id="STATE" placeholder="State">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="input-blocks">
                                        <input type="text" class="form-control" name="ZIP_CODE" id="ZIP_CODE" placeholder="ZIP Code">
                                    </div>
                                </div>
                                
                                <div class="col-12 mt-3">
                                     <div class="input-blocks">
                                         <label>Remarks:</label>
                                         <textarea class="form-control" name="REMARKS" id="REMARKS" rows="3"></textarea>
                                     </div>
                                </div>

                                <div class="col-md-6 mt-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="VIP" id="VIP" value="1">
                                        <label class="form-check-label" for="VIP">VIP Customer</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mt-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="BLACKLISTED" id="BLACKLISTED" value="1">
                                        <label class="form-check-label" for="BLACKLISTED">Blacklisted</label>
                                    </div>
                                </div>

                                <div class="col-12 text-end mt-4">
                                    <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                                    <?php if ($hotel_permissions["customers"]["create"] || $hotel_permissions["customers"]["update"]): ?>
                                    <button type="button" class="btn btn-submit" id="submit_btn">Submit</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="cancel_reserv_sidebar" style="width: 60%;">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title">Delete Customer</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <form id="cancel_reserv__form">
                    <input type="hidden" name="ID" id="CANCEL_ID" value="0" />
                    <input type="hidden" name="IS_ACTIVE" id="IS_ACTIVE" value="-1" />
                    <input type="hidden" name="BLACKLISTED" id="BLACKLISTED" value="1" />
                      <div class="row">
                    <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Full Name <span class="text-danger">*</span>:</label>
                                        <input type="text" class="form-control" id="FULL_NAME_cancel" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Mobile Number <span class="text-danger">*</span>:</label>
                                        <input type="text" class="form-control" id="MOBILE_NUMBER_camcel" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Email:</label>
                                        <input type="email" class="form-control"  id="EMAIL_cancel" readonly>
                                    </div>
                                </div>
                           <div class="col-md-6">
                                    <div class="input-blocks">
                                        <label>Address:</label>
                                        <input type="text" class="form-control"  id="ADDRESS_LINE1_cancel" readonly>
                                    </div>
                                </div>
                         <div class="col-md-12">
                            <div class="input-blocks">
                                <label>Remarks:</label>
                                <textarea class="form-control" rows="2" id="REMARKS_cancel" name="REMARKS"></textarea>
                            </div>
                        </div>

                    </div>
                    <div class="col-12 text-end mt-4">
                        <button type="button" class="btn btn-cancel" data-bs-dismiss="offcanvas">Cancel</button>
                        <?php if ($hotel_permissions["customers"]["delete"]): ?>
                        <button type="button" class="btn btn-submit" id="cancel_reserv_submit_btn">Delete Customer</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>



<div class="offcanvas offcanvas-end em-payrol-add" tabindex="-1" id="customer_details" style="max-width: 950px!important; width: 100%!important">
    <div class="offcanvas-body p-0">
        <div class="page-wrapper-new">
            <div class="content">
                <div class="page-header justify-content-between mb-4">
                    <h4 id="sidebar_title">Customer Details</h4>
                    <a href="javascript:void(0);" class="btn btn-added" data-bs-dismiss="offcanvas"><i data-feather="arrow-left" class="me-2"></i>Back</a>
                </div>
                <div class="row">
                    <div class="productdetails">
                        <ul class="product-bar">
                            <li>
                                <h4>Customer Name</h4>
                                <h6 id="full_name"></h6>
                            </li>
                            <li>
                                <h4>Gender</h4>
                                <h6 id="gender"></h6>
                            </li>
                            <li>
                                <h4>Date of birth</h4>
                                <h6 id="dob"></h6>
                            </li>
                            <li>
                                <h4>Nationality</h4>
                                <h6 id="nationality"></h6>
                            </li>
                            <li>
                                <h4>Country</h4>
                                <h6 id="country"></h6>
                            </li>
                            <li>
                                <h4>State</h4>
                                <h6 id="state"></h6>
                            </li>
                            
                            <li>
                                <h4>City</h4>
                                <h6 id="city"></h6>
                            </li>
                            <li>
                                <h4>Zip Code</h4>
                                <h6 id="zip_code"></h6>
                            </li>
                            <li>
                                <h4>Mobile Number</h4>
                                <h6 id="mobile_number"></h6>
                            </li>
                            <li>
                                <h4>Alt.Number</h4>
                                <h6 id="alt_mobile"></h6>
                            </li>
                            <li>
                                <h4>Email-id</h4>
                                <h6 id="email"></h6>
                            </li>
                            <li>
                                <h4>Address</h4>
                                <h6 id="address"></h6>
                            </li>
                            <li>
                                <h4>ID Type</h4>
                                <h6 id="id_type"></h6>
                            </li>

                            <li>
                                <h4>ID number</h4>
                                <h6 id="id_number"></h6>
                            </li>
                            <li>
                                <h4>Created On</h4>
                                <h6 id="created_at"></h6>
                            </li>
                            <li>
                                <h4>Updated On </h4>
                                <h6 id="updated_at"></h6>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--/ Add/Edit Customer Sidebar -->

<?php require view_path . "/global/footer.php"; ?>

<script>
const HOTEL_PERMISSIONS = <?= json_encode($hotel_permissions) ?>;
const hotelCan = (area, action) => !!(HOTEL_PERMISSIONS[area] && HOTEL_PERMISSIONS[area][action]);
const hotelPermissionDenied = () => toastr.warning("You do not have permission for this action.");

let masterList = [];
    $(document).ready(() => {
        
        load_customer_table();
        handleFormSubmission();
        submit_delete_Customer();
        
        $('#add_customer_btn').on('click', function() {
            if (!hotelCan('customers', 'create')) return hotelPermissionDenied();
            $('#sidebar_title').text('Add New Customer');
            $('#customer_form')[0].reset();
            $('#ID').val(0);
            $('#customer_details_sidebar').offcanvas('show');
        });
    });

    const checkIsEmptyRed = (selector) => {
        const $element = $(selector);
        if (!$element.val() || $element.val().trim() === "") {
            $element.css("border", "1px solid red");
            $element.focus();
            return true;
        }
        $element.css("border", "");
        return false;
    };
    
    const handleFormSubmission = () => {
        $('#submit_btn').on('click', function(e) {
            e.preventDefault();
            const customerId = parseInt($('#ID').val() || 0, 10);
            if (customerId > 0 && !hotelCan('customers', 'update')) return hotelPermissionDenied();
            if (customerId <= 0 && !hotelCan('customers', 'create')) return hotelPermissionDenied();

            if (checkIsEmptyRed("#FULL_NAME")) return;
            if (checkIsEmptyRed("#MOBILE_NUMBER")) return;

            const submitBtn = $("#submit_btn");
            submitBtn.prop("disabled", true).text("Submitting...");

            $.ajax({
                url: "/api/customers/save",
                type: "POST",
                data: $("#customer_form").serialize(),
                headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success(json.SUB_MESSAGE, "Success");
                        $('#customer_details_sidebar').offcanvas('hide');
                      load_customer_table();
                    } else {
                         toastr.error(json.SUB_MESSAGE || "Failed to save customer.", "Error");
                    }
                },
                error: () => { toastr.error("An API error occurred.", "Error"); },
                complete: () => { submitBtn.prop("disabled", false).text("Submit"); }
            });
        });
    };
    
    
    
const load_customer_table = () => {
    $.ajax({
        url: "/api/customer/load_customers",
        type: "POST",
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: (json) => {
            // If dataType was 'json', jQuery might have already parsed it.
            // But let depends on how jQuery is behaving here.
            try {
                if(typeof json === 'string') json = JSON.parse(json);
                let success = parseInt(json.SUCCESS);
                masterList = success > 0 ? json.RS : [];
                updateDataTable();
            } catch(e) {
                console.error("JSON Parse Error", e);
                toastr.error("Server returned an invalid response.");
            }
        },
        error: (xhr) => {
            console.error("XHR Error:", xhr.status, xhr.responseText);
            toastr.error("API Error: " + xhr.status + " " + xhr.statusText);
        }
    });
};

const updateDataTable = () => {
    let table = $('.datatable').DataTable();
    table.clear();

    for (let i = 0; i < masterList.length; i++) {
        let row = masterList[i];

                        let activeActionItems = [];
                        activeActionItems.push(`
                            <li>
                               <a class="dropdown-item" onclick="viewBtnClick(${row.ID})">
                                    <i class="fa fa-eye me-2"></i>View Details
                                </a>
                            </li>
                        `);
                        if (hotelCan('customers', 'update')) {
                            activeActionItems.push(`
                                <li>
                                    <a class="dropdown-item" onclick="editCustomerBtnClick(${row.ID})">
                                        <i class="fa fa-pencil-alt me-2"></i>Edit Customer
                                    </a>
                                </li>
                            `);
                        }
                        if (hotelCan('customers', 'delete')) {
                            activeActionItems.push(`
                                <li>
                                    <a class="dropdown-item" onclick="deleteCustomerBtnClick(${row.ID})">
                                        <i class="fa fa-trash me-2"></i>Delete Customer
                                    </a>
                                </li>
                            `);
                        }

                        let actionItems = row.IS_ACTIVE == -1
                        ? `
                            <li>
                                <span class="dropdown-item text-muted">
                                    <i class="fa fa-ban me-2"></i>Customer is inactive
                                </span>
                            </li>
                          `
                        : activeActionItems.join('');

                    let newRow = [
                        i + 1,
                        `
                        <span class="${row.VIP == 1 ? 'vip-name' : ''}">
                                ${row.FULL_NAME ?? ""}
                            ${row.VIP == 1 ? '<i class="fa fa-star text-warning me-1" title="VIP Customer"></i>' : ''}
                        </span>
                        `,
                        `${row.MOBILE_NUMBER ?? ''}<br>${row.EMAIL ?? ''}`,
                        row.GENDER ?? "",
                        row.NATIONALITY ?? "",
                        row.COUNTRY ?? "",
                        `
                        <div class="text-center">
                            <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                                <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                            </a>
                            <ul class="dropdown-menu">
                                ${actionItems}
                            </ul>
                        </div>
                        `
                    ];


        table.row.add(newRow);
    }

    table.draw();
    table.column(0).nodes().to$().addClass('text-center');
      table.column(6).nodes().to$().addClass('text-center');
};

  
  
    const editCustomerBtnClick = (id) => {
        if (!hotelCan('customers', 'update')) return hotelPermissionDenied();
        $.ajax({
            url: `/api/customers/getById/${id}`,
            type: "GET",
            headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
            success: function(resp) {
                let json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) === 1 && json.RS) {
                    let customer = json.RS;
                    $('#sidebar_title').text('Edit Customer');
                    
                    for (const key in customer) {
                        const field = $(`#${key}`);
                        if (field.length) {
                            if (field.is(':checkbox')) {
                                field.prop('checked', parseInt(customer[key]) === 1);
                            } else {
                                field.val(customer[key]);
                            }
                        }
                    }
                    $('#ID').val(customer.ID);
                    $('#customer_details_sidebar').offcanvas('show');
                } else {
                    toastr.error("Could not find customer data.", "Error");
                }
            }
        });
    };
    


const deleteCustomerBtnClick = (id) => {
    if (!hotelCan('customers', 'delete')) return hotelPermissionDenied();
    let data = masterList.find(item => parseInt(item.ID) === parseInt(id));
    if(data){
        console.log(data);
         $('#CANCEL_ID').val(data.ID);
        $("#FULL_NAME_cancel").val(data.FULL_NAME);
        $("#EMAIL_cancel").val(data.EMAIL);
        $('#ADDRESS_LINE1_cancel').val(data.ADDRESS_LINE1);
        $('#REMARKS_cancel').val(data.REMARKS);
        $('#MOBILE_NUMBER_camcel').val(data.MOBILE_NUMBER || ''); 
         $('#UPDATED_AT_cancel').val(data.UPDATED_AT);
        
        $('#cancel_reserv_sidebar').offcanvas('show');
    }
};

 const submit_delete_Customer = () => {
        $("#cancel_reserv_submit_btn").on("click", (e) => {
            e.preventDefault();
            if (!hotelCan('customers', 'delete')) return hotelPermissionDenied();
            if (checkIsEmptyRed("#REMARKS_cancel")) {
                toastr.error("Remarks field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                $("#REMARKS_cancel").focus();
                return;
            }
           
//            $("#submit_btn").prop("disabled", true);
                 $.ajax({
                url: "/api/customer/Delete_customer",
                type: "POST",
                data: $("#cancel_reserv__form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                   success: (resp) => {
                    let json = JSON.parse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success(json.SUB_MESSAGE, "Success");
                        $('#cancel_reserv_sidebar').offcanvas('hide');
                    
                    } else {
                        toastr.error(json.SUB_MESSAGE, "Error");
                    }
                },
                error: () => {
                    toastr.error("An API error occurred.", "Error");
                }
            });
        });
    };
    
    
          const viewBtnClick = (id) => {
      console.log("Viewing Customer ID:", id); 
    
    if (!id) {
        toastr.error("Invalid Customer ID");
        return;
    }
    $.ajax({
        url: `/api/customer/get_id/${id}`,
        type: "GET",
        headers: {
             'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: (resp) => {
            console.log("Customer Details Response:", resp);
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                
                if (success > 0 && json.RS) {
                    const booking = json.RS; 

                        $("#full_name").text(booking.FULL_NAME ?? "-");
              $("#gender").text(booking.GENDER ?? "-");
              $("#dob").text(booking.DATE_OF_BIRTH ?? "-");
              $("#nationality").text(booking.NATIONALITY ?? "-");
              $("#country").text(booking.COUNTRY ?? "-");
              $("#state").text(booking.STATE ?? "-");
              $("#city").text(booking.CITY ?? "-");
              $("#zip_code").text(booking.ZIP_CODE ?? "-");
              $("#mobile_number").text(booking.MOBILE_NUMBER ?? "-");
              $("#alt_mobile").text(booking.ALTERNATE_MOBILE ?? "-");
              $("#email").text(booking.EMAIL ?? "-");
              $("#address").text(booking.ADDRESS_LINE1 ?? "-");
              $("#id_type").text(booking.ID_TYPE ?? "-");
              $("#id_number").text(booking.ID_NUMBER ?? "-");
              $("#created_at").text(booking.CREATED_AT ?? "-");
              $("#updated_at").text(booking.UPDATED_AT ?? "-");

            
             new bootstrap.Offcanvas("#customer_details").show();
            } else {
                toastr.warning(json.MESSAGE || "No details found");
            }
        },
        error: () => {
            toastr.error("Failed to load  details");
        }
    });
};
    
    const longToShortDate = (timestamp) => {
        if (!timestamp) return 'N/A';
        try {
            const date = new Date(timestamp * 1000);
            if (isNaN(date.getTime())) return 'Invalid Date';
            return `${String(date.getDate()).padStart(2, '0')}-${String(date.getMonth() + 1).padStart(2, '0')}-${date.getFullYear()}`;
        } catch (e) { return 'N/A'; }
    };
</script>
