<?php

namespace App\Http\Controllers;

use App\Models\CommunityReply;
use App\Models\CommunityThread;
use App\Models\User;
use App\Support\CommunityImageService;
use App\Support\CommunityNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommunityReplyController extends Controller
{
    public function store(
        Request $request,
        CommunityThread $thread,
        CommunityImageService $images,
        CommunityNotifier $notifier,
    ): RedirectResponse {
        abort_if($thread->is_locked && ! $this->isAdmin($request), 403);

        $validated = $request->validate($this->rules());
        $reply = $thread->replies()->create([
            ...$this->actor($request),
            'body' => trim($validated['body']),
        ]);

        $thread->update(['last_activity_at' => now()]);
        $images->store($reply, $request->file('images', []));
        $notifier->newReply($reply);

        return redirect()
            ->route('community.threads.show', $thread)
            ->withFragment('reply-'.$reply->id)
            ->with('community_status', 'Reply posted.');
    }

    public function edit(Request $request, CommunityReply $reply): View
    {
        abort_unless($this->canEdit($request, $reply), 403);

        return view('community.replies.edit', [
            'reply' => $reply->load(['images', 'thread']),
        ]);
    }

    public function update(
        Request $request,
        CommunityReply $reply,
        CommunityImageService $images,
    ): RedirectResponse {
        abort_unless($this->canEdit($request, $reply), 403);
        $validated = $request->validate($this->rules());

        $reply->update([
            'body' => trim($validated['body']),
            'edited_at' => now(),
        ]);

        $ids = collect($request->input('remove_images', []))->map(fn ($id) => (int) $id);
        $reply->images()->whereIn('id', $ids)->get()->each(fn ($image) => $images->delete($image));
        $images->store($reply, $request->file('images', []));

        return redirect()
            ->route('community.threads.show', $reply->thread)
            ->withFragment('reply-'.$reply->id)
            ->with('community_status', 'Reply updated.');
    }

    public function destroy(Request $request, CommunityReply $reply): RedirectResponse
    {
        abort_unless($this->canEdit($request, $reply), 403);
        $thread = $reply->thread;

        if ($thread->accepted_reply_id === $reply->id) {
            $thread->update(['accepted_reply_id' => null]);
        }

        $reply->delete();
        $thread->update(['last_activity_at' => $thread->replies()->max('created_at') ?: $thread->created_at]);

        return redirect()
            ->route('community.threads.show', $thread)
            ->with('community_status', 'Reply removed.');
    }

    public function report(
        Request $request,
        CommunityReply $reply,
        CommunityNotifier $notifier,
    ): RedirectResponse {
        abort_if($this->isAdmin($request), 403);

        $validated = $request->validate([
            'reason' => ['required', Rule::in(['spam', 'harassment', 'unsafe', 'off_topic', 'other'])],
            'explanation' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $report = $reply->reports()->firstOrCreate(
            ['reporter_id' => $user->id],
            [...$validated, 'status' => 'open'],
        );

        $notifier->newReport($report);

        return back()->with('community_status', 'Thanks. Your report was sent to the mentor for review.');
    }

    private function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:20000'],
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

    private function canEdit(Request $request, CommunityReply $reply): bool
    {
        return $this->isAdmin($request) || (Auth::check() && $reply->user_id === Auth::id());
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
}
