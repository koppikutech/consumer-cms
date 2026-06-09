<?php

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

//Auth::routes();

/* for site restriction post */
Route::post('/site_restricted', ['as' => 'site_restricted', 'uses' => 'SiteRestrictedController@index']);

Route::group(
    [
        "middleware" => ['revalidate'],
    ], function () {

    /*
    * Admin
    */
    /* Login Routes */
    Route::get('/admin/login', ['as' => 'admin.login', 'uses' => 'Admin\Auth\LoginController@showLoginForm']);
    Route::post('/admin/login', ['as' => 'admin.login.post', 'uses' => 'Admin\Auth\LoginController@login']);
    Route::get('/admin/logout', ['as' => 'admin.logout', 'uses' => 'Admin\Auth\LoginController@logout']);
    Route::post('/admin/logout', ['as' => 'admin.logout.post', 'uses' => 'Admin\Auth\LoginController@logout']);

});