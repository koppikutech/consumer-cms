<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ModifierGroup;
use App\Models\MenuItem;
use App\Repositories\ModifierGroupRepository;

/**
 * Class ModifierGroupController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class ModifierGroupController extends Controller
{
    /**
     * ModifierGroup model instance.
     *
     * @var ModifierGroup
     */
    private $modifier_group_model;
    private $menu_item_model;

    /**
     * ModifierGroupRepository repository instance.
     *
     * @var ModifierGroupRepository
     */
    private $modifier_group_repository;

    /**
     * Create a new controller instance.
     *
     * @param ModifierGroup $modifier_group_model
     * @param ModifierGroupRepository $modifier_group_repository
     */
    public function __construct(
        ModifierGroup $modifier_group_model, 
        ModifierGroupRepository $modifier_group_repository,
        MenuItem $menu_item_model
    )
    {
        /*
         * Model namespace
         * using $this->modifier_group_model can also access $this->modifier_group_model->where('id', 1)->get();
         * */
        $this->modifier_group_model = $modifier_group_model;
        $this->menu_item_model = $menu_item_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of modifier_groups with other data (related tables).
         * */
        $this->modifier_group_repository = $modifier_group_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read Modifier Group')) {
            abort('401', '401');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->modifier_group_model->search($search);

        if (in_array($sortBy, ['product'])) {
            $query->join('menu_items', 'modifier_groups.menu_item_id', '=', 'menu_items.id')
                  ->join('product_items', 'menu_items.product_item_id', '=', 'product_items.id');
            
            if ($sortBy === 'product') {
                $query->orderBy('product_items.name', $sortDirection);
            }
            
            $query->select('modifier_groups.*');
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }
        if($perPage == -1){
            $modifier_groups = $query->get();
        }else{  
            $modifier_groups = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.modifier_group.index', compact('modifier_groups', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Modifier Group')) {
            abort('401', '401');
        }

        $menuItems = $this->menu_item_model->get();

        return view('admin.pages.modifier_group.create', compact('menuItems'));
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
        if (!auth()->user()->hasPermissionTo('Create Modifier Group')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'menu_item_id' => 'required|exists:menu_items,id',
            'name' => 'required|unique:modifier_groups,name,NULL,id,deleted_at,NULL|max:100',
            'status' => 'required|in:A,U',
            'min_selection' => 'required|integer|min:0',
            'max_selection' => 'required|integer|min:0',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,NULL,id,deleted_at,NULL',
        ]);
    
        $input = $request->only(['menu_item_id', 'name', 'status', 'min_selection', 'max_selection']);
        $modifier_group = $this->modifier_group_model->create($input);
    
        return redirect()->route('admin.modifier_groups.index')->with('flash_message', [
            'title' => '',
            'message' => 'Modifier Group ' . $modifier_group->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Modifier Group')) {
            abort('401', '401');
        }

        $modifier_group = $this->modifier_group_model->findOrFail($id);

        return view('admin.pages.modifier_group.show', compact('modifier_group'));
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
        if (!auth()->user()->hasPermissionTo('Update Modifier Group')) {
            abort('401', '401');
        }

        $modifier_group = $this->modifier_group_model->findOrFail($id);
        $menuItems = $this->menu_item_model->get();

        return view('admin.pages.modifier_group.edit', compact('modifier_group', 'menuItems'));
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
        if (!auth()->user()->hasPermissionTo('Update Modifier Group')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'menu_item_id' => 'required|exists:menu_items,id',
            'name' => 'required|unique:modifier_groups,name,' . $id . ',id,deleted_at,NULL|max:100',
            'status' => 'required|in:A,U',
            'min_selection' => 'required|integer|min:0',
            'max_selection' => 'required|integer|min:0',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,' . $id . ',id,deleted_at,NULL',
        ]);
    
        $modifier_group = $this->modifier_group_model->findOrFail($id);
        $input = $request->only(['menu_item_id', 'name', 'status', 'min_selection', 'max_selection']);
        $modifier_group->fill($input)->save();
    
        return redirect()->route('admin.modifier_groups.index')->with('flash_message', [
            'title' => '',
            'message' => 'Modifier Group ' . $modifier_group->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete Modifier Group')) {
            abort('401', '401');
        }

        $modifier_group = $this->modifier_group_model->findOrFail($id);
        $modifier_group->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Modifier Group successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
