<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Discount;
use App\Repositories\DiscountRepository;

/**
 * Class DiscountController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class DiscountController extends Controller
{
    /**
     * Discount model instance.
     *
     * @var Discount
     */
    private $discount_model;

    /**
     * DiscountRepository repository instance.
     *
     * @var DiscountRepository
     */
    private $discount_repository;

    /**
     * Create a new controller instance.
     *
     * @param Discount $discount_model
     * @param DiscountRepository $discount_repository
     */
    public function __construct(Discount $discount_model, DiscountRepository $discount_repository)
    {
        /*
         * Model namespace
         * using $this->discount_model can also access $this->discount_model->where('id', 1)->get();
         * */
        $this->discount_model = $discount_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of discounts with other data (related tables).
         * */
        $this->discount_repository = $discount_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index()
    {
        if (!auth()->user()->hasPermissionTo('Read Discount')) {
            abort('401', '401');
        }

        $discounts = $this->discount_model->get();

        return view('admin.pages.discount.index', compact('discounts'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Discount')) {
            abort('401', '401');
        }

        return view('admin.pages.discount.create');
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
        if (!auth()->user()->hasPermissionTo('Create Discount')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'code' => 'required|unique:discounts,code,NULL,id,deleted_at,NULL',
            'description' => 'required',
            'discount_type' => 'required|in:Fixed,Percentage',
            'amount' => 'required|numeric',
        ]);
    
        $input = $request->all();
        $input['is_active'] = isset($input['is_active']) ? 1 : 0;
    
        $discount = $this->discount_model->create($input);
    
        return redirect()->route('admin.discounts.index')->with('flash_message', [
            'title' => '',
            'message' => 'Discount ' . $discount->code . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Discount')) {
            abort('401', '401');
        }

        $discount = $this->discount_model->findOrFail($id);

        return view('admin.pages.discount.show', compact('discount'));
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
        if (!auth()->user()->hasPermissionTo('Update Discount')) {
            abort('401', '401');
        }

        $discount = $this->discount_model->findOrFail($id);

        return view('admin.pages.discount.edit', compact('discount'));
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
        if (!auth()->user()->hasPermissionTo('Update Discount')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'code' => 'required|unique:discounts,code,' . $id . ',id,deleted_at,NULL',
            'description' => 'required',
            'discount_type' => 'required|in:Fixed,Percentage',
            'amount' => 'required|numeric',
        ]);
    
        $discount = $this->discount_model->findOrFail($id);
        $input = $request->all();
        $input['is_active'] = isset($input['is_active']) ? 1 : 0;
    
        $discount->fill($input)->save();
    
        return redirect()->route('admin.discounts.index')->with('flash_message', [
            'title' => '',
            'message' => 'Discount ' . $discount->code . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete Discount')) {
            abort('401', '401');
        }

        $discount = $this->discount_model->findOrFail($id);
        $discount->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Discount successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
