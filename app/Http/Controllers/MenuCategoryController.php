<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MenuCategory;
use App\Models\MenuSet;
use App\Repositories\MenuCategoryRepository;
use App\Http\Services\S3Service;

/**
 * Class MenuCategoryController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class MenuCategoryController extends Controller
{
    /**
     * MenuCategory model instance.
     *
     * @var MenuCategory
     */
    private $menu_category_model;
    private $menu_set_model;

    /**
     * MenuCategoryRepository repository instance.
     *
     * @var MenuCategoryRepository
     */
    private $menu_category_repository;

    /**
     * Create a new controller instance.
     *
     * @param MenuCategory $menu_category_model
     * @param MenuCategoryRepository $menu_category_repository
     */
    public function __construct(
        MenuCategory $menu_category_model, 
        MenuCategoryRepository $menu_category_repository,
        MenuSet $menu_set_model
    )
    {
        /*
         * Model namespace
         * using $this->menu_category_model can also access $this->menu_category_model->where('id', 1)->get();
         * */
        $this->menu_category_model = $menu_category_model;
        $this->menu_set_model = $menu_set_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of menu_categories with other data (related tables).
         * */
        $this->menu_category_repository = $menu_category_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read Menu Category')) {
            abort('401', 'Unauthorized');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->menu_category_model->with('menuSet.location')->search($search);

        if (in_array($sortBy, ['menu_set_name', 'menu_set_location'])) {
            $query->join('menu_sets', 'menu_categories.menu_set_id', '=', 'menu_sets.id');

            if ($sortBy === 'menu_set_location') {
                $query->join('locations', 'menu_sets.location_id', '=', 'locations.id')
                    ->orderBy('locations.name', $sortDirection);
            } else {
                $query->orderBy('menu_sets.name', $sortDirection);
            }

            $query->select('menu_categories.*');
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }
        if($perPage == -1){
            $menu_categories = $query->get();
        }else{  
            $menu_categories = $query->paginate($perPage)->appends(request()->all());
        }
        


        return view('admin.pages.menu_category.index', compact('menu_categories', 'perPage'));
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Menu Category')) {
            abort('401', '401');
        }

        $menuSets = $this->menu_set_model->get();

        return view('admin.pages.menu_category.create', compact('menuSets'));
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
        if (!auth()->user()->hasPermissionTo('Create Menu Category')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'menu_set_id' => 'required|exists:menu_sets,id',
            'code' => 'required|string|max:25|unique:menu_categories,code,NULL,id,deleted_at,NULL',
            'title' => 'required|string|max:100',
            'sequence_number' => 'required|integer',
            // 'status' => 'required|in:A,U',
        ]);
    
        $input = $request->only(['menu_set_id', 'code', 'title', 'sequence_number']);
        
        if ($request->hasFile('icon')) {
            $s3Service = new S3Service();
            $input['icon'] = $s3Service->uploadFile(
                $request->file('icon'),
                'menu-categories'
            );
        }

        if ($request->hasFile('default_icon')) {
            $s3Service = new S3Service();
            $input['default_icon'] = $s3Service->uploadFile(
                $request->file('default_icon'),
                'menu-categories'
            );
        }

        $menu_category = $this->menu_category_model->create($input);
    
        return redirect()->route('admin.menu_categories.index')->with('flash_message', [
            'title' => '',
            'message' => 'Menu Category ' . $menu_category->title . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Menu Category')) {
            abort('401', '401');
        }

        $menu_category = $this->menu_category_model->findOrFail($id);

        return view('admin.pages.menu_category.show', compact('menu_category'));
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
        if (!auth()->user()->hasPermissionTo('Update Menu Category')) {
            abort('401', '401');
        }

        $menu_category = $this->menu_category_model->findOrFail($id);
        $menuSets = $this->menu_set_model->get();

        return view('admin.pages.menu_category.edit', compact('menu_category', 'menuSets'));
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
        if (!auth()->user()->hasPermissionTo('Update Menu Category')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'menu_set_id' => 'required|exists:menu_sets,id',
            //'code' => 'required|string|max:25|unique:menu_categories,code,' . $id . ',id,deleted_at,NULL',
            'title' => 'required|string|max:100',
            'sequence_number' => 'required|integer',
            // 'status' => 'required|in:A,U',
        ]);
    
        $menu_category = $this->menu_category_model->findOrFail($id);
        $input = $request->only(['menu_set_id', 'code', 'title', 'sequence_number']);

        if ($request->hasFile('icon')) {
            $s3Service = new S3Service();
            $input['icon'] = $s3Service->uploadFile(
                $request->file('icon'),
                'menu-categories'
            );
        }

        if ($request->hasFile('default_icon')) {
            $s3Service = new S3Service();
            $input['default_icon'] = $s3Service->uploadFile(
                $request->file('default_icon'),
                'menu-categories'
            );
        }

        $menu_category->fill($input)->save();
    
        return redirect()->route('admin.menu_categories.index')->with('flash_message', [
            'title' => '',
            'message' => 'Menu Category ' . $menu_category->title . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete Menu Category')) {
            abort('401', '401');
        }

        $menu_category = $this->menu_category_model->findOrFail($id);
        $menu_category->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Menu Category successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
