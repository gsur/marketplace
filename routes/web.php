<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    abort( 403 );
});
Route::get('/megamarket.xml', function () {
    return response( \Illuminate\Support\Facades\Storage::get( 'megamarket.xml' ) )->withHeaders( [ 'Content-Type' =>'text/xml' ] );
});
Route::any( 'order/new', [ \App\Http\Controllers\MegamarketController::class, 'newOrder' ] );
Route::any( 'order/cancel', [ \App\Http\Controllers\MegamarketController::class, 'cancelOrder' ] );
