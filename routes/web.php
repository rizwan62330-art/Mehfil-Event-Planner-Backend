<?php
use App\Models\Listing;
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => view('welcome'));
Route::get('/listings', fn () => view('listings'));
Route::get('/listings/{listing}', function (Listing $listing) {
    abort_unless($listing->is_active, 404);
    $listing->load('category:id,name');
    return view('listing', ['listing' => $listing]);
})->whereNumber('listing');
