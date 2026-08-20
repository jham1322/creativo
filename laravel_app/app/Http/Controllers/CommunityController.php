<?php

namespace App\Http\Controllers;

use App\Models\CommunityCategory;
use App\Models\CommunityImage;
use App\Models\CommunityReply;
use App\Models\CommunityThread;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommunityController extends Controller
{
    public function index(Request $request, ?CommunityCategory $selectedCategory = null): View
    {
        $query = CommunityThread::query()
            ->with(['category', 'user'])
            ->withCount('replies');

        if ($selectedCategory) {
            abort_unless($selectedCategory->is_active, 404);
            $query->where('category_id', $selectedCategory->id);
        }

        $search = trim($request->string('q')->value());

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('body', 'like', '%'.$search.'%');
            });
        }

        match ($request->string('filter')->value()) {
            'unanswered' => $query->whereNull('accepted_reply_id')->has('replies', '=', 0),
            'solved' => $query->whereNotNull('accepted_reply_id'),
            default => null,
        };

        $threads = $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('last_activity_at')
            ->paginate(14)
            ->withQueryString();

        $topContributors = User::query()
            ->whereNotNull('purchased_at')
            ->has('communityReplies')
            ->withCount('communityReplies')
            ->orderByDesc('community_replies_count')
            ->limit(5)
            ->get();

        return view('community.index', [
            'threads' => $threads,
            'selectedCategory' => $selectedCategory,
            'topContributors' => $topContributors,
            'search' => $search,
            'filter' => $request->string('filter')->value(),
            'communityStats' => [
                'threads' => CommunityThread::query()->count(),
                'replies' => CommunityReply::query()->count(),
                'solved' => CommunityThread::query()->whereNotNull('accepted_reply_id')->count(),
            ],
        ]);
    }

    public function category(Request $request, CommunityCategory $category): View
    {
        return $this->index($request, $category);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        abort_if((bool) $request->session()->get('admin_authenticated', false), 403);

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill([
            'community_email_notifications' => $request->boolean('community_email_notifications'),
        ])->save();

        return back()->with('community_status', 'Your community email preference was saved.');
    }

    public function image(CommunityImage $image): StreamedResponse
    {
        abort_unless(Storage::disk($image->disk)->exists($image->path), 404);

        return Storage::disk($image->disk)->response(
            $image->path,
            $image->original_name,
            [
                'Content-Type' => $image->mime_type,
                'Cache-Control' => 'private, max-age=86400',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
