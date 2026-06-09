<?php

namespace App\Http\Controllers;

use App\Http\Traits\SystemSettingTrait;
use App\Repositories\SystemSettingRepository;
use Illuminate\Http\Request;
use App\Models\SystemSetting;
use File;

/**
 * Class SystemSettingController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class SystemSettingController extends Controller
{
    use SystemSettingTrait;

    /*
    |--------------------------------------------------------------------------
    | SystemSetting Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles system settings.
    |
    */

    /**
     * Create a new controller instance.
     *
     * @param SystemSetting $system_setting_model
     * @param SystemSettingRepository $system_setting_repository
     */
    public function __construct(SystemSetting $system_setting_model,
                                SystemSettingRepository $system_setting_repository,
    )
    {
        /*
         * Model namespace
         * using $this->system_setting_model can also access $this->system_setting_model->where('id', 1)->get();
         * */
        $this->system_setting_model = $system_setting_model;

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of system_settings with other data (related tables).
         * */
        $this->system_setting_repository = $system_setting_repository;

//        $this->middleware(['isAdmin']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index()
    {
        // if (!auth()->user()->hasPermissionTo('Read System Setting')) {
        //     abort('401', '401');
        // }

        $system_settings = $this->system_setting_model->get();

        return view('admin.pages.system_setting.index', compact('system_settings'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        // if (!auth()->user()->hasPermissionTo('Create System Setting')) {
        //     abort('401', '401');
        // }

        $max_code = $this->generateSystemCode($this->system_setting_model, 'SS');

        return view('admin.pages.system_setting.create', compact('max_code'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     *
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // if (!auth()->user()->hasPermissionTo('Create System Setting')) {
        //     abort('401', '401');
        // }

        $this->validate($request, [
            'code' => 'required|max:25',
            'name' => 'required|max:75',
            //'value' => 'required',
        ]);

        $input = $request->all();
        if ($request->type == 'toggle') {
            $input['value'] = isset($input['value']) ? 1 : 0;
        }
        $system_setting = $this->system_setting_model->create($input);

        return redirect()->route('admin.system_settings.index')
            ->with('flash_message', [
                'code' => '',
                'message' => 'System setting ' . $system_setting->name . ' successfully added.',
                'type' => 'success'
            ]);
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
        // if (!auth()->user()->hasPermissionTo('Update System Setting')) {
        //     abort('401', '401');
        // }

        $system_setting = $this->system_setting_model->findOrFail($id);

        return view('admin.pages.system_setting.edit', compact('system_setting'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  int $id
     *
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // if (!auth()->user()->hasPermissionTo('Update System Setting')) {
        //     abort('401', '401');
        // }

        $this->validate($request, [
            'code' => 'required|max:25',
            'name' => 'required|max:75',
            //'value' => 'required',
        ]);

        $system_setting = $this->system_setting_model->findOrFail($id);
        //$input = $request->only(['code', 'name', 'value']);
        $input = $request->all();
        if ($system_setting->type == 'toggle') {
            $input['value'] = isset($input['value']) ? 1 : 0;
        }

        if ($system_setting->type == 'file') {
            $file_upload_path = $this->system_setting_repository->uploadFile($request->file('value'), $system_setting);
            $input['value'] = $file_upload_path;
        }
        $system_setting->fill($input)->save();

        if ($system_setting->code == 'BJCDL008') {
            if ($system_setting->value == 1) {
                $this->system_maintenance_model::create([
                    'user_id' => auth()->user()->id
                ]);
            }
        }

        return redirect()->route('admin.system_settings.index')
            ->with('flash_message', [
                'code' => '',
                'message' => 'System setting ' . $system_setting->name . ' successfully updated.',
                'type' => 'success'
            ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int $id
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        // if (!auth()->user()->hasPermissionTo('Delete System Setting')) {
        //     abort('401', '401');
        // }

        $response = array(
            'status' => FALSE,
            'data' => array(),
            'message' => array(),
        );

        $system_setting = $this->system_setting_model->findOrFail($id);
        $system_setting->delete();

        $response['message'][] = 'System Setting successfully deleted.';
        $response['data']['id'] = $id;
        $response['status'] = TRUE;

        return json_encode($response);
    }

    public function updateGeneral(Request $request)
    {
        // Validate and save general settings
        $request->validate([
            'idle_time' => 'required|integer',
            'min_taps' => 'required|integer',
            'logo' => 'nullable|file|mimes:jpg,jpeg,png',
        ]);

        // Handle logo file upload
        if ($request->hasFile('logo')) {
            $file_upload_path = $this->uploadFile($request->file('logo'), null, 'logos');
            SystemSetting::where('code', 'BJCDL004')->update(['value' => $file_upload_path]);
        }

        // Update general settings in the database
        SystemSetting::where('code', 'BJCDL008')->update(['value' => $request->input('idle_time')]);
        SystemSetting::where('code', 'BJCDL009')->update(['value' => $request->input('maintenance_mode')]);
        SystemSetting::where('code', 'BJCDL010')->update(['value' => $request->input('min_taps')]);

        return redirect()->back()->with('success', 'General settings updated successfully.');
    }

    public function updateLicense(Request $request)
    {
        // Validate and save license settings
        $request->validate([
            // 'school_name' => 'required|string',
            // 'address' => 'required|string',
            // 'population' => 'required|integer',
            // 'expiration' => 'required|date',
            'hardware_signature' => 'required|string',
        ]);

        // Update license in the database
        SystemSetting::where('code', 'BJCDL001')->update(['value' => $request->input('school_name')]);
        SystemSetting::where('code', 'BJCDL005')->update(['value' => $request->input('address')]);
        SystemSetting::where('code', 'BJCDL006')->update(['value' => $request->input('population')]);
        SystemSetting::where('code', 'BJCDL010')->update(['value' => $request->input('expiration')]);
        SystemSetting::where('code', 'BJCDL007')->update(['value' => $request->input('hardware_signature')]);

        return redirect()->back()->with('success', 'License updated successfully.');
    }

    public function updatePercentages(Request $request)
    {
        // Validate and save percentage settings
        $request->validate([
            'sss_percentage' => 'required|numeric',
            'philhealth_percentage' => 'required|numeric',
            'hmdf_percentage' => 'required|numeric',
        ]);

        // Update percentages in the database
        SystemSetting::where('code', 'BJCDL011')->update(['value' => $request->input('sss_percentage')]);
        SystemSetting::where('code', 'BJCDL013')->update(['value' => $request->input('philhealth_percentage')]);
        SystemSetting::where('code', 'BJCDL012')->update(['value' => $request->input('hmdf_percentage')]);

        return redirect()->back()->with('success', 'Percentages updated successfully.');
    }

    public function showGeneral()
    {
        // Fetch general settings based on seeder codes
        $settings = (object) [
            'idle_time' => SystemSetting::where('code', 'BJCDL008')->value('value'),
            'maintenance_mode' => SystemSetting::where('code', 'BJCDL009')->value('value'),
            'min_taps' => SystemSetting::where('code', 'BJCDL010')->value('value'),
            'logo' => SystemSetting::where('code', 'BJCDL004')->value('value'),
        ];

        return view('admin.pages.system_setting.general', compact('settings'));
    }

    public function showLicense()
    {
        // Fetch license settings based on seeder codes
        $license = (object) [
            'school_name' => SystemSetting::where('code', 'BJCDL001')->value('value'),
            'address' => SystemSetting::where('code', 'BJCDL005')->value('value'),
            'population' => SystemSetting::where('code', 'BJCDL006')->value('value'),
            'expiration' => SystemSetting::where('code', 'BJCDL010')->value('value'),
            'hardware_signature' => SystemSetting::where('code', 'BJCDL007')->value('value'),
        ];

        return view('admin.pages.system_setting.license', compact('license'));
    }

    public function showPercentages()
    {
        // Fetch percentage settings based on seeder codes
        $settings = (object) [
            'sss_percentage' => SystemSetting::where('code', 'BJCDL011')->value('value'),
            'philhealth_percentage' => SystemSetting::where('code', 'BJCDL013')->value('value'),
            'hmdf_percentage' => SystemSetting::where('code', 'BJCDL012')->value('value'),
        ];

        return view('admin.pages.system_setting.percentages', compact('settings'));
    }

    /**
     * Upload and move file to directory
     *
     * @param $file
     * @param $type
     * @param $path
     *
     * @return string $file_upload_path;
     */
    public function uploadFile($file, $type = null, $path)
    {
        $extension = $file->getClientOriginalExtension();
        $file_name = substr((pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 0, 30) . '-' . time() . ($type ? '-' . $type : '') . '.' . $extension;
        $file_name = preg_replace("/[^a-z0-9\_\-\.]/i", '', $file_name);
        $file_path = '/uploads/' . $path;
        $directory = public_path() . $file_path;
 
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0777);
        }

        $file->move($directory, $file_name);
        $file_upload_path = 'public' . $file_path . '/' . $file_name;
        return $file_upload_path;
    }

}
