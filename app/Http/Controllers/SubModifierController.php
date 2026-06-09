<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SubModifier;
use App\Models\SubModifierGroup;
use App\Repositories\SubModifierRepository;
use App\Traits\HandlesPrices;

/**
 * Class SubModifierController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class SubModifierController extends Controller
{
    use HandlesPrices;

    /**
     * SubModifier model instance.
     *
     * @var SubModifier
     */
    private $sub_modifier_model;
    private $sub_modifier_group_model;

    /**
     * SubModifierRepository repository instance.
     *
     * @var SubModifierRepository
     */
    private $sub_modifier_repository;

    /**
     * Create a new controller instance.
     *
     * @param SubModifier $sub_modifier_model
     * @param SubModifierRepository $sub_modifier_repository
     */
    public function __construct(
        SubModifier $sub_modifier_model, 
        SubModifierRepository $sub_modifier_repository,
        SubModifierGroup $sub_modifier_group_model, 
    )
    {
        /*
         * Model namespace
         * using $this->sub_modifier_model can also access $this->sub_modifier_model->where('id', 1)->get();
         * */
        $this->sub_modifier_model = $sub_modifier_model;
        $this->sub_modifier_group_model = $sub_modifier_group_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of sub_modifiers with other data (related tables).
         * */
        $this->sub_modifier_repository = $sub_modifier_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read Sub Modifier')) {
            abort('401', '401');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->sub_modifier_model->search($search);

        if (in_array($sortBy, ['subModifier'])) {

            if ($sortBy == 'subModifier') {
                $query->join('sub_modifier_groups', 'sub_modifiers.submodifier_group_id', '=', 'sub_modifier_groups.id') 
                      ->orderBy('sub_modifier_groups.name', $sortDirection);
             } else {
                $query->orderBy('sub_modifiers.name', $sortDirection);
            }

            $query->select('sub_modifiers.*');
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }
        if($perPage == -1){
            $sub_modifiers = $query->get();
        }else{  
            $sub_modifiers = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.sub_modifier.index', compact('sub_modifiers', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Sub Modifier')) {
            abort('401', '401');
        }

        $submodifierGroups = $this->sub_modifier_group_model->get();

        return view('admin.pages.sub_modifier.create', compact('submodifierGroups'));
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
        if (!auth()->user()->hasPermissionTo('Create Sub Modifier')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'name' => 'required|unique:sub_modifiers,name,NULL,id,deleted_at,NULL',
            'price_adjustment' => 'nullable|numeric',
            'status' => 'required|in:A,U',
            'submodifier_group_id' => 'required|exists:sub_modifier_groups,id',
            'min_selection' => 'required|integer|min:0',
            'max_selection' => 'required|integer|min:0',
            'thumbnail' => 'nullable|mimes:jpg,jpeg,png|max:2048',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,NULL,id,deleted_at,NULL',
        ]);
    
        $input = $request->only(['name', 'price_adjustment', 'status', 'submodifier_group_id']);
        $sub_modifier = $this->sub_modifier_model->create($input);
    
        return redirect()->route('admin.sub_modifiers.index')->with('flash_message', [
            'title' => '',
            'message' => 'Sub Modifier ' . $sub_modifier->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Sub Modifier')) {
            abort('401', '401');
        }

        $sub_modifier = $this->sub_modifier_model->findOrFail($id);

        return view('admin.pages.sub_modifier.show', compact('sub_modifier'));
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
        if (!auth()->user()->hasPermissionTo('Update Sub Modifier')) {
            abort('401', '401');
        }

        $sub_modifier = $this->sub_modifier_model->findOrFail($id);
        $submodifierGroups = $this->sub_modifier_group_model->get();

        return view('admin.pages.sub_modifier.edit', compact('sub_modifier', 'submodifierGroups'));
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
        if (!auth()->user()->hasPermissionTo('Update Sub Modifier')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'name' => 'required|unique:sub_modifiers,name,' . $id . ',id,deleted_at,NULL',
            'price_adjustment' => 'nullable|numeric',
            'status' => 'required|in:A,U',
            'min_selection' => 'required|integer|min:0',
            'max_selection' => 'required|integer|min:0',
            'thumbnail' => 'nullable|mimes:jpg,jpeg,png|max:2048',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,' . $id . ',id,deleted_at,NULL',
        ]);
    
        $sub_modifier = $this->sub_modifier_model->findOrFail($id);
        $input = $request->only(['name', 'price_adjustment', 'status']);
        $sub_modifier->fill($input)->save();
    
        return redirect()->route('admin.sub_modifiers.index')->with('flash_message', [
            'title' => '',
            'message' => 'Sub Modifier ' . $sub_modifier->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete Sub Modifier')) {
            abort('401', '401');
        }

        $sub_modifier = $this->sub_modifier_model->findOrFail($id);
        $sub_modifier->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Sub Modifier successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
