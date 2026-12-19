<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\PublishChecklist;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ChecklistController extends Controller
{
    public function index(PublishChecklist $checklist)
    {
        return Inertia::render('Checklist', ['items' => collect($checklist->items(app(CurrentStore::class)->get()))->map(fn ($i) => $i + ['waiveUrl' => route('admin.checklist.waive', $i['key'])])->all()]);
    }

    public function waive(string $key)
    {
        return $this->toggle($key, true);
    }

    public function unwaive(string $key)
    {
        return $this->toggle($key, false);
    }

    private function toggle(string $key, bool $waive)
    {
        Validator::make(['key' => $key], ['key' => [Rule::in(PublishChecklist::KEYS)]])->validate();
        $s = app(CurrentStore::class)->get()->settings;
        $old = $s->checklist_waivers ?? [];
        $new = $waive ? array_values(array_unique([...$old, $key])) : array_values(array_diff($old, [$key]));
        $s->update(['checklist_waivers' => $new]);
        AuditLog::record($waive ? 'checklist.waived' : 'checklist.unwaived', $s, ['checklist_waivers' => $old], ['checklist_waivers' => $new]);

        return back()->with('success', __('admin.checklist.saved'));
    }
}
