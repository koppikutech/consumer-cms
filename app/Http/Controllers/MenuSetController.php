<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MenuSet;
use App\Models\Location;
use App\Repositories\MenuSetRepository;

/**
 * Class MenuSetController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class MenuSetController extends Controller
{
    /**
     * MenuSet model instance.
     *
     * @var MenuSet
     */
    private $menu_set_model;
    private $location_model;

    /**
     * MenuSetRepository repository instance.
     *
     * @var MenuSetRepository
     */
    private $menu_set_repository;

    /**
     * Create a new controller instance.
     *
     * @param MenuSet $menu_set_model
     * @param MenuSetRepository $menu_set_repository
     */
    public function __construct(
        MenuSet $menu_set_model, 
        MenuSetRepository $menu_set_repository,
        Location $location_model
    )
    {
        /*
         * Model namespace
         * using $this->menu_set_model can also access $this->menu_set_model->where('id', 1)->get();
         * */
        $this->menu_set_model = $menu_set_model;
        $this->location_model = $location_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of menu_sets with other data (related tables).
         * */
        $this->menu_set_repository = $menu_set_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read Menu Set')) {
            abort('401', '401');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->menu_set_model->with('location')->search($search);

        if (in_array($sortBy, ['location'])) {

            if ($sortBy == 'location') {
                $query->join('locations', 'menu_sets.location_id', '=', 'locations.id') 
                      ->orderBy('locations.name', $sortDirection);
             } else {
                $query->orderBy('menu_sets.name', $sortDirection);
            }

            $query->select('menu_sets.*');
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }
        if($perPage == -1){
            $menu_sets = $query->get();
        }else{  
            $menu_sets = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.menu_set.index', compact('menu_sets', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Menu Set')) {
            abort('401', '401');
        }

        $locations = $this->location_model->all();

        return view('admin.pages.menu_set.create', compact('locations'));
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
        if (!auth()->user()->hasPermissionTo('Create Menu Set')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'name' => 'required|string|max:100|unique:menu_sets,name,NULL,id,deleted_at,NULL',
            'description' => 'nullable|string',
            'status' => 'required|in:A,U',
            'menu_type' => 'required|in:D,P,I',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,NULL,id,deleted_at,NULL',
            'serv_hours' => 'nullable|array',
            'serv_hours.*.PeriodType' => 'required|in:O,C,P',
            'serv_hours.*.Periods' => 'nullable|array',
            'serv_hours.*.Periods.*.StartTime' => 'nullable|string',
            'serv_hours.*.Periods.*.EndTime' => 'nullable|string',
            'location_id' => 'required|exists:locations,id',
        ]);
    
        $input = $request->only(['name', 'description', 'status', 'sequence_no', 'location_id']);
        $input['serv_hours'] = json_encode($request->input('serv_hours'));
    
        $menuSet = $this->menu_set_model->create($input);
    
        return redirect()->route('admin.menu_sets.index')->with('flash_message', [
            'title' => '',
            'message' => 'Menu Set ' . $menuSet->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Menu Set')) {
            abort('401', '401');
        }

        $menu_set = $this->menu_set_model->findOrFail($id);

        return view('admin.pages.menu_set.show', compact('menu_set'));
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
        if (!auth()->user()->hasPermissionTo('Update Menu Set')) {
            abort('401', '401');
        }

        $menu_set = $this->menu_set_model->findOrFail($id);
        $locations = $this->location_model->all();

        return view('admin.pages.menu_set.edit', compact('menu_set', 'locations'));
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
        if (!auth()->user()->hasPermissionTo('Update Menu Set')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'name' => 'required|string|max:100|unique:menu_sets,name,' . $id . ',id,deleted_at,NULL',
            'description' => 'nullable|string',
            'menu_type' => 'required|in:D,P,I',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,' . $id . ',id,deleted_at,NULL',
            'serv_hours' => 'nullable|array',
            'serv_hours.*.PeriodType' => 'required|in:O,C,P',
            'serv_hours.*.Periods' => 'nullable|array',
            'serv_hours.*.Periods.*.StartTime' => 'nullable|string',
            'serv_hours.*.Periods.*.EndTime' => 'nullable|string',
            'location_id' => 'required|exists:locations,id',
        ]);
    
        $menu_set = $this->menu_set_model->findOrFail($id);
    
        $input = $request->only(['name', 'description', 'status', 'sequence_no', 'location_id']);
        $input['serv_hours'] = json_encode($request->input('serv_hours'));

        // Update the menu set record
        $menu_set->fill($input)->save();
    
        return redirect()->route('admin.menu_sets.index')->with('flash_message', [
            'title' => '',
            'message' => 'Menu Set ' . $menu_set->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete Menu Set')) {
            abort('401', '401');
        }

        $menu_set = $this->menu_set_model->findOrFail($id);
        $menu_set->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Menu Set successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
