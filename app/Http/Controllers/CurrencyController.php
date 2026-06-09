<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Currency;
use App\Repositories\CurrencyRepository;

/**
 * Class CurrencyController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class CurrencyController extends Controller
{
    /**
     * Currency model instance.
     *
     * @var Currency
     */
    private $currency_model;

    /**
     * CurrencyRepository repository instance.
     *
     * @var CurrencyRepository
     */
    private $currency_repository;

    /**
     * Create a new controller instance.
     *
     * @param Currency $currency_model
     * @param CurrencyRepository $currency_repository
     */
    public function __construct(Currency $currency_model, CurrencyRepository $currency_repository)
    {
        /*
         * Model namespace
         * using $this->currency_model can also access $this->currency_model->where('id', 1)->get();
         * */
        $this->currency_model = $currency_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of currencies with other data (related tables).
         * */
        $this->currency_repository = $currency_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index()
    {
        if (!auth()->user()->hasPermissionTo('Read Currency')) {
            abort('401', '401');
        }

        $currencies = $this->currency_model->get();

        return view('admin.pages.currency.index', compact('currencies'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create Currency')) {
            abort('401', '401');
        }

        return view('admin.pages.currency.create');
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
        if (!auth()->user()->can('Create Currency')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'code' => 'required|string|size:3|unique:currencies,code,NULL,id,deleted_at,NULL',
            'name' => 'required|string|max:50|unique:currencies,name,NULL,id,deleted_at,NULL',
            'exchange_rate' => 'required|numeric|min:0',
        ]);
    
        $input = $request->only(['code', 'name', 'exchange_rate']);
        $input['is_active'] = $request->has('is_active') ? 1 : 0;
    
        $currency = $this->currency_model->create($input);
    
        return redirect()->route('admin.currencies.index')->with('flash_message', [
            'title' => '',
            'message' => 'Currency ' . $currency->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read Currency')) {
            abort('401', '401');
        }

        $currency = $this->currency_model->findOrFail($id);

        return view('admin.pages.currency.show', compact('currency'));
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
        if (!auth()->user()->hasPermissionTo('Update Currency')) {
            abort('401', '401');
        }

        $currency = $this->currency_model->findOrFail($id);

        return view('admin.pages.currency.edit', compact('currency'));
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
        if (!auth()->user()->can('Update Currency')) {
            abort(401, 'Unauthorized');
        }
    
        $this->validate($request, [
            'code' => 'required|string|size:3|unique:currencies,code,' . $id . ',id,deleted_at,NULL',
            'name' => 'required|string|max:50|unique:currencies,name,' . $id . ',id,deleted_at,NULL',
            'exchange_rate' => 'required|numeric|min:0',
        ]);
    
        $currency = $this->currency_model->findOrFail($id);
        $input = $request->only(['code', 'name', 'exchange_rate']);
        $input['is_active'] = $request->has('is_active') ? 1 : 0;
    
        $currency->fill($input)->save();
    
        return redirect()->route('admin.currencies.index')->with('flash_message', [
            'title' => '',
            'message' => 'Currency ' . $currency->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete Currency')) {
            abort('401', '401');
        }

        $currency = $this->currency_model->findOrFail($id);
        $currency->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'Currency successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }
}
