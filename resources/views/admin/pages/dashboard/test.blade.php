@extends('admin.layouts.base')

@push('extrastylesheets')
<style type="text/css">
    .invoice {
        margin: 5%;
    }
    @media print {
          @page { 
              margin: 0; 
          }
          body {
              -webkit-print-color-adjust: exact;
        }
    }
    table {
        border-collapse: collapse;
    }
    table, td, th {
        padding: 5px;
    }
    .icon {
        height: 15px;
    }
    @font-face {
        font-family: CooperFont;
        src: url("dist/CooperBlackStd.otf") format("opentype");
    }
    table {
        width: 100%;
    }
    .border_weight {
        border: 2px solid #000000;
    }
    .gray {
        background-color: #D9D9D9 !important;
    }
    .top {
        border-top: 1px solid #000000;
        text-align: center;
    }
    .left {
        border-left: 1px solid #000000;
    }
    .bottom {
    
        border-bottom: 1px solid black;
    }
    .right {
        border-right: 1px solid black;
    }
    .height {
        height: 80px;
    }
    .alight_left {
        text-align: left;
    }
    .align_center {
        text-align: center;
    }
    .td_height {
        height: 50px;
    }
    .logo {
        float: left; 
        margin-right: 20px;
    }
    .jo_logo {
        font-family: 'CooperFont', serif;
        float:right;
        font-size: 20px;
    }
    .jo_number {
        float:right; 
        margin-top:35px; 
        margin-right: -200px;
    }
    .margin_top {
        margin-top: 30px;
    }
</style> 
@endpush

