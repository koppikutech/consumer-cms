<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AdvocadoVouchers;
use App\Repositories\AdvocadoVouchersRepository;
use App\Services\ZeoniqService;

/**
 * Class AdvocadoVouchersController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class AdvocadoVouchersController extends Controller
{
    /**
     * AdvocadoVouchers model instance.
     *
     * @var AdvocadoVouchers
     */
    private $advocadovouchers_model;

    /**
     * AdvocadoVouchersRepository repository instance.
     *
     * @var AdvocadoVouchersRepository
     */
    private $advocadovouchers_repository;

    /**
     * Create a new controller instance.
     *
     * @param AdvocadoVouchers $advocadovouchers_model
     * @param AdvocadoVouchersRepository $advocadovouchers_repository
     */
    public function __construct(AdvocadoVouchers $advocadovouchers_model, AdvocadoVouchersRepository $advocadovouchers_repository)
    {
        /*
         * Model namespace
         * using $this->advocadovouchers_model can also access $this->advocadovouchers_model->where('id', 1)->get();
         * */
        $this->advocadovouchers_model = $advocadovouchers_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of advocadovouchers with other data (related tables).
         * */
        $this->advocadovouchers_repository = $advocadovouchers_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Read AdvocadoVouchers')) {
            abort('401', '401');
        }

        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->advocadovouchers_model->with('zdiscount')->search($search);

        if (in_array($sortBy, ['zDiscount'])) {
            
            if ($sortBy === 'zDiscount') {
                $query->join('z_discounts', 'advocado_vouchers.zdiscount_id', '=', 'z_discounts.id')
                    ->orderBy('z_discounts.disc_code', $sortDirection);
            }

            $query->select('advocado_vouchers.*');
        } else {
            $query->orderBy($sortBy, $sortDirection);
        }
        if($perPage == -1){
            $advocadovouchers = $query->get();
        }else{  
            $advocadovouchers = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.advocadovouchers.index', compact('advocadovouchers', 'perPage'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create AdvocadoVouchers')) {
            abort('401', '401');
        }

        return view('admin.pages.advocadovouchers.create');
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
        if (!auth()->user()->hasPermissionTo('Create AdvocadoVouchers')) {
            abort('401', '401');
        }

        $this->validate($request, [
            'name' => 'required|unique:advocadovouchers,name,NULL,id,deleted_at,NULL',
            'slug' => 'required|unique:advocadovouchers,slug,NULL,id,deleted_at,NULL',
            'content' => 'required',
            'banner_image' => 'mimes:jpg,jpeg,png',
            'file' => 'mimes:docx,doc,pdf',
        ]);

        $input = $request->all();
        $input['is_active'] = isset($input['is_active']) ? 1 : 0;
        /* if slug is hidden, generate slug automatically */
        $input['slug'] = str_slug($input['name']);

        $advocadovouchers = $this->advocadovouchers_model->create($input);

        if ($request->hasFile('banner_image')) {
            $file_upload_path = $this->advocadovouchers_repository->uploadFile($request->file('banner_image'), /*'banner_image'*/null, 'advocadovouchers_images');
            $advocadovouchers->fill(['banner_image' => $file_upload_path])->save();
        }
        if ($request->hasFile('file')) {
            $file_upload_path = $this->advocadovouchers_repository->uploadFile($request->file('file'), /*'file'*/null, 'advocadovouchers_files');
            $advocadovouchers->fill(['file' => $file_upload_path])->save();
        }

        return redirect()->route('admin.advocadovouchers.index')->with('flash_message', [
            'title' => '',
            'message' => 'AdvocadoVouchers ' . $advocadovouchers->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read AdvocadoVouchers')) {
            abort('401', '401');
        }

        $advocadovouchers = $this->advocadovouchers_model->findOrFail($id);

        return view('admin.pages.advocadovouchers.show', compact('advocadovouchers'));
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
        if (!auth()->user()->hasPermissionTo('Update AdvocadoVouchers')) {
            abort('401', '401');
        }

        $advocadovouchers = $this->advocadovouchers_model->findOrFail($id);

        return view('admin.pages.advocadovouchers.edit', compact('advocadovouchers'));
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
        if (!auth()->user()->hasPermissionTo('Update AdvocadoVouchers')) {
            abort('401', '401');
        }

        $this->validate($request, [
            'name' => 'required|unique:advocadovouchers,name,' . $id . ',id,deleted_at,NULL',
            'slug' => 'required|unique:advocadovouchers,slug,' . $id . ',id,deleted_at,NULL',
            'content' => 'required',
            'banner_image' => 'required_if:remove_banner_image,==,1|mimes:jpg,jpeg,png',
            'file' => 'required_if:remove_file,==,1|mimes:docx,doc,pdf',
        ]);

        $advocadovouchers = $this->advocadovouchers_model->findOrFail($id);
        $input = $request->all();
        $input['is_active'] = isset($input['is_active']) ? 1 : 0;
        /* if slug is hidden, generate slug automatically */
        $input['slug'] = str_slug($input['name']);

        if ($request->hasFile('banner_image')) {
            $file_upload_path = $this->advocadovouchers_repository->uploadFile($request->file('banner_image'), /*'banner_image'*/null, 'advocadovouchers_images');
            $input['banner_image'] = $file_upload_path;
        }
        if ($request->has('remove_banner_image') && $request->get('remove_banner_image')) {
            $input['banner_image'] = '';
        }

        if ($request->hasFile('file')) {
            $file_upload_path = $this->advocadovouchers_repository->uploadFile($request->file('file'), /*'file'*/null, 'advocadovouchers_files');
            $input['file'] = $file_upload_path;
        }
        if ($request->has('remove_file') && $request->get('remove_file')) {
            $input['file'] = '';
        }

        $advocadovouchers->fill($input)->save();

        return redirect()->route('admin.advocadovouchers.index')->with('flash_message', [
            'title' => '',
            'message' => 'AdvocadoVouchers ' . $advocadovouchers->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete AdvocadoVouchers')) {
            abort('401', '401');
        }

        $advocadovouchers = $this->advocadovouchers_model->findOrFail($id);
        $advocadovouchers->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'AdvocadoVouchers successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }

    public function sync(Request $request)
    {
        try {
            $output = \Artisan::call('advocado:sync-vouchers');
            
            // Get the command output to get the count
            $commandOutput = \Artisan::output();
            preg_match('/Found (\d+) vouchers to process/', $commandOutput, $matches);
            $count = $matches[1] ?? 0;
            
            return redirect()->route('admin.advocadovouchers.index')
                ->with('success', "Successfully synced {$count} vouchers from Advocado");
            
        } catch (\Exception $e) {
            \Log::error('Error in Advocado sync endpoint', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->route('admin.advocadovouchers.index')
                ->with('error', 'Failed to sync vouchers: ' . $e->getMessage());
        }
    }

    /**
     * Map a ZDiscount to an AdvocadoVoucher
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function mapZDiscount(Request $request)
    {
        try {
            $advocadoVoucherId = $request->input('advocadoVoucherId');
            $zdiscountId = $request->input('zdiscountId');
            
            // Validate inputs
            if (empty($advocadoVoucherId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required parameters'
                ], 400);
            }
            
            // Try to find the voucher
            $advocadoVoucher = $this->advocadovouchers_model->find($advocadoVoucherId);
            // Try to find the discount
            $zdiscount = \App\Models\ZDiscount::find($zdiscountId);
            // Save the mapping
            $advocadoVoucher->zdiscount_id = $zdiscountId;
            $advocadoVoucher->is_welcome_voucher = $request->input('isWelcomeVoucher');
            $advocadoVoucher->quantity = $request->input('quantity');

            // If setting as welcome voucher, update all others to 0
            if ($request->input('isWelcomeVoucher') == 1) {
                AdvocadoVouchers::where('is_welcome_voucher', 1)
                    ->where('id', '!=', $advocadoVoucher->id)
                    ->update(['is_welcome_voucher' => 0]);
            }
            
            $advocadoVoucher->save();

            return response()->json([
                'success' => true,
                'message' => 'Zeoniq Discount "' . @$zdiscount->disc_code . '" successfully mapped to voucher "' . $advocadoVoucher->name . '"'
            ]);
        } catch (\Exception $e) {
            \Log::error('Error mapping ZDiscount', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'advocadoVoucherId' => $request->input('advocadoVoucherId'),
                'zdiscountId' => $request->input('zdiscountId')
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error mapping Zeoniq Discount: ' . $e->getMessage()
            ], 500);
        }
    }
}
