<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UOM;
use App\Repositories\UOMRepository;

/**
 * Class UOMController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class UOMController extends Controller
{
    /**
     * UOM model instance.
     *
     * @var UOM
     */
    private $uom_model;

    /**
     * UOMRepository repository instance.
     *
     * @var UOMRepository
     */
    private $uom_repository;

    /**
     * Create a new controller instance.
     *
     * @param UOM $uom_model
     * @param UOMRepository $uom_repository
     */
    public function __construct(UOM $uom_model, UOMRepository $uom_repository)
    {
        /*
         * Model namespace
         * using $this->uom_model can also access $this->uom_model->where('id', 1)->get();
         * */
        $this->uom_model = $uom_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of uoms with other data (related tables).
         * */
        $this->uom_repository = $uom_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index()
    {
        if (!auth()->user()->hasPermissionTo('Read UOM')) {
            abort('401', '401');
        }

        $uoms = $this->uom_model->get();

        return view('admin.pages.uom.index', compact('uoms'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create UOM')) {
            abort('401', '401');
        }

        return view('admin.pages.uom.create');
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
        if (!auth()->user()->hasPermissionTo('Create UOM')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'code' => 'required|unique:uoms,code,NULL,id,deleted_at,NULL|max:10',
            'name' => 'required|unique:uoms,name,NULL,id,deleted_at,NULL|max:50',
        ]);
    
        $input = $request->only(['code', 'name']);
        $uom = $this->uom_model->create($input);
    
        return redirect()->route('admin.uoms.index')->with('flash_message', [
            'title' => '',
            'message' => 'UOM ' . $uom->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read UOM')) {
            abort('401', '401');
        }

        $uom = $this->uom_model->findOrFail($id);

        return view('admin.pages.uom.show', compact('uom'));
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
        if (!auth()->user()->hasPermissionTo('Update UOM')) {
            abort('401', '401');
        }

        $uom = $this->uom_model->findOrFail($id);

        return view('admin.pages.uom.edit', compact('uom'));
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
        if (!auth()->user()->hasPermissionTo('Update UOM')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'code' => 'required|unique:uoms,code,' . $id . ',id,deleted_at,NULL|max:10',
            'name' => 'required|unique:uoms,name,' . $id . ',id,deleted_at,NULL|max:50',
        ]);
    
        $uom = $this->uom_model->findOrFail($id);
        $uom->update($request->only(['code', 'name']));
    
        return redirect()->route('admin.uoms.index')->with('flash_message', [
            'title' => '',
            'message' => 'UOM ' . $uom->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete UOM')) {
            abort('401', '401');
        }

        $uom = $this->uom_model->findOrFail($id);
        $uom->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'UOM successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
