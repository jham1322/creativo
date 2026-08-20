<?php

namespace App\Http\Controllers;

use App\Models\CommunityCategory;
use App\Models\CommunityReply;
use App\Models\CommunityReport;
use App\Models\CommunityThread;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCommunityController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $threadQuery = CommunityThread::withTrashed()
            ->with(['category', 'user'])
            ->withCount('replies');

        if ($request->filled('q')) {
            $search = trim($request->string('q')->value());
            $threadQuery->where(function ($query) use ($search): void {
                $query
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('body', 'like', '%'.$search.'%')
                    ->orWhere('author_name', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('category')) {
            $threadQuery->where('category_id', $request->integer('category'));
        }

        match ($request->string('thread_status')->value()) {
            'open' => $threadQuery->where('is_locked', false)->whereNull('deleted_at'),
            'locked' => $threadQuery->where('is_locked', true)->whereNull('deleted_at'),
            'solved' => $threadQuery->whereNotNull('accepted_reply_id')->whereNull('deleted_at'),
            'hidden' => $threadQuery->onlyTrashed(),
            default => null,
        };

        $reportQuery = CommunityReport::query()
            ->with(['reporter', 'reportable'])
            ->latest();

        if ($request->filled('status')) {
            $reportQuery->where('status', $request->string('status')->value());
        } else {
            $reportQuery->where('status', 'open');
        }

        return view('admin.community', [
            'adminEmail' => (string) $request->session()->get('admin_email'),
            'categories' => CommunityCategory::query()->withCount('threads')->orderBy('display_order')->get(),
            'threads' => $threadQuery->latest('last_activity_at')->paginate(18, ['*'], 'threads_page')->withQueryString(),
            'reports' => $reportQuery->paginate(12, ['*'], 'reports_page')->withQueryString(),
            'metrics' => [
                'threads' => CommunityThread::query()->count(),
                'replies' => CommunityReply::query()->count(),
                'unanswered' => CommunityThread::query()->whereNull('accepted_reply_id')->has('replies', '=', 0)->count(),
                'reports' => CommunityReport::query()->where('status', 'open')->count(),
            ],
        ]);
    }

    public function moderateThread(Request $request, int $thread): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $communityThread = CommunityThread::withTrashed()->findOrFail($thread);
        $validated = $request->validate([
            'action' => ['required', Rule::in(['toggle_pin', 'toggle_lock', 'move'])],
            'category_id' => ['nullable', 'integer', 'exists:community_categories,id'],
        ]);

        match ($validated['action']) {
            'toggle_pin' => $communityThread->forceFill(['is_pinned' => ! $communityThread->is_pinned])->save(),
            'toggle_lock' => $communityThread->forceFill(['is_locked' => ! $communityThread->is_locked])->save(),
            'move' => $communityThread->forceFill([
                'category_id' => CommunityCategory::query()->findOrFail($validated['category_id'])->id,
            ])->save(),
        };

        return back()->with('admin_status', 'Community discussion updated.');
    }

    public function destroyThread(Request $request, int $thread): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        CommunityThread::query()->findOrFail($thread)->delete();

        return back()->with('admin_status', 'Discussion hidden from the community.');
    }

    public function restoreThread(Request $request, int $thread): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        CommunityThread::onlyTrashed()->findOrFail($thread)->restore();

        return back()->with('admin_status', 'Discussion restored.');
    }

    public function updateReport(Request $request, CommunityReport $report): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['resolved', 'dismissed'])],
        ]);

        $report->update([
            'status' => $validated['status'],
            'resolved_by' => (string) $request->session()->get('admin_email'),
            'resolved_at' => now(),
        ]);

        return back()->with('admin_status', 'Report marked '.$validated['status'].'.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $validated = $request->validate($this->categoryRules());
        $slug = Str::slug($validated['name']);

        if (CommunityCategory::query()->where('slug', $slug)->exists()) {
            return back()->withErrors(['category' => 'A category with that name already exists.']);
        }

        CommunityCategory::query()->create([
            ...$validated,
            'slug' => $slug,
            'is_active' => $request->boolean('is_active'),
            'admin_only_posting' => $request->boolean('admin_only_posting'),
        ]);

        return back()->with('admin_status', 'Community category created.');
    }

    public function updateCategory(Request $request, CommunityCategory $category): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        $validated = $request->validate($this->categoryRules());
        $category->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
            'admin_only_posting' => $request->boolean('admin_only_posting'),
        ]);

        return back()->with('admin_status', 'Category updated.');
    }

    public function destroyCategory(Request $request, CommunityCategory $category): RedirectResponse
    {
        if ($redirect = $this->ensureAdmin($request)) {
            return $redirect;
        }

        if ($category->threads()->withTrashed()->exists()) {
            return back()->withErrors(['category' => 'Move or remove this category’s discussions before deleting it.']);
        }

        $category->delete();

        return back()->with('admin_status', 'Category removed.');
    }

    private function categoryRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:500'],
            'display_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'admin_only_posting' => ['nullable', 'boolean'],
        ];
    }

    private function ensureAdmin(Request $request): ?RedirectResponse
    {
        if (! (bool) $request->session()->get('admin_authenticated', false)) {
            return redirect()
                ->route('admin.login')
                ->withErrors(['login' => 'Please log in with your admin account first.']);
        }

        return null;
    }
}
