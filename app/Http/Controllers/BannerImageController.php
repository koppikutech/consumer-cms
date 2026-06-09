<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BannerImage;
use App\Repositories\BannerImageRepository;
use App\Http\Services\S3Service;

/**
 * Class BannerImageController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class BannerImageController extends Controller
{
    /**
     * BannerImage model instance.
     *
     * @var BannerImage
     */
    private $bannerimage_model;

    /**
     * BannerImageRepository repository instance.
     *
     * @var BannerImageRepository
     */
    private $bannerimage_repository;

    /**
     * Create a new controller instance.
     *
     * @param BannerImage $bannerimage_model
     * @param BannerImageRepository $bannerimage_repository
     */
    public function __construct(BannerImage $bannerimage_model, BannerImageRepository $bannerimage_repository)
    {
        /*
         * Model namespace
         * using $this->bannerimage_model can also access $this->bannerimage_model->where('id', 1)->get();
         * */
        $this->bannerimage_model = $bannerimage_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of bannerimages with other data (related tables).
         * */
        $this->bannerimage_repository = $bannerimage_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (!auth()->user()->hasPermissionTo('Read BannerImage')) {
            abort('401', '401');
        }

        $bannerimages = $this->bannerimage_model->orderBy('order_number')->get();

        return view('admin.pages.bannerimage.index', compact('bannerimages'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!auth()->user()->hasPermissionTo('Create BannerImage')) {
            abort('401', '401');
        }

        return view('admin.pages.bannerimage.create');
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
        if (!auth()->user()->hasPermissionTo('Create BannerImage')) {
            abort('401', '401');
        }

        $this->validate($request, [
            'name' => 'required',
            'content' => 'required',
            'banner_image' => 'mimes:jpg,jpeg,png',
            'file' => 'mimes:jpg,jpeg,png',
            //'product_id'    =>  'required'
        ]);

        $input = $request->all();
        $input['is_active'] = isset($input['is_active']) ? 1 : 0;
        $input['is_new'] = isset($input['is_new']) ? 1 : 0;
        $input['slug'] = str_slug($input['name']);
        
        // Get the highest order_number and add 1
        $maxOrder = $this->bannerimage_model->max('order_number');
        $input['order_number'] = $maxOrder + 1;

        $bannerimage = $this->bannerimage_model->create($input);
        $s3Service = new S3Service();

        if ($request->hasFile('banner_image')) {
            $file_upload_path = $s3Service->uploadFile(
                $request->file('banner_image'), 
                'bannerimage_images'
            );
            $bannerimage->fill(['banner_image' => $file_upload_path])->save();
        }

        if ($request->hasFile('file')) {
            $file_upload_path = $s3Service->uploadFile(
                $request->file('file'), 
                'bannerimage_files'
            );
            $bannerimage->fill(['file' => $file_upload_path])->save();
        }

        return redirect()->route('admin.bannerimages.index')->with('flash_message', [
            'title' => '',
            'message' => 'BannerImage ' . $bannerimage->name . ' successfully added.',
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
        if (!auth()->user()->hasPermissionTo('Read BannerImage')) {
            abort('401', '401');
        }

        $bannerimage = $this->bannerimage_model->findOrFail($id);

        return view('admin.pages.bannerimage.show', compact('bannerimage'));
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
        if (!auth()->user()->hasPermissionTo('Update BannerImage')) {
            abort('401', '401');
        }

        $bannerimage = $this->bannerimage_model->findOrFail($id);

        return view('admin.pages.bannerimage.edit', compact('bannerimage'));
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
        if (!auth()->user()->hasPermissionTo('Update BannerImage')) {
            abort('401', '401');
        }

        $this->validate($request, [
            'name' => 'required',
            'content' => 'required',
            'banner_image' => 'required_if:remove_banner_image,==,1|mimes:jpg,jpeg,png',
            'file' => 'required_if:remove_file,==,1|mimes:jpg,jpeg,png',
            //'product_id'    => 'required'
        ]);

        $bannerimage = $this->bannerimage_model->findOrFail($id);
        $input = $request->all();
        $input['is_active'] = isset($input['is_active']) ? 1 : 0;
        $input['is_new'] = isset($input['is_new']) ? 1 : 0;
        $input['slug'] = str_slug($input['name']);

        $s3Service = new S3Service();

        if ($request->hasFile('banner_image')) {
            $file_upload_path = $s3Service->uploadFile(
                $request->file('banner_image'), 
                'bannerimage_images'
            );
            $input['banner_image'] = $file_upload_path;
        }
        if ($request->has('remove_banner_image') && $request->get('remove_banner_image')) {
            $input['banner_image'] = '';
        }

        if ($request->hasFile('file')) {
            $file_upload_path = $s3Service->uploadFile(
                $request->file('file'), 
                'bannerimage_files'
            );
            $input['file'] = $file_upload_path;
        }
        if ($request->has('remove_file') && $request->get('remove_file')) {
            $input['file'] = '';
        }

        $bannerimage->fill($input)->save();

        return redirect()->route('admin.bannerimages.index')->with('flash_message', [
            'title' => '',
            'message' => 'BannerImage ' . $bannerimage->name . ' successfully updated.',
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
        if (!auth()->user()->hasPermissionTo('Delete BannerImage')) {
            abort('401', '401');
        }

        $bannerimage = $this->bannerimage_model->findOrFail($id);
        $bannerimage->delete();

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $response['message'][] = 'BannerImage successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return response()->json($response);
    }

    public function reorder(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('Update BannerImage')) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $items = $request->get('items');
        
        foreach ($items as $order => $id) {
            $this->bannerimage_model->where('id', $id)
                ->update(['order_number' => $order]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Order updated successfully'
        ]);
    }
}
