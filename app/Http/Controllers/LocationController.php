<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Location;
use App\Models\LocationServiceHour;
use App\Repositories\LocationRepository;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * Class LocationController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class LocationController extends Controller
{
    /**
     * Location model instance.
     *
     * @var Location
     */
    private $location_model;
    private $location_service_hours;

    /**
     * LocationRepository repository instance.
     *
     * @var LocationRepository
     */
    private $location_repository;

    /**
     * Create a new controller instance.
     *
     * @param Location $location_model
     * @param LocationRepository $location_repository
     */
    public function __construct(Location $location_model, LocationRepository $location_repository ,LocationServiceHour $location_service_hours)
    {
        /*
         * Model namespace
         * using $this->location_model can also access $this->location_model->where('id', 1)->get();
         * */
        $this->location_model = $location_model;

        $this->location_service_hours = $location_service_hours;
        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of locations with other data (related tables).
         * */
        $this->location_repository = $location_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read Location')) {
            abort('401', 'Unauthorized');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->location_model->search($search);
        
        if (in_array($sortBy, ['withMenu'])) {
            if ($sortBy === 'withMenu') {
                $query->orderBy('with_menu', $sortDirection);
            }
            $query->select('locations.*');
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }
        if($perPage == -1){
            $locations = $query->get();
        }else{  
            $locations = $query->paginate($perPage)->appends(request()->all());
        }
        


        return view('admin.pages.location.index', compact('locations', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Location')) {
            abort('401', '401');
        }

        return view('admin.pages.location.create');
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
        if (!auth()->user()->hasPermissionTo('Create Location')) {
            abort(401, 'Unauthorized');
        }
    
        
        $this->validate($request, [
            'loc_code' => 'required|string|max:25|unique:locations,loc_code,NULL,id,deleted_at,NULL',
            'name' => 'required|string|max:100|unique:locations,name,NULL,id,deleted_at,NULL',
            'address' => 'required|string',
            'city' => 'required|string|max:50',
            'postal_code' => 'required|string|max:10',
            'country_code' => 'required|string|max:3',
            'state_code' => 'nullable|string|max:10',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);
    
        $input = $request->only([
            'loc_code', 'name', 'address', 'city', 'postal_code', 
            'country_code', 'state_code', 'latitude', 'longitude',
            'is_active'
        ]);
        $input['is_active'] = isset($input['is_active']) ? 1 : 0;
    
        $location = $this->location_model->create($input);
    
        return redirect()->route('admin.locations.index')->with('flash_message', [
            'title' => '',
            'message' => 'Location ' . $location->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Location')) {
            abort('401', '401');
        }

        $location = $this->location_model->findOrFail($id);

        return view('admin.pages.location.show', compact('location'));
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
        if (!auth()->user()->hasPermissionTo('Update Location')) {
            abort('401', '401');
        }

        $location = $this->location_model->findOrFail($id);

        return view('admin.pages.location.edit', compact('location'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  int $id
     * @return \Illuminate\Http\Response
     * @throws \Illuminate\Validation\ValidationException
     */
    public function update(Request $request, Location $location)
    {
        $validated = $request->validate([
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            // ... other validation rules
        ]);

        $location->update($validated);

        return redirect()->route('admin.locations.index')
            ->with('success', 'Location updated successfully');
    }
    
    public function service_hours($id)
    {
        if (!auth()->user()->hasPermissionTo('Update Location')) {
            abort('401', '401');
        }

        $location = $this->location_model->findOrFail($id);
        $location_service_hours = $this->location_service_hours->where('location_id',$id)->first();

        return view('admin.pages.location.servicehrs', compact('location','location_service_hours'));
    }
    public function update_servicehrs(Request $request,$location_id)
    {
        if (!auth()->user()->hasPermissionTo('Update Location')) {
            abort('401', '401');
        }
        
        $location_service_hours = $this->location_service_hours->where('location_id',$location_id)->first();
        $input = $request->only([
            'mon_operatinghrs',
            'mon_starttime',
            'mon_endtime',
                
            'tue_operatinghrs',
            'tue_starttime',
            'tue_endtime',
                
            'wed_operatinghrs',
            'wed_starttime',
            'wed_endtime',
                
            'thurs_operatinghrs',
            'thurs_starttime',
            'thurs_endtime',
                
            'fri_operatinghrs',
            'fri_starttime',
            'fri_endtime',
        
            'sat_operatinghrs',
            'sat_starttime',
            'sat_endtime',
        
            'sun_operatinghrs',
            'sun_starttime',
            'sun_endtime',
        
            'hol_operatinghrs',
            'hol_starttime',
            'hol_endtime',
        ]);
        $input['location_id'] = $location_id;

        $verified = true;
        $days = ["mon", "tue", "wed", "thurs", "fri", "sat", "sun", "hol"];

        foreach ($days as $day) {
            // Construct the variable names dynamically
            $operatingVar = $input[$day . "_operatinghrs"];
            if ($operatingVar == "custom") {
                $startVar = $input[$day . "_starttime"];
                $endVar = $input[$day . "_endtime"];
                
                $startTimestamp = strtotime($startVar);
                $endTimestamp   = strtotime($endVar);
                // Check if the end time is not later than the start time
                if ($endTimestamp <= $startTimestamp) {
                    
                    $verified = false;
                    // Optionally break out of the loop if one fails:
                    break;
                }
        }
            
        
        }
        if(!$verified){
            return redirect()->back()->withErrors(['error' => 'End Time cannot be less than or equal to Start Time.']);
        }



        if($location_service_hours!=null){
            $this->location_service_hours->where('location_id',$location_id)->update($input);
        }else{
             $this->location_service_hours->create($input);
        }
        return redirect()->back()->with('success', 'Service hours updated successfully.');
    }
    /**
     * Remove the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (!auth()->user()->hasPermissionTo('Delete Location')) {
            abort('401', '401');
        }

        $location = $this->location_model->findOrFail($id);
        $location->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Location successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }

    public function syncLocationById($id)
    {
        try {
            $location = $this->location_model->findOrFail($id);
            $locCode = $location->loc_code;
            // Run the sync command for a specific location
            Artisan::call('zeoniq:sync-menu', ['location_code' => $locCode]);

            return redirect()->route('admin.locations.index')->with('flash_message', [
                'title' => 'Success!',
                'message' => 'Location synced successfully!',
                'type' => 'success'
            ]);
        } catch (\Exception $e) {
            return redirect()->route('admin.locations.index')->with('flash_message', [
                'title' => 'Error!',
                'message' => 'Failed to sync location: ' . $e->getMessage(),
                'type' => 'error'
            ]);
        }
    }   
    
    public function sync()
    {
        try {
            // Run the sync command
            Artisan::call('zeoniq:sync-locations');

            // Get the output from the command
            $output = Artisan::output();

            // Flash success message with details using your application's format
            return redirect()->route('admin.locations.index')->with('flash_message2', [
                'title' => 'Success!',
                'message' => 'Locations synced successfully! ' . $output,
                'type' => 'success'
            ]);

        } catch (\Exception $e) {
            // Flash error message using your application's format
            return redirect()->route('admin.locations.index')->with('flash_message2', [
                'title' => 'Error!',
                'message' => 'Failed to sync locations: ' . $e->getMessage(),
                'type' => 'error'
            ]);
        }
    }
    public function syncMenu()
    {
        try {

            Artisan::call('zeoniq:sync-all-menus --queue --delay=2');
            $output = Artisan::output();
    
            return redirect()->route('admin.locations.index')
                ->with('flash_message2', [
                    'type' => 'info',
                    'title' => 'Menu Sync Queued',
                    'message' => "Menu sync has been queued. The sync will run in the background. Please wait..",
                ]);
    
        } catch (\Exception $e) {
            Log::error('Menu sync failed', ['error' => $e->getMessage()]);
            
            return redirect()->route('admin.locations.index')
                ->with('flash_message2', [
                    'type' => 'danger',
                    'title' => 'Sync Failed',
                    'message' => 'Failed to queue menu sync: ' . $e->getMessage()
                ]);
        }
    }

    public function checkQueueStatus()
    {
        try {
            $remainingJobs = DB::table('jobs')
                ->where('queue', 'menu-sync')
                ->count();

            return response()->json([
                'remaining' => $remainingJobs,
                'is_complete' => $remainingJobs === 0
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
