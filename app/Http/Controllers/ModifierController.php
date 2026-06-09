<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Repositories\ModifierRepository;

/**
 * Class ModifierController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class ModifierController extends Controller
{
    /**
     * Modifier model instance.
     *
     * @var Modifier
     */
    private $modifier_model;
    private $modifier_group_model;

    /**
     * ModifierRepository repository instance.
     *
     * @var ModifierRepository
     */
    private $modifier_repository;

    /**
     * Create a new controller instance.
     *
     * @param Modifier $modifier_model
     * @param ModifierRepository $modifier_repository
     */
    public function __construct(
        Modifier $modifier_model, 
        ModifierRepository $modifier_repository,
        ModifierGroup $modifier_group_model
    )
    {
        /*
         * Model namespace
         * using $this->modifier_model can also access $this->modifier_model->where('id', 1)->get();
         * */
        $this->modifier_model = $modifier_model;
        $this->modifier_group_model = $modifier_group_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of modifiers with other data (related tables).
         * */
        $this->modifier_repository = $modifier_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read Modifier')) {
            abort('401', '401');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->modifier_model->search($search);

        if (in_array($sortBy, ['group'])) {
            $query->join('modifier_groups', 'modifiers.modifier_group_id', '=', 'modifier_groups.id');
            if ($sortBy === 'group') {
                $query->orderBy('modifier_groups.name', $sortDirection);
            }
            $query->select('modifiers.*');
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }
        if($perPage == -1){
            $modifiers = $query->get();
        }else{  
            $modifiers = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.modifier.index', compact('modifiers', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Modifier')) {
            abort('401', '401');
        }

        $modifierGroups = $this->modifier_group_model->get();

        return view('admin.pages.modifier.create', compact('modifierGroups'));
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
        if (!auth()->user()->hasPermissionTo('Create Modifier')) {
            abort(401, 'Unauthorized');
        }

        $this->validate($request, [
            'modifier_group_id' => 'required|exists:modifier_groups,id',
            'name' => 'required|unique:modifiers,name,NULL,id,deleted_at,NULL|max:100',
            'price_adjustment' => 'nullable|numeric|min:0',
            'status' => 'required|in:A,U',
            'min_selection' => 'required|integer|min:0',
            'max_selection' => 'required|integer|min:0',
            'thumbnail' => 'nullable|mimes:jpg,jpeg,png|max:2048',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,NULL,id,deleted_at,NULL',
        ]);

        $input = $request->only(['modifier_group_id', 'name', 'price_adjustment', 'status']);
        $modifier = $this->modifier_model->create($input);

        return redirect()->route('admin.modifiers.index')->with('flash_message', [
            'title' => '',
            'message' => 'Modifier ' . $modifier->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Modifier')) {
            abort('401', '401');
        }

        $modifier = $this->modifier_model->findOrFail($id);

        return view('admin.pages.modifier.show', compact('modifier'));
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
        if (!auth()->user()->hasPermissionTo('Update Modifier')) {
            abort('401', '401');
        }

        $modifier = $this->modifier_model->findOrFail($id);
        $modifierGroups = $this->modifier_group_model->get();

        return view('admin.pages.modifier.edit', compact('modifier', 'modifierGroups'));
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
        if (!auth()->user()->hasPermissionTo('Update Modifier')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'name' => 'required|unique:modifiers,name,' . $id . ',id,deleted_at,NULL|max:100',
            'price_adjustment' => 'nullable|numeric|min:0',
            'status' => 'required|in:A,U',
            'min_selection' => 'required|integer|min:0',
            'max_selection' => 'required|integer|min:0',
            'thumbnail' => 'nullable|mimes:jpg,jpeg,png|max:2048',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,' . $id . ',id,deleted_at,NULL',
        ]);
    
        $modifier = $this->modifier_model->findOrFail($id);
        $input = $request->only(['name', 'price_adjustment', 'status']);
        $modifier->fill($input)->save();
    
        return redirect()->route('admin.modifiers.index')->with('flash_message', [
            'title' => '',
            'message' => 'Modifier ' . $modifier->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete Modifier')) {
            abort('401', '401');
        }

        $modifier = $this->modifier_model->findOrFail($id);
        $modifier->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Modifier successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
