<!doctype html>
<html lang="en">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <title>{{ $listing->name }} - Mehfil</title>
 <script src="https://cdn.tailwindcss.com"></script>
 <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
 <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
</head>
<body class="bg-stone-50 text-stone-900">
<main class="mx-auto max-w-3xl px-4 py-10 sm:px-6" x-data="listingPage({{ $listing->id }})" x-init="init()">
 <a href="/listings" class="text-sm font-semibold text-emerald-900">&larr; All venues</a>

 <header class="mt-6 flex flex-wrap items-start justify-between gap-4">
  <div>
   <p class="text-xs font-bold uppercase tracking-widest text-amber-700">{{ $listing->category->name ?? 'Venue' }}</p>
   <h1 class="mt-2 text-4xl font-bold text-emerald-950">{{ $listing->name }}</h1>
   <p class="mt-2 text-sm text-stone-500">{{ $listing->address }}, {{ $listing->city }}</p>
  </div>
  <div class="text-sm" x-show="user">
   <p class="font-semibold" x-text="user ? user.name : ''"></p>
   <button type="button" @click="signOut()" class="mt-1 text-emerald-900 underline">Sign out</button>
  </div>
 </header>

 <p class="mt-6 leading-7 text-stone-600">{{ $listing->description }}</p>
 <p class="mt-4 font-bold text-emerald-950">From PKR {{ number_format((float) $listing->starting_price) }} · up to {{ $listing->capacity }} guests</p>

 <section class="mt-8 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm" x-show="!user">
  <div class="flex gap-2 rounded-xl bg-stone-100 p-1">
   <button type="button" @click="authMode='signin'" :class="authMode==='signin' ? 'bg-white shadow' : 'text-stone-500'" class="flex-1 rounded-lg py-2 text-sm font-semibold">Sign in</button>
   <button type="button" @click="authMode='signup'" :class="authMode==='signup' ? 'bg-white shadow' : 'text-stone-500'" class="flex-1 rounded-lg py-2 text-sm font-semibold">Create account</button>
  </div>

  <form class="mt-5 space-y-3" @submit.prevent="submitAuth()">
   <label class="block text-sm font-semibold" x-show="authMode==='signup'">Full name
    <input x-model="auth.name" type="text" minlength="2" autocomplete="name" class="mt-1 h-11 w-full rounded-xl border border-stone-300 px-3">
   </label>
   <label class="block text-sm font-semibold">Email
    <input x-model="auth.email" type="email" required autocomplete="email" class="mt-1 h-11 w-full rounded-xl border border-stone-300 px-3">
   </label>
   <label class="block text-sm font-semibold">Password
    <input x-model="auth.password" type="password" required minlength="8" autocomplete="current-password" class="mt-1 h-11 w-full rounded-xl border border-stone-300 px-3">
   </label>
   <label class="block text-sm font-semibold" x-show="authMode==='signup'">Confirm password
    <input x-model="auth.password_confirmation" type="password" minlength="8" autocomplete="new-password" class="mt-1 h-11 w-full rounded-xl border border-stone-300 px-3">
   </label>
   <p class="text-sm text-red-700" x-show="authError" x-text="authError"></p>
   <button type="submit" class="h-11 rounded-xl bg-emerald-950 px-5 font-semibold text-white" x-text="authMode==='signin' ? 'Sign in' : 'Create account'"></button>
  </form>
 </section>

 <section class="mt-10">
  <h2 class="text-2xl font-bold text-emerald-950">Reviews</h2>
  <p class="mt-3 text-sm text-stone-500" x-show="!loadingReviews && reviews.length === 0">No reviews yet. Be the first to share your experience.</p>
  <div class="mt-4 space-y-3">
   <template x-for="review in reviews" :key="review.id">
    <article class="rounded-xl bg-white p-4 shadow-sm">
     <div class="flex justify-between gap-3 text-sm">
      <strong x-text="review.user?.name || 'Member'"></strong>
      <span class="text-stone-500" x-text="`${review.rating}/5`"></span>
     </div>
     <p class="mt-2 text-sm leading-6 text-stone-600" x-text="review.comment"></p>
    </article>
   </template>
  </div>

  <form class="mt-6 space-y-3 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm" @submit.prevent="submitReview()">
   <h3 class="font-semibold">Write a review</h3>
   <p class="text-sm text-stone-500" x-show="!user">Sign in to post a review. It appears on this page right away.</p>
   <label class="block text-sm font-semibold">Your rating
    <select x-model.number="rating" aria-label="Rating" class="mt-1 h-11 w-full rounded-xl border border-stone-300 px-3">
     <option value="5">5 stars</option>
     <option value="4">4 stars</option>
     <option value="3">3 stars</option>
     <option value="2">2 stars</option>
     <option value="1">1 star</option>
    </select>
   </label>
   <label class="block text-sm font-semibold">Comment
    <textarea x-model="comment" required minlength="10" maxlength="3000" rows="4" placeholder="At least 10 characters" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2"></textarea>
   </label>
   <p class="text-sm text-red-700" x-show="reviewError" x-text="reviewError"></p>
   <p class="text-sm text-emerald-800" x-show="reviewNotice" x-text="reviewNotice"></p>
   <button type="submit" class="h-11 rounded-xl bg-emerald-950 px-5 font-semibold text-white">Submit review</button>
  </form>
 </section>
