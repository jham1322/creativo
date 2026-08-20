<?php

namespace App\Http\Controllers;

use App\Models\CommunityCategory;
use App\Models\CommunityReport;
use App\Models\CommunityThread;
use App\Models\User;
use App\Support\CommunityImageService;
use App\Support\CommunityNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommunityThreadController extends Controller
{
    public function create(Request $request): View
    {
        $isAdmin = $this->isAdmin($request);

        return view('community.threads.create', [
            'categories' => CommunityCategory::query()
                ->where('is_active', true)
                ->when(! $isAdmin, fn ($query) => $query->where('admin_only_posting', false))
                ->orderBy('display_order')
                ->get(),
        ]);
    }

    public function store(
        Request $request,
        CommunityImageService $images,
        CommunityNotifier $notifier,
    ): RedirectResponse {
        $validated = $request->validate($this->rules());
        $category = CommunityCategory::query()->where('is_active', true)->findOrFail($validated['category_id']);

        abort_if($category->admin_only_posting && ! $this->isAdmin($request), 403);

        $thread = CommunityThread::query()->create([
            'category_id' => $category->id,
            ...$this->actor($request),
            'title' => trim($validated['title']),
            'slug' => $this->uniqueSlug($validated['title']),
            'body' => trim($validated['body']),
            'last_activity_at' => now(),
        ]);

        $images->store($thread, $request->file('images', []));
        $notifier->newThread($thread->load('category'));

        return redirect()
            ->route('community.threads.show', $thread)
            ->with('community_status', 'Your discussion is live.');
    }

    public function show(Request $request, CommunityThread $thread): View
    {
        $thread->load(['category', 'user', 'images', 'acceptedReply']);

        return view('community.threads.show', [
            'thread' => $thread,
            'replies' => $thread->replies()
                ->with(['user', 'images'])
                ->oldest()
                ->paginate(20)
                ->withQueryString(),
            'canEditThread' => $this->canEdit($request, $thread),
        ]);
    }

    public function edit(Request $request, CommunityThread $thread): View
    {
        abort_unless($this->canEdit($request, $thread), 403);

        return view('community.threads.edit', [
            'thread' => $thread->load('images'),
            'categories' => CommunityCategory::query()
                ->where('is_active', true)
                ->when(! $this->isAdmin($request), fn ($query) => $query->where('admin_only_posting', false))
                ->orderBy('display_order')
                ->get(),
        ]);
    }

    public function update(
        Request $request,
        CommunityThread $thread,
        CommunityImageService $images,
    ): RedirectResponse {
        abort_unless($this->canEdit($request, $thread), 403);

        $validated = $request->validate($this->rules($thread));
        $category = CommunityCategory::query()->where('is_active', true)->findOrFail($validated['category_id']);
        abort_if($category->admin_only_posting && ! $this->isAdmin($request), 403);

        $thread->update([
            'category_id' => $category->id,
            'title' => trim($validated['title']),
            'body' => trim($validated['body']),
        ]);

        $this->removeRequestedImages($request, $thread, $images);
        $images->store($thread, $request->file('images', []));

        return redirect()
            ->route('community.threads.show', $thread)
            ->with('community_status', 'Discussion updated.');
    }

    public function destroy(Request $request, CommunityThread $thread): RedirectResponse
    {
        abort_unless($this->canEdit($request, $thread), 403);
        $thread->delete();

        return redirect()
            ->route('community.index')
            ->with('community_status', 'Discussion removed.');
    }

    public function solve(Request $request, CommunityThread $thread): RedirectResponse
    {
        abort_unless($this->canEdit($request, $thread), 403);

        $validated = $request->validate([
            'reply_id' => [
                'nullable',
                Rule::exists('community_replies', 'id')->where('thread_id', $thread->id),
            ],
        ]);

        $thread->update(['accepted_reply_id' => $validated['reply_id'] ?? null]);

        return back()->with(
            'community_status',
            $thread->accepted_reply_id ? 'Reply marked as the solution.' : 'Solution mark removed.',
        );
    }

    public function report(
        Request $request,
        CommunityThread $thread,
        CommunityNotifier $notifier,
    ): RedirectResponse {
        $report = $this->createReport($request, $thread);
        $notifier->newReport($report);

        return back()->with('community_status', 'Thanks. Your report was sent to the mentor for review.');
    }

    private function rules(?CommunityThread $thread = null): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:community_categories,id'],
            'title' => ['required', 'string', 'min:8', 'max:160'],
            'body' => ['required', 'string', 'min:20', 'max:30000'],
            'images' => ['nullable', 'array', 'max:3'],
            'images.*' => [
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                'dimensions:max_width=5000,max_height=5000',
            ],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ];
    }

    private function createReport(Request $request, CommunityThread $thread): CommunityReport
    {
        abort_if($this->isAdmin($request), 403);

        $validated = $request->validate([
            'reason' => ['required', Rule::in(['spam', 'harassment', 'unsafe', 'off_topic', 'other'])],
            'explanation' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        return $thread->reports()->firstOrCreate(
            ['reporter_id' => $user->id],
            [...$validated, 'status' => 'open'],
        );
    }

    private function canEdit(Request $request, CommunityThread $thread): bool
    {
        return $this->isAdmin($request) || (Auth::check() && $thread->user_id === Auth::id());
    }

    private function isAdmin(Request $request): bool
    {
        return (bool) $request->session()->get('admin_authenticated', false);
    }

    private function actor(Request $request): array
    {
        if ($this->isAdmin($request)) {
            return [
                'user_id' => null,
                'author_name' => 'CreativeQuad Mentor',
                'is_admin' => true,
            ];
        }

        /** @var User $user */
        $user = Auth::user();

        return [
            'user_id' => $user->id,
            'author_name' => $user->username ?: $user->first_name ?: $user->name,
            'is_admin' => false,
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 120, '');
        $slug = $base;

        while (CommunityThread::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(6));
        }

        return $slug;
    }

    private function removeRequestedImages(
        Request $request,
        CommunityThread $thread,
        CommunityImageService $images,
    ): void {
        $ids = collect($request->input('remove_images', []))->map(fn ($id) => (int) $id);

        $thread->images()
            ->whereIn('id', $ids)
            ->get()
            ->each(fn ($image) => $images->delete($image));
    }
}
