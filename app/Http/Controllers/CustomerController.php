<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Repositories\CustomerRepository;
use Illuminate\Support\Facades\Response;

/**
 * Class CustomerController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class CustomerController extends Controller
{
    /**
     * Customer model instance.
     *
     * @var Customer
     */
    private $customer_model;

    /**
     * CustomerRepository repository instance.
     *
     * @var CustomerRepository
     */
    private $customer_repository;

    /**
     * Create a new controller instance.
     *
     * @param Customer $customer_model
     * @param CustomerRepository $customer_repository
     */
    public function __construct(Customer $customer_model, CustomerRepository $customer_repository)
    {
        /*
         * Model namespace
         * using $this->customer_model can also access $this->customer_model->where('id', 1)->get();
         * */
        $this->customer_model = $customer_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of customers with other data (related tables).
         * */
        $this->customer_repository = $customer_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read Customer')) {
            abort('401', '401');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->customer_model->search($search);
        if ($request->filled('date_of_birth')) {
           $customers = $query->whereMonth('date_of_birth', $request->input('date_of_birth'));
        }
        $query->orderBy($sortBy, $sortDirection);
        if($perPage == -1){
            $customers = $query->get();
        }else{  
            $customers = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.customer.index', compact('customers', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Customer')) {
            abort('401', '401');
        }

        return view('admin.pages.customer.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Create Customer')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'crm_id' => 'required|string|unique:customers,crm_id',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'address1' => 'nullable|string|max:50',
            'address2' => 'nullable|string|max:50',
            'address3' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
            'postal_code' => 'nullable|string|max:15',
            'country_code' => 'required|string|max:3',
            'state_code' => 'nullable|string|max:3',
            'email' => 'nullable|email|max:50|unique:customers,email',
            'date_of_birth' => 'nullable|date',
            'mobile_no' => 'required|string|max:15|unique:customers,mobile_no',
            'ref_no' => 'nullable|string|max:25',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'distance_km' => 'nullable|numeric|between:0,999.99',
            'remarks' => 'nullable|string',
        ]);
    
        $input = $request->only([
            'crm_id', 'first_name', 'middle_name', 'last_name', 'address1', 'address2', 'address3',
            'city', 'postal_code', 'country_code', 'state_code', 'email', 'date_of_birth', 
            'mobile_no', 'ref_no', 'latitude', 'longitude', 'distance_km', 'remarks'
        ]);
    
        $customer = $this->customer_model->create($input);
    
        return redirect()->route('admin.customers.index')->with('flash_message', [
            'title' => '',
            'message' => 'Customer ' . $customer->first_name . ' ' . $customer->last_name . ' successfully added.',
            'type' => 'success'
        ]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        if (!auth()->user()->hasPermissionTo('Read Customer')) {
            abort('401', '401');
        }

        $customer = $this->customer_model->findOrFail($id);

        return view('admin.pages.customer.show', compact('customer'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (!auth()->user()->hasPermissionTo('Update Customer')) {
            abort('401', '401');
        }

        $customer = $this->customer_model->findOrFail($id);

        return view('admin.pages.customer.edit', compact('customer'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  int $id
     * @return \Illuminate\Http\Response
     * @throws \Illuminate\Validation\ValidationException
     */
    public function update(Request $request, $id)
    {
        if (!auth()->user()->hasPermissionTo('Update Customer')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'crm_id' => 'required|string|unique:customers,crm_id,' . $id,
            'first_name' => 'nullable|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'address1' => 'nullable|string|max:50',
            'address2' => 'nullable|string|max:50',
            'address3' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
            'postal_code' => 'nullable|string|max:15',
            'country_code' => 'required|string|max:3',
            'state_code' => 'nullable|string|max:3',
            'email' => 'nullable|email|max:50|unique:customers,email,' . $id,
            'date_of_birth' => 'nullable|date',
            'mobile_no' => 'required|string|max:15|unique:customers,mobile_no,' . $id,
            'ref_no' => 'nullable|string|max:25',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'distance_km' => 'nullable|numeric|between:0,999.99',
            'remarks' => 'nullable|string',
        ]);
    
        $customer = $this->customer_model->findOrFail($id);
    
        
        $input = $request->only([
            'crm_id', 'first_name', 'middle_name', 'last_name', 'address1', 'address2', 'address3',
            'city', 'postal_code', 'country_code', 'state_code', 'email', 'date_of_birth', 
            'mobile_no', 'ref_no', 'latitude', 'longitude', 'distance_km', 'remarks', 'is_active'
        ]);

        //check if is_active is not null
        if ($request->has('is_active')) {
            $input['is_active'] = 1;
        } else {
            $input['is_active'] = 0;
        }

        $customer->fill($input)->save();
    
        return redirect()->route('admin.customers.index')->with('flash_message', [
            'title' => '',
            'message' => 'Customer ' . $customer->first_name . ' ' . $customer->last_name . ' successfully updated.',
            'type' => 'success'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (!auth()->user()->hasPermissionTo('Delete Customer')) {
            abort('401', '401');
        }

        $customer = $this->customer_model->findOrFail($id);
        $customer->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Customer successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }

    /**
     * Get customer profile details
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile(Request $request)
    {
        $this->validate($request, [
            'customer_id' => 'required|integer|exists:customers,id'
        ]);

        $customer = $this->customer_model
            ->select(['id', 'first_name', 'last_name', 'email', 'mobile_no', 'date_of_birth'])
            ->findOrFail($request->customer_id);

        return response()->json([
            'status' => true,
            'data' => $customer
        ]);
    }

    /**
     * Update customer profile
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(Request $request)
    {
        $this->validate($request, [
            'customer_id' => 'required|integer|exists:customers,id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:50|unique:customers,email,' . $request->customer_id,
            'date_of_birth' => 'nullable|date',
            'mobile_no' => 'required|string|max:15|unique:customers,mobile_no,' . $request->customer_id,
        ]);

        $customer = $this->customer_model->findOrFail($request->customer_id);

        // Only include fields that are present in the request
        $updateData = $request->only([
            'first_name',
            'last_name',
            'email',
            'mobile_no'
        ]);

        // Check if 'date_of_birth' exists before updating to prevent overwriting
        if ($request->has('date_of_birth')) {
            $updateData['date_of_birth'] = $request->date_of_birth;
        }

        $customer->update($updateData);

        return response()->json([
            'status' => true,
            'message' => 'Profile updated successfully',
            'data' => $customer->only(['id', 'first_name', 'last_name', 'email', 'mobile_no', 'date_of_birth'])
        ]);
    }

    public function exportBirthday($dob)
    {
        $customers = $dob === 'All' ? Customer::all() : Customer::whereMonth('date_of_birth', $dob)->get();

        $monthName = $dob === 'All' ? 'All' : date('F', mktime(0, 0, 0, $dob, 1));

    
        $filename = 'Birthday ' . $monthName . '.csv';
    
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];
    
        $columns = [
            'id',
            'crm_id',
            'First Name',
            'Middle Name',
            'Last Name',
            'Address1',
            'Address2',
            'Address3',
            'City',
            'Postal Code',
            'Country Code',
            'State Code',
            'Email',
            'Date of Birth',
            'Mobile Number',
            'Latitude',
            'Longitude',
            'Current Loc Code',
            'Distance KM',
            'Remarks',
            'Is Active',
            'Cashback Rewards Points',
            'Cashback Prev Rewards Points',
            'Advocado Active Voucher ID',
            'Welcome Voucher',
            'Created at',
            'Deleted at'
        ];
    
        $callback = function () use ($customers, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($customers as $customer) {
                fputcsv($file, [
                    $customer->id,
                    $customer->crm_id,
                    $customer->first_name,
                    $customer->middle_name,
                    $customer->last_name,
                    $customer->address1,
                    $customer->address2,
                    $customer->address3,
                    $customer->city,
                    $customer->postal_code,
                    $customer->country_code,
                    $customer->state_code,
                    $customer->email,
                    $customer->date_of_birth,
                    $customer->mobile_no,
                    $customer->latitude,
                    $customer->longitude,
                    $customer->current_loc_code,
                    $customer->distance_km,
                    $customer->remarks,
                    $customer->is_active,
                    $customer->cashback_reward_points,
                    $customer->cashback_prev_reward_points,
                    $customer->advocado_active_voucher_id,
                    $customer->welcome_voucher,
                    $customer->created_at,
                    $customer->deleted_at
                ]);
            }
    
            fclose($file);
        };
    
        return Response::stream($callback, 200, $headers);
    }

    public function setVote(Request $request)
    {
        return Customer::where('id', $request->user_id)->update(['is_voted'=> true]);
    }

    public function getVote(Request $request)
    {
        return Customer::find($request->user_id)->is_voted;
    }

}
