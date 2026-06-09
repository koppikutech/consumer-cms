<?php

namespace App\Http\Controllers;

use App\Http\Traits\SystemSettingTrait;
use App\Models\Attachment;
use App\Models\BannerImage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Class PageController
 * @package App\Http\Controllers
 */
class PageController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Pages Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles pages in front end and page module in admin.
    |
    */

    use SystemSettingTrait;

    /*
    |--------------------------------------------------------------------------
    | Front
    |--------------------------------------------------------------------------
    */

    /**
     * Create a new controller instance.
     *
     * @param Page $page_model
     * @param PageType $page_type_model
     * @param SeoMetaRepository $seo_meta_repository
     * @param PageRepository $page_repository
     * @param PageSection $page_section_model
     */
    public function __construct(

    )
    {
        /*
         * Model namespace
         * using $this->role_model can also access $this->role_model->where('id', 1)->get();
         * */

        /*
         * Repository namespace
         * this class may include methods that can be used by other controllers, like getting of posts with other data (related tables).
         * */
    }

    /**
     * Show the application home page.
     *
     * @return \Illuminate\Http\Response
     */
    public function home()
    {
        return view('front.pages.home');
    }

    /**
     * Display the specified resource.
     *
     * @param  string $slug
     * @param  string $product_slug
     *
     * @return \Illuminate\Http\Response
     */
    public function showPages($slug = '')
    {
        if ($slug == '') {
            return view('laminar');
        } else {
            if (auth()->check()) {
                return redirect('/admin/dashboard');
            } else {
                return redirect('/admin/login');
            }
        }
    
    }

    public function getBannerImages()
    {
        $query = BannerImage::with([
                'product' => function ($q) {
                    $q->with(['prices', 'uoms', 'images', 'menuItems']);
                }
            ])
            ->whereNull('deleted_at')
            ->where('is_active', 1)
            ->orderBy('order_number', 'ASC')
            ->get();

        return response()->json([
            'status' => 200,
            'message' => 'Successfully retrieved',
            'data' => [
                'home_screen_banner' => $query,
            ],
        ], 200);
    }

}
