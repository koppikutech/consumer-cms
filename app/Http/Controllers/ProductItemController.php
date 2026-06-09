<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductItem;
use App\Repositories\ProductItemRepository;
use App\Models\UOM;
use Illuminate\Support\Facades\Log;
use App\Http\Services\S3Service;

/**
 * Class ProductItemController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class ProductItemController extends Controller
{
    /**
     * ProductItem model instance.
     *
     * @var ProductItem
     */
    private $productitem_model;
    private $uom_model;

    /**
     * ProductItemRepository repository instance.
     *
     * @var ProductItemRepository
     */
    private $productitem_repository;

    /**
     * Create a new controller instance.
     *
     * @param ProductItem $productitem_model
     * @param ProductItemRepository $productitem_repository
     */
    public function __construct(
        ProductItem $productitem_model, 
        ProductItemRepository $productitem_repository,
        UOM $uom_model)
    {
        /*
         * Model namespace
         * using $this->productitem_model can also access $this->productitem_model->where('id', 1)->get();
         * */
        $this->productitem_model = $productitem_model;
        $this->uom_model = $uom_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of productitems with other data (related tables).
         * */
        $this->productitem_repository = $productitem_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read ProductItem')) {
            abort('401', '401');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->productitem_model->search($search);
        $query->orderBy($sortBy, $sortDirection);

        if($perPage == -1){
            $productitems = $query->get();
        }else{  
            $productitems = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.productitem.index', compact('productitems', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create ProductItem')) {
            abort('401', '401');
        }

        $uoms = $this->uom_model->all();

        return view('admin.pages.productitem.create', compact('uoms'));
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
        try {
            if (!auth()->user()->hasPermissionTo('Create ProductItem')) {
                abort(401, 'Unauthorized');
            }
            
            $this->validate($request, [
                'zeoniq_item_id' => 'required|string|max:255',
                'code' => 'required|string|max:25|unique:product_items,code,NULL,id,deleted_at,NULL',
                'name' => 'required|string|max:100|unique:product_items,name,NULL,id,deleted_at,NULL',
                'description' => 'nullable|string',
                // 'status' => 'required|in:A,U',
                'prices' => 'required|array',
                'prices.*.uom_id' => 'required|exists:uoms,id',
                'prices.*.price' => 'required|numeric|min:0',
                'images.*' => 'nullable|mimes:jpg,jpeg,png|max:2048'
            ]);
    
            $input = $request->only(['zeoniq_item_id', 'code', 'name', 'description']);
            $productItem = $this->productitem_model->create($input);
    
            foreach ($request->prices as $priceData) {
                $productItem->prices()->create([
                    'uom_id' => $priceData['uom_id'],
                    'price' => $priceData['price']
                ]);
            }
    
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $path = $image->store('product_item_images', 'public');
                    $productItem->images()->create(['image_url' => $path]);
                }
                Log::info('ProductItem images uploaded and saved successfully');
            }
    
            return redirect()->route('admin.productitems.index')->with('flash_message', [
                'title' => '',
                'message' => 'ProductItem ' . $productItem->name . ' successfully added.',
                'type' => 'success'
            ]);
    
        } catch (\Exception $e) {
            Log::error('Error in Product Item store method', [
                'message' => $e->getMessage(),
                'stack' => $e->getTraceAsString(),
            ]);
    
            return redirect()->back()->withErrors(['error' => 'An error occurred while saving the product item. Please try again.']);
        }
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
        if (!auth()->user()->hasPermissionTo('Read ProductItem')) {
            abort('401', '401');
        }

        $productitem = $this->productitem_model->findOrFail($id);

        return view('admin.pages.productitem.show', compact('productitem'));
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
        if (!auth()->user()->hasPermissionTo('Update ProductItem')) {
            abort('401', '401');
        }

        $productitem = $this->productitem_model->findOrFail($id);
        $uoms = $this->uom_model->all();

        return view('admin.pages.productitem.edit', compact('productitem', 'uoms'));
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
        if (!auth()->user()->hasPermissionTo('Update ProductItem')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'zeoniq_item_id' => 'required|string|max:255',
            'code' => 'required|string|max:25|unique:product_items,code,' . $id . ',id,deleted_at,NULL',
            'name' => 'required|string|max:100|unique:product_items,name,' . $id . ',id,deleted_at,NULL',
            'description' => 'nullable|string',
            // 'status' => 'required|in:A,U',
            // 'prices.*.uom_id' => 'required|exists:uoms,id',
            // 'prices.*.price' => 'required|numeric|min:0',
            'images.*' => 'nullable|mimes:jpg,jpeg,png|max:2048'
        ]);
    
        $productItem = $this->productitem_model->findOrFail($id);
        $input = $request->only(['zeoniq_item_id', 'code', 'name', 'description']);
        $productItem->fill($input)->save();
    
        // $productItem->prices()->delete();
        // foreach ($request->prices as $priceData) {
        //     $productItem->prices()->create([
        //         'uom_id' => $priceData['uom_id'],
        //         'price' => $priceData['price']
        //     ]);
        // }
    
        if ($request->has('remove_images')) {
            $productItem->images()->whereIn('id', $request->remove_images)->delete();
        }
    
        if ($request->hasFile('images')) {
            $file_upload_path = $s3Service->uploadFile(
                $request->file('images'), 
                'product_item_images'
            );
            $bannerimage->fill(['images' => $file_upload_path])->save();
        }

        // if ($request->hasFile('images')) {
        //     foreach ($request->file('images') as $image) {
        //         $path = $image->store('product_item_images', 'public');
        //         $productItem->images()->create(['image_url' => $path]);
        //     }
        // }
    
        return redirect()->route('admin.productitems.index')->with('flash_message', [
            'title' => '',
            'message' => 'Product Item ' . $productItem->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete ProductItem')) {
            abort('401', '401');
        }

        $productitem = $this->productitem_model->findOrFail($id);
        $productitem->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'ProductItem successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
