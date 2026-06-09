<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\POSDevice;
use App\Models\Location;
use App\Repositories\POSDeviceRepository;

/**
 * Class POSDeviceController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class POSDeviceController extends Controller
{
    /**
     * POSDevice model instance.
     *
     * @var POSDevice
     */
    private $pos_device_model;

    /**
     * POSDeviceRepository repository instance.
     *
     * @var POSDeviceRepository
     */
    private $pos_device_repository;

    /**
     * Create a new controller instance.
     *
     * @param POSDevice $pos_device_model
     * @param POSDeviceRepository $pos_device_repository
     */
    public function __construct(POSDevice $pos_device_model, POSDeviceRepository $pos_device_repository)
    {
        /*
         * Model namespace
         * using $this->pos_device_model can also access $this->pos_device_model->where('id', 1)->get();
         * */
        $this->pos_device_model = $pos_device_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of pos_devices with other data (related tables).
         * */
        $this->pos_device_repository = $pos_device_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index()
    {
        if (!auth()->user()->hasPermissionTo('Read POS Device')) {
            abort('401', '401');
        }

        $pos_devices = $this->pos_device_model->get();

        return view('admin.pages.pos_device.index', compact('pos_devices'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create POS Device')) {
            abort('401', '401');
        }

        $locations = Location::where('is_active', 1)->get();

        return view('admin.pages.pos_device.create', compact('locations'));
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
        if (!auth()->user()->hasPermissionTo('Create POS Device')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'device_code' => 'required|unique:pos_devices,device_code',
            'description' => 'nullable|string|max:255',
            'location_id' => 'required|exists:locations,id',
        ]);
    
        $input = $request->all();
        $input['is_active'] = isset($input['is_active']) ? 1 : 0;
    
        $pos_device = $this->pos_device_model->create($input);
    
        return redirect()->route('admin.pos_devices.index')->with('flash_message', [
            'title' => '',
            'message' => 'POS Device ' . $pos_device->device_code . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read POS Device')) {
            abort('401', '401');
        }

        $pos_device = $this->pos_device_model->findOrFail($id);

        return view('admin.pages.pos_device.show', compact('pos_device'));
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
        if (!auth()->user()->hasPermissionTo('Update POS Device')) {
            abort('401', '401');
        }

        $pos_device = $this->pos_device_model->findOrFail($id);
        $locations = Location::where('is_active', 1)->get();

        return view('admin.pages.pos_device.edit', compact('pos_device', 'locations'));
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
        if (!auth()->user()->hasPermissionTo('Update POS Device')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'device_code' => 'required|unique:pos_devices,device_code,' . $id,
            'description' => 'nullable|string|max:255',
            'location_id' => 'required|exists:locations,id',
        ]);
    
        $pos_device = $this->pos_device_model->findOrFail($id);
        $input = $request->all();
        $input['is_active'] = isset($input['is_active']) ? 1 : 0;
    
        $pos_device->fill($input)->save();
    
        return redirect()->route('admin.pos_devices.index')->with('flash_message', [
            'title' => '',
            'message' => 'POS Device ' . $pos_device->device_code . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete POS Device')) {
            abort('401', '401');
        }

        $pos_device = $this->pos_device_model->findOrFail($id);
        $pos_device->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'POS Device successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