@section('content')
<div id="inventory-invoice">

    <div class="toolbar hidden-print">
        <div class="text-right">

            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="receiptPrices" name="receiptPrices" checked>
                <label class="form-check-label">Show item prices on receipt?</label>
            </div>

            <button id="printInvoice" class="btn btn-info"><i class="fa fa-print"></i> Print</button>
        </div>
        <hr>
    </div>
    <div class="invoice">
        {{-- <div class="row">
            <div class="col-md-6">
                <img src="{{ asset('public/logo.jpg') }}" width="10%" class="pull-left">
                <span style="font-weight: bold; font-size: 15px;">PCTECHPRO COMPUTER CENTER</span><br>
                Unit B-4 Alabang Zapote Road Pamplona Dos Las Pinas City<br>
                TIN No.: 288-544-825-000<br>
                Tel. No.: (02) 856-380-89 / 0917-139-9255
            </div>

            <div class="col-md-6">
                <div class="pull-right">
                    <b>
                        Date: MM/DD/YY<br>
                        Ref. No.: 0000
                    </b>
                </div>
            </div>
        </div> --}}
        <table class="margin_top">
            <tr>
                <td>
                    <img src="{{ asset('public/logo.jpg') }}" width="10%" class="pull-left">
                    <span style="font-weight: bold; font-size: 15px;">PCTECHPRO COMPUTER CENTER</span><br>
                    Unit B-4 Alabang Zapote Road Pamplona Dos Las Pinas City<br>
                    TIN No.: 288-544-825-000<br>
                    Tel. No.: (02) 856-380-89 / 0917-139-9255
                </td>
                <td>
                    <div class="pull-right">
                        <b>
                            Date: MM/DD/YY<br>
                            Ref. No.: 0000
                        </b>
                    </div>
                </td>
            </tr>
        </table>

        <table class="margin_top left right">
            <tr class="">
                <td class="bottom gray top right align_center"><b>SOLD TO</b></td>
                <td></td>
                <td></td>
                <td class="bottom gray top left align_center"><b>PAYMENT DETAILS</b></td>
            </tr>
            <tr class="td_height">
                <td width="40%" class="alight_left right bottom">
                    Name:<br>
                    Contact No.:
                </td>
                <td></td>
                <td></td>
                <td width="40%" class="align_center left bottom">
                    <table>
                        <tr>
                            <td>
                                <label for="cash">CASH</label>
                                <input type="checkbox" id="cash">
                            </td>
                            <td>
                                <label for="credit_card">CREDIT CARD</label>
                                <input type="checkbox" id="credit_card">
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="gcash">GCASH</label>
                                <input type="checkbox" id="gcash">
                            </td>
                            <td>
                                <label for="bank_trans">BANK TRANS.</label>
                                <input type="checkbox" id="bank_trans">
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="margin_top top align_center">
            <tr class="gray bottom">
                <td class="right left">Part No.</td>
                <td class="right">Items Description</td>
                <td width="10%" class="right">Qty</td>
                <td class="right">Unit Price</td>
                <td class="right">Total</td>
            </tr>

            
            <tr>
                <td class="right left">
                    
                </td>
                <td class="right">
                    
                </td>
                <td width="10%" class="right">
                    
                </td>
                <td class="right">
                    
                </td>
                <td class="right">
                    
                </td>
            </tr>

            <tr>
                <td class="right left">
                    
                </td>
                <td class="right">
                    
                </td>
                <td width="10%" class="right">
                    
                </td>
                <td class="right">
                    
                </td>
                <td class="right">
                    
                </td>
            </tr>

            <tr>
                <td class="right left">
                    
                </td>
                <td class="right">
                    
                </td>
                <td width="10%" class="right">
                    
                </td>
                <td class="right">
                    
                </td>
                <td class="right">
                    
                </td>
            </tr>

            <!-- last item-->
            <tr class="bottom">
                <td class="right left">
                    
                </td>
                <td class="right">
                    
                </td>
                <td width="10%" class="right">
                    
                </td>
                <td class="right">
                    
                </td>
                <td class="right">
                    
                </td>
            </tr>

            <tr>
                <td colspan="3">
                    Received the above items in order and good condition.
                </td>
                <td class="left bottom">
                    <b>TOTAL:</b>
                </td>
                <td class="right bottom">
                    1,000
                </td>
            </tr>
            
        </table>
        <br>
        <span class="margin_top">Warranty Agreement:</span><br>
        No Refund. Change items only/Physical Damage Void Warranty/No Box No Warranty.<br>
        No receipt No Warranty Policy - No Warranty on FREE ITEMS<br>
        1 Week Outright Replacement Pull-out if no stock/1 Year Warranty on Brandnew<br>
        Change for different item applies only of the box and accessories are in good condition<br>
        Casing 1 month - AiO Cooler - 3 months<br>

        <table class="margin_top">
            <tr>
                <td>
                    
                </td>
                <td>
                    
                </td>
                <td>
                    
                </td>
                <td>
                    
                </td>
                <td>
                    <div class="pull-right">
                        ______________________
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    
                </td>
                <td>
                    
                </td>
                <td>
                    
                </td>
                <td>
                    
                </td>
                <td>
                    <div class="pull-right">
                        Customer Signature
                    </div>
                </td>
            </tr>
        </table>

        {{-- <table class="top left right">
            <tr>
                <td class="gray right" width="25%">CONTACT PERSON</td>
                <td class="right"><b>asd</b></td>
                <td class="gray right" width="20%">REQUEST DATE</td>
                <td width="15%">asd</td>
            </tr>
            <tr class="top">
                <td class="gray right" width="25%">VISITING PERSONNEL</td>
                <td class="right"><b>asdasd</b></td>
                <td class="gray right" width="15%">VISIT DATE</td>
                <td width="15%">asdasd</td>
            </tr>
            <tr class="top">
                <th colspan="4" class="gray align_center">REQUEST INFORMATION</th>
            </tr>
            <tr class="top">
                <td colspan="4">asdasd</td>
            </tr>
            <tr class="top">
                <th colspan="4" class="gray align_center">ACTIONS TAKEN</th>
            </tr>
            <tr class="top">
                <td colspan="4" class="height"></td>
            </tr>
            <tr class="top">
                <th colspan="4" class="gray align_center">VISITING PERSONNEL EVALUATION</th>
            </tr>
            <tr class="top">
                <td colspan="4">(Strictly to be filled-out by the Client)</td>
            </tr>
        </table>
        <table class="top left right">
            <tr>
                <th class="right">CRITERIA</th>
                <th class="right" width="10%">RATING</th>
                <th>REMARKS</th>
            </tr>
            <tr class="top">
                <td class="alight_left right">Attitude</td>
                <td class="right"></td>
                <td></td>
            </tr>
            <tr class="top">
                <td class="alight_left right">Customer Service</td>
                <td class="right"></td>
                <td></td>
            </tr>
            <tr class="top">
                <td class="alight_left right">Initiative</td>
                <td class="right"></td>
                <td></td>
            </tr>
            <tr class="top">
                <td class="alight_left right">Problem Solving Skills</td>
                <td class="right"></td>
                <td></td>
            </tr>
            <tr class="top">
                <td class="alight_left right">Quality of Works</td>
                <td class="right"></td>
                <td></td>
            </tr>
            <tr class="top bottom">
                <td class="alight_left right">Relationship with co-worker</td>
                <td class="right"></td>
                <td></td>
            </tr>
        </table>
        <table>
            <tr>
                <th class="align_center">Ratings: 3 - Excellent 2 - Very Good - 1 - Need Improvement</th>
            </tr>
        </table>
        <table class="border_weight">
            <tr class="td_height">
                <td class="right align_center" width="20%">Prepared by</td>
                <td class="right"></td>
                <td class="right align_center" width="20%">Conforme</td>
                <td></td>
            </tr>
            <tr class="top gray">
                <td class="right">APPTOPUS</td>
                <td class="right">asdas</td>
                <td class="right">CLIENT</td>
                <td>asd</td>
            </tr>
            <tr class="top td_height">
                <td class="right" width="20%">Approved by</td>
                <td class="right"></td>
                <td class="right" width="20%">Contact Number</td>
                <td></td>
            </tr>
            <tr class="top gray">
                <td class="right">APPTOPUS</td>
                <td class="right">KJO/EJO/LAO</td>
                <td class="right">CLIENT</td>
                <td>CELLPHONE NUMBER FOR JOB VERIFICATION</td>
            </tr>
        </table> --}}
    </div>
</div>
@endsection

@push('extrascripts')
    <script>
         $('#printInvoice').click(function() {
            Popup($('.invoice')[0].outerHTML);
            function Popup(data) {
                window.print();
                return true;
            }
        });

        $('#receiptPrices').on('click', function () {
            var isChecked = $(this).prop('checked');

            if (isChecked) {
                $('.priceChecked').show();
                $('.totalz').removeClass('totalz').addClass('unit');
            } else {
                $('.priceChecked').hide();
                $('.unit').removeClass('unit').addClass('totalz');
            }

        });
    </script>
@endpush