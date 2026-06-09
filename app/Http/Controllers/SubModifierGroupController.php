<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SubModifierGroup;
use App\Models\ModifierGroup;
use App\Repositories\SubModifierGroupRepository;

/**
 * Class SubModifierGroupController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class SubModifierGroupController extends Controller
{
    /**
     * SubModifierGroup model instance.
     *
     * @var SubModifierGroup
     */
    private $sub_modifier_group_model;
    private $modifier_group_model;

    /**
     * SubModifierGroupRepository repository instance.
     *
     * @var SubModifierGroupRepository
     */
    private $sub_modifier_group_repository;

    /**
     * Create a new controller instance.
     *
     * @param SubModifierGroup $sub_modifier_group_model
     * @param SubModifierGroupRepository $sub_modifier_group_repository
     */
    public function __construct(
        SubModifierGroup $sub_modifier_group_model, 
        SubModifierGroupRepository $sub_modifier_group_repository,
        ModifierGroup $modifier_group_model
    )
    {
        /*
         * Model namespace
         * using $this->sub_modifier_group_model can also access $this->sub_modifier_group_model->where('id', 1)->get();
         * */
        $this->sub_modifier_group_model = $sub_modifier_group_model;
        $this->modifier_group_model = $modifier_group_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of sub_modifier_groups with other data (related tables).
         * */
        $this->sub_modifier_group_repository = $sub_modifier_group_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    // public function index()
    // {
    //     if (!auth()->user()->hasPermissionTo('Read Sub Modifier Group')) {
    //         abort('401', '401');
    //     }

    //     $sub_modifier_groups = $this->sub_modifier_group_model->get();

    //     return view('admin.pages.sub_modifier_group.index', compact('sub_modifier_groups'));
    // }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read Sub Modifier Group')) {
            abort('401', '401');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->sub_modifier_group_model->search($search);

        if (in_array($sortBy, ['modifierGroup'])) {

            if ($sortBy == 'modifierGroup') {
                $query->join('modifier_groups', 'sub_modifier_groups.modifier_group_id', '=', 'modifier_groups.id') 
                      ->orderBy('sub_modifier_groups.name', $sortDirection);
             } else {
                $query->orderBy('sub_modifier_groups.name', $sortDirection);
            }

            $query->select('sub_modifier_groups.*');
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }
        if($perPage == -1){
            $sub_modifier_groups = $query->get();
        }else{  
            $sub_modifier_groups = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.sub_modifier_group.index', compact('sub_modifier_groups', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Sub Modifier Group')) {
            abort('401', '401');
        }

        $modifierGroups = $this->modifier_group_model->get();

        return view('admin.pages.sub_modifier_group.create', compact('modifierGroups'));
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
        if (!auth()->user()->hasPermissionTo('Create Sub Modifier Group')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'name' => 'required|unique:sub_modifier_groups,name,NULL,id,deleted_at,NULL',
            'status' => 'required|in:A,U',
            'modifier_group_id' => 'required|exists:modifier_groups,id',
            'min_selection' => 'required|integer|min:0',
            'max_selection' => 'required|integer|min:0',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,NULL,id,deleted_at,NULL',
        ]);
    
        $input = $request->only(['name', 'status', 'modifier_group_id']);
        
        $subModifierGroup = $this->sub_modifier_group_model->create($input);
    
        return redirect()->route('admin.sub_modifier_groups.index')->with('flash_message', [
            'title' => '',
            'message' => 'Sub Modifier Group ' . $subModifierGroup->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Sub Modifier Group')) {
            abort('401', '401');
        }

        $sub_modifier_group = $this->sub_modifier_group_model->findOrFail($id);

        return view('admin.pages.sub_modifier_group.show', compact('sub_modifier_group'));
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
        if (!auth()->user()->hasPermissionTo('Update Sub Modifier Group')) {
            abort('401', '401');
        }

        $sub_modifier_group = $this->sub_modifier_group_model->findOrFail($id);
        $modifierGroups = $this->modifier_group_model->get();

        return view('admin.pages.sub_modifier_group.edit', compact('sub_modifier_group', 'modifierGroups'));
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
        if (!auth()->user()->hasPermissionTo('Update Sub Modifier Group')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'name' => 'required|unique:sub_modifier_groups,name,' . $id . ',id,deleted_at,NULL',
            'status' => 'required|in:A,U',
            'modifier_group_id' => 'required|exists:modifier_groups,id',
            'min_selection' => 'required|integer|min:0',
            'max_selection' => 'required|integer|min:0',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,' . $id . ',id,deleted_at,NULL',
        ]);
    
        $subModifierGroup = $this->sub_modifier_group_model->findOrFail($id);
        $input = $request->only(['name', 'status', 'modifier_group_id']);
    
        $subModifierGroup->fill($input)->save();
    
        return redirect()->route('admin.sub_modifier_groups.index')->with('flash_message', [
            'title' => '',
            'message' => 'Sub Modifier Group ' . $subModifierGroup->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete Sub Modifier Group')) {
            abort('401', '401');
        }

        $sub_modifier_group = $this->sub_modifier_group_model->findOrFail($id);
        $sub_modifier_group->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Sub Modifier Group successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
