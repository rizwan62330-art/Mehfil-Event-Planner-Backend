<!doctype html>
<html lang="en">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <title>Browse Venues - Mehfil</title>
 <script src="https://cdn.tailwindcss.com"></script>
 <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
 <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
</head>
<body class="bg-stone-50 text-stone-900">
<main class="mx-auto max-w-7xl px-4 py-10 sm:px-6" x-data="listingsDirectory()" x-init="init()">
 <a href="/" class="text-sm font-semibold text-emerald-900">&larr; Mehfil home</a>
 <header class="mt-6">
  <p class="text-xs font-bold uppercase tracking-widest text-amber-700">Find your setting</p>
  <h1 class="mt-2 text-4xl font-bold text-emerald-950">Browse event venues</h1>
 </header>

 <form class="mt-8 grid gap-3 rounded-2xl bg-white p-4 shadow sm:grid-cols-[1fr_220px_auto]" @submit.prevent="searchNow()">
  <label>
   <span class="sr-only">Search venues</span>
   <input x-model="search" @input.debounce.300ms="searchNow()" type="search" placeholder="Search venue name or city"
          class="h-12 w-full rounded-xl border border-stone-300 px-4 outline-none focus:border-emerald-700">
  </label>
  <label>
   <span class="sr-only">Category</span>
   <select x-model="category" @change="searchNow()" class="h-12 w-full rounded-xl border border-stone-300 px-4 outline-none focus:border-emerald-700">
    <option value="">All categories</option>
    <template x-for="item in categories" :key="item.id">
     <option :value="item.name" x-text="item.name"></option>
    </template>
   </select>
  </label>
  <button type="submit" class="h-12 rounded-xl bg-emerald-950 px-6 font-semibold text-white">Search</button>
 </form>

 <p class="mt-6 text-sm text-stone-500" x-show="meta" x-text="meta ? `${meta.total} venue${meta.total === 1 ? '' : 's'} found` : ''"></p>
 <div class="mt-4 grid gap-6 md:grid-cols-2 lg:grid-cols-3" x-show="!loading">
  <template x-for="listing in listings" :key="listing.id">
   <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
    <div class="h-52 bg-stone-200">
     <img :src="listing.image_url || 'https://images.unsplash.com/photo-1519225421980-715cb0215aed?w=900&q=80'"
          :alt="`${listing.name} venue`" class="h-full w-full object-cover" loading="lazy">
    </div>
    <div class="p-5">
     <p class="text-xs font-bold uppercase tracking-widest text-amber-700" x-text="listing.category?.name"></p>
     <h2 class="mt-2 text-xl font-bold" x-text="listing.name"></h2>
     <p class="mt-1 text-sm text-stone-500" x-text="`${listing.address}, ${listing.city}`"></p>
     <p class="mt-4 font-bold text-emerald-950" x-text="`PKR ${Number(listing.starting_price).toLocaleString('en-PK')}`"></p>
     <a :href="`/listings/${listing.id}`" class="mt-4 inline-flex text-sm font-semibold text-emerald-900 underline-offset-2 hover:underline">Reviews and details</a>
    </div>
   </article>
  </template>
 </div>
 <p class="mt-10 text-center text-stone-500" x-show="loading">Loading venues...</p>
 <p class="mt-10 rounded-xl border border-dashed p-10 text-center text-stone-500" x-show="!loading && listings.length === 0">No venues match these filters.</p>

 <nav class="mt-10 flex items-center justify-center gap-3" aria-label="Pagination" x-show="meta && meta.last_page > 1">
  <button type="button" @click="goToPage(meta.current_page - 1)" :disabled="meta.current_page === 1"
          class="rounded-lg border border-stone-300 bg-white px-4 py-2 disabled:cursor-not-allowed disabled:opacity-40">Previous</button>
  <span class="text-sm text-stone-600" x-text="`Page ${meta.current_page} of ${meta.last_page}`"></span>
  <button type="button" @click="goToPage(meta.current_page + 1)" :disabled="meta.current_page === meta.last_page"
          class="rounded-lg border border-stone-300 bg-white px-4 py-2 disabled:cursor-not-allowed disabled:opacity-40">Next</button>
 </nav>
</main>
<script>
 function listingsDirectory() {
  return {
   listings: [],
   categories: [],
   meta: null,
   search: '',
   category: '',
   loading: true,
   async init() {
    const categories = await axios.get('/api/categories');
    this.categories = categories.data;
    await this.load();
   },
   searchNow() {
    this.meta = this.meta ? {...this.meta, current_page: 1} : null;
    this.load();
   },
   async goToPage(page) {
    if (!this.meta || page < 1 || page > this.meta.last_page) return;
    await this.load(page);
   },
   async load(page = 1) {
    this.loading = true;
    try {
     const response = await axios.get('/api/listings', {params: {
      search: this.search,
      category: this.category,
      page,
      per_page: 9
     }});
     this.listings = response.data.data;
     this.meta = {
      current_page: response.data.current_page,
      last_page: response.data.last_page,
      total: response.data.total
     };
    } catch (error) {
     this.listings = [];
     this.meta = null;
     console.error('Could not load listings', error);
    } finally {
     this.loading = false;
    }
   }
  };
 }
</script>
</body>
</html>
