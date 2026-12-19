<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Page;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PageAdminController extends Controller
{
    public function index()
    {
        $pages = Page::all()->keyBy('key');

        return Inertia::render('Pages/Index', ['pages' => collect(Page::KEYS)->map(fn ($k) => [
            'key' => $k, 'title' => $pages[$k]->title ?? $k, 'filled' => filled(trim($pages[$k]->body ?? '')), 'editUrl' => route('admin.pages.edit', $k),
            'viewUrl' => route('admin.pages.show', $k),
        ])->all()]);
    }

    public function edit(string $key)
    {
        $p = Page::where('key', $key)->first();

        return Inertia::render('Pages/Edit', ['pageKey' => $key, 'page' => ['title' => $p->title ?? '', 'body' => $p->body ?? ''], 'indexUrl' => route('admin.pages.index'), 'saveUrl' => route('admin.pages.update', $key),
            'editUrl' => route('admin.pages.edit', $key), 'shopUrl' => $key === 'contact' ? route('store.contact') : route('store.page', $key)]);
    }

    public function show(string $key)
    {
        return $this->edit($key)->with('readonly', true);
    }

    public function update(Request $request, string $key)
    {
        $d = $request->validate(['title' => ['required', 'string', 'max:120'], 'body' => ['required', 'string', 'max:20000']]);
        $page = Page::firstOrNew(['key' => $key]);
        $old = $page->only(['title', 'body']);
        $page->fill($d)->save();
        AuditLog::record('page.updated', $page, $old, ['title' => $d['title']]); // body can be long; the title and who/when are enough

        return back()->with('success', __('admin.pages.saved'));
    }
}
