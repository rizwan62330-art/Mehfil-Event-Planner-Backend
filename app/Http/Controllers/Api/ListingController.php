<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Category;
class ListingController extends Controller {
 public function index(\Illuminate\Http\Request $request) {
  $query = Listing::where('is_active', true)
   ->with('category:id,name,slug')
   ->withCount(['reviews' => fn($q) => $q->where('is_approved', true)])
   ->withAvg(['reviews' => fn($q) => $q->where('is_approved', true)], 'rating');

  $search = trim((string) $request->query('search', $request->query('q', '')));
  if ($search !== '') {
   $query->where(function ($q) use ($search) {
    $q->where('name', 'like', "%{$search}%")
      ->orWhere('city', 'like', "%{$search}%")
      ->orWhere('address', 'like', "%{$search}%")
      ->orWhereHas('category', fn($category) => $category->where('name', 'like', "%{$search}%"));
   });
  }

  $category = trim((string) $request->query('category', ''));
  if ($category !== '' && $category !== 'All venues') {
   $query->whereHas('category', function ($q) use ($category) {
    $q->where('name', $category)->orWhere('slug', $category);
   });
  }

  $city = trim((string) $request->query('city', ''));
  if ($city !== '') {
   $query->where('city', $city);
  }

  $sort = $request->query('sort', 'recommended');
  if ($sort === 'price-low') {
   $query->orderBy('starting_price');
  } elseif ($sort === 'price-high') {
   $query->orderByDesc('starting_price');
  } elseif ($sort === 'top-rated') {
   $query->orderByDesc('id');
  } else {
   $query->orderBy('id');
  }

  $perPage = min(max((int) $request->query('per_page', 9), 1), 100);
  return response()->json($query->paginate($perPage)->withQueryString());
 }
 public function categories(){return response()->json(Category::orderBy('name')->get(['id','name','slug']));}
 public function show(Listing $listing){abort_unless($listing->is_active,404);return response()->json($listing->load('category:id,name,slug'));}
}
