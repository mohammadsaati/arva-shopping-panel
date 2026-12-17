@php
    $isOwner = request()->is('owner*');
    $isVendor = request()->is('vendor*');
    $dashboardRoute = $isVendor ? 'vendor.dashboard.index' : ($isOwner ? 'owner.dashboard.index' : 'admin.dashboard.index');
    $dashboardUrl = \Illuminate\Support\Facades\Route::has($dashboardRoute) ? route($dashboardRoute) : url('/admin');
    $title = config('theme.title', config('app.name', 'فروشگاه کلوهی'));
@endphp

<header class="panel-mobile-header flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 lg:hidden" id="header">
    <div>
        <a class="text-sm font-bold text-slate-900" href="{{ $dashboardUrl }}">{{ $title }}</a>
        <p class="mt-0.5 text-xs text-slate-500">{{ $isVendor ? 'پنل فروشنده' : ($isOwner ? 'پنل مدیریت سالن' : 'پنل مدیریت') }}</p>
    </div>
    <button type="button" class="rounded-xl border border-slate-200 p-2 text-slate-700" data-admin-sidebar-toggle aria-expanded="false" aria-controls="sidebar" aria-label="باز کردن منو">
        <i class="ki-filled ki-menu text-lg" aria-hidden="true"></i>
    </button>
</header>
<div class="panel-sidebar-backdrop lg:hidden" data-admin-sidebar-backdrop hidden></div>