</main>
<script>
 function listingPage(listingId) {
  const tokenKey = 'mehfil_token';
  return {
   listingId,
   user: null,
   reviews: [],
   loadingReviews: true,
   authMode: 'signin',
   auth: { name: '', email: '', password: '', password_confirmation: '' },
   authError: '',
   rating: 5,
   comment: '',
   reviewError: '',
   reviewNotice: '',
   token() { return sessionStorage.getItem(tokenKey); },
   client() {
    const headers = { Accept: 'application/json' };
    const token = this.token();
    if (token) headers.Authorization = `Bearer ${token}`;
    return axios.create({ headers });
   },
   messageFrom(error) {
    const data = error.response?.data;
    const first = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
    return first || data?.message || 'Request failed.';
   },
   async init() {
    await Promise.all([this.loadMe(), this.loadReviews()]);
   },
   async loadMe() {
    if (!this.token()) return;
    try {
     const response = await this.client().get('/api/me');
     this.user = response.data.user;
    } catch (error) {
     sessionStorage.removeItem(tokenKey);
     this.user = null;
    }
   },
   async loadReviews() {
    this.loadingReviews = true;
    try {
     const response = await axios.get(`/api/listings/${this.listingId}/reviews`);
     this.reviews = response.data;
    } catch (error) {
     this.reviewError = this.messageFrom(error);
    } finally {
     this.loadingReviews = false;
    }
   },
   async submitAuth() {
    this.authError = '';
    const path = this.authMode === 'signup' ? '/api/register' : '/api/login';
    const body = { email: this.auth.email.trim(), password: this.auth.password };
    if (this.authMode === 'signup') {
     body.name = this.auth.name.trim();
     body.password_confirmation = this.auth.password_confirmation;
    }
    try {
     const response = await axios.post(path, body, { headers: { Accept: 'application/json' } });
     sessionStorage.setItem(tokenKey, response.data.token);
     this.user = response.data.user;
     this.auth.password = '';
     this.auth.password_confirmation = '';
    } catch (error) {
     this.authError = this.messageFrom(error);
    }
   },
   async signOut() {
    try { await this.client().post('/api/logout'); } catch (error) {}
    sessionStorage.removeItem(tokenKey);
    this.user = null;
   },
   async submitReview() {
    this.reviewError = '';
    this.reviewNotice = '';
    if (!this.user) {
     this.reviewError = 'Sign in before submitting a review.';
     return;
    }
    try {
     await this.client().post(`/api/listings/${this.listingId}/reviews`, {
      rating: Number(this.rating),
      comment: this.comment
     });
     this.comment = '';
     this.rating = 5;
     this.reviewNotice = 'Review submitted successfully.';
     await this.loadReviews();
    } catch (error) {
     this.reviewError = this.messageFrom(error);
    }
   }
  };
 }
</script>
</body>
</html>
