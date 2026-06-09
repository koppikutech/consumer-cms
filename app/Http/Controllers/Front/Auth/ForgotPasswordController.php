<?php

namespace App\Http\Controllers\Front\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Http\Traits\SystemSettingTrait;

/**
 * Class ForgotPasswordController
 * @package App\Http\Controllers\Auth
 */
class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails, SystemSettingTrait;

    /**
     * Create a new controller instance.
     *x
     *
     */
    public function __construct()
    {
        $this->middleware('isFront.guest');
    }

    /**
     * Display the form to request a password reset link.
     *
     * @return \Illuminate\Http\Response
     */
    public function showLinkRequestForm()
    {
        // $page = $this->page_repository->getActivePageBySlug('guest/password/email');
        // if (!empty($page)) {
        //     $seo_meta = $this->getSeoMeta($page);
        // }

        // return view('front.auth.passwords.email', compact('page'));
    }
}
