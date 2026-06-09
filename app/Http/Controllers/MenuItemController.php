<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MenuItem;
use App\Models\MenuSet;
use App\Models\ProductItem;
use App\Repositories\MenuItemRepository;

/**
 * Class MenuItemController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class MenuItemController extends Controller
{
    /**
     * MenuItem model instance.
     *
     * @var MenuItem
     */
    private $menu_item_model;
    private $menu_set_model;
    private $productitem_model;

    /**
     * MenuItemRepository repository instance.
     *
     * @var MenuItemRepository
     */
    private $menu_item_repository;

    /**
     * Create a new controller instance.
     *
     * @param MenuItem $menu_item_model
     * @param MenuItemRepository $menu_item_repository
     */
    public function __construct(
        MenuItem $menu_item_model, 
        MenuItemRepository $menu_item_repository,
        MenuSet $menu_set_model,
        ProductItem $productitem_model, 
    )
    {
        /*
         * Model namespace
         * using $this->menu_item_model can also access $this->menu_item_model->where('id', 1)->get();
         * */
        $this->menu_item_model = $menu_item_model;
        $this->menu_set_model = $menu_set_model;
        $this->productitem_model = $productitem_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of menu_items with other data (related tables).
         * */
        $this->menu_item_repository = $menu_item_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read Menu Item')) {
            abort('401', '401');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->menu_item_model->with('menuSet.location')->search($search);

        if (in_array($sortBy, ['menu_set_name','product_name'])) {
            $query->join('menu_sets', 'menu_items.menu_set_id', '=', 'menu_sets.id');

            if ($sortBy === 'product_name') {
                $query->join('product_items', 'menu_items.product_item_id', '=', 'product_items.id')
                    ->orderBy('product_items.name', $sortDirection);
            } else {
                $query->orderBy('menu_sets.name', $sortDirection);
            }

            $query->select('menu_items.*');
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }
        if($perPage == -1){
            $menu_items = $query->get();
        }else{  
            $menu_items = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.menu_item.index', compact('menu_items', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Menu Item')) {
            abort('401', '401');
        }

        $menuSets = $this->menu_set_model->get();
        $productItems = $this->productitem_model->get();

        return view('admin.pages.menu_item.create', compact('menuSets', 'productItems'));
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
        if (!auth()->user()->hasPermissionTo('Create Menu Item')) {
            abort(401, 'Unauthorized');
        }

        $this->validate($request, [
            'menu_set_id' => 'required|exists:menu_sets,id',
            'product_item_id' => 'required|exists:product_items,id',
            // 'status' => 'required|in:A,U',
            'base_price' => 'required|numeric|min:0',
            'thumbnail' => 'nullable|mimes:jpg,jpeg,png|max:2048',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,NULL,id,deleted_at,NULL',
        ]);

        $input = $request->only(['menu_set_id', 'product_item_id', 'price_override', 'base_price', 'sequence_no']);

        if ($request->hasFile('thumbnail')) {
            $input['thumbnail'] = $request->file('thumbnail')->store('menu_item_thumbnails', 'public');
        }

        $menu_item = $this->menu_item_model->create($input);

        return redirect()->route('admin.menu_items.index')->with('flash_message', [
            'title' => '',
            'message' => 'Menu Item successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Menu Item')) {
            abort('401', '401');
        }

        $menu_item = $this->menu_item_model->findOrFail($id);

        return view('admin.pages.menu_item.show', compact('menu_item'));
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
        if (!auth()->user()->hasPermissionTo('Update Menu Item')) {
            abort('401', '401');
        }

        $menu_item = $this->menu_item_model->findOrFail($id);

        $menuSets = $this->menu_set_model->get();
        $productItems = $this->productitem_model->get();

        return view('admin.pages.menu_item.edit', compact('menu_item', 'menuSets', 'productItems'));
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
        if (!auth()->user()->hasPermissionTo('Update Menu Item')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'menu_set_id' => 'required|exists:menu_sets,id',
            'product_item_id' => 'required|exists:product_items,id',
            // 'status' => 'required|in:A,U',
            'base_price' => 'required|numeric|min:0',
            'thumbnail' => 'nullable|mimes:jpg,jpeg,png|max:2048',
            'sequence_no' => 'nullable|integer|unique:menu_sets,sequence_no,' . $id . ',id,deleted_at,NULL',
        ]);
    
        $menu_item = $this->menu_item_model->findOrFail($id);
        $input = $request->only(['menu_set_id', 'product_item_id', 'price_override', 'base_price', 'sequence_no']);
    
        if ($request->hasFile('thumbnail')) {
            if ($menu_item->thumbnail) {
                Storage::disk('public')->delete($menu_item->thumbnail);
            }
            $input['thumbnail'] = $request->file('thumbnail')->store('menu_item_thumbnails', 'public');
        }
        
        $menu_item->fill($input)->save();
    
        return redirect()->route('admin.menu_items.index')->with('flash_message', [
            'title' => '',
            'message' => 'Menu Item successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete Menu Item')) {
            abort('401', '401');
        }

        $menu_item = $this->menu_item_model->findOrFail($id);
        $menu_item->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Menu Item successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
