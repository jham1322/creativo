<?php

namespace Tests\Feature;

use App\Mail\CommunityActivityMail;
use App\Models\CommunityCategory;
use App\Models\CommunityImage;
use App\Models\CommunityReply;
use App\Models\CommunityReport;
use App\Models\CommunityThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    private CommunityCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = CommunityCategory::query()->create([
            'name' => 'Help & Questions',
            'slug' => 'help-and-questions',
            'description' => 'Get help with your build.',
            'display_order' => 1,
            'is_active' => true,
            'admin_only_posting' => false,
        ]);
    }

    public function test_guests_are_sent_to_login_and_paid_students_can_browse(): void
    {
        $this->get('/community')->assertRedirect('/login');

        $paid = $this->paidUser();
        $this->actingAs($paid)->get('/community')->assertOk()->assertSee('Build in public');
    }

    public function test_unpaid_accounts_cannot_open_the_community(): void
    {
        $unpaid = User::factory()->create(['purchased_at' => null]);

        $this->actingAs($unpaid)
            ->get('/community')
            ->assertRedirect(route('lms.dashboard'));
    }

    public function test_paid_students_can_create_threads_with_protected_images_and_admin_is_alerted(): void
    {
        Storage::fake('local');
        Mail::fake();
        config(['admin.emails' => ['mentor@example.com']]);
        $student = $this->paidUser();

        $response = $this->actingAs($student)->post(route('community.threads.store'), [
            'category_id' => $this->category->id,
            'title' => 'Laravel deploy gives me a 500 error',
            'body' => 'I expected the homepage to load, but the server returns a 500 error after deployment.',
            'images' => [UploadedFile::fake()->image('error.png', 900, 600)],
        ]);

        $thread = CommunityThread::query()->firstOrFail();
        $response->assertRedirect(route('community.threads.show', $thread));
        $this->assertDatabaseHas('community_images', ['imageable_id' => $thread->id]);
        Storage::disk('local')->assertExists(CommunityImage::query()->firstOrFail()->path);
        Mail::assertSent(CommunityActivityMail::class, 1);
    }

    public function test_announcement_category_is_reserved_for_admins(): void
    {
        $announcement = CommunityCategory::query()->create([
            'name' => 'Announcements',
            'slug' => 'announcements',
            'description' => 'Official updates.',
            'display_order' => 0,
            'is_active' => true,
            'admin_only_posting' => true,
        ]);

        $this->actingAs($this->paidUser())
            ->post(route('community.threads.store'), [
                'category_id' => $announcement->id,
                'title' => 'This should not be accepted',
                'body' => 'A student should not be able to create an announcement thread here.',
            ])
            ->assertForbidden();
    }

    public function test_students_can_reply_and_thread_author_can_accept_a_solution(): void
    {
        Mail::fake();
        $author = $this->paidUser(['email' => 'author@example.com']);
        $helper = $this->paidUser(['email' => 'helper@example.com']);
        $thread = $this->thread($author);

        $this->actingAs($helper)
            ->post(route('community.replies.store', $thread), [
                'body' => 'Run `php artisan optimize:clear` and verify your environment values.',
            ])
            ->assertRedirect();

        $reply = CommunityReply::query()->firstOrFail();
        $this->actingAs($author)
            ->patch(route('community.threads.solve', $thread), ['reply_id' => $reply->id])
            ->assertRedirect();

        $this->assertSame($reply->id, $thread->fresh()->accepted_reply_id);
        Mail::assertSent(CommunityActivityMail::class, 1);
    }

    public function test_locked_threads_reject_student_replies_but_allow_mentor_replies(): void
    {
        $thread = $this->thread($this->paidUser(), ['is_locked' => true]);

        $this->actingAs($this->paidUser())
            ->post(route('community.replies.store', $thread), ['body' => 'Student reply'])
            ->assertForbidden();

        $this->withSession([
            'admin_authenticated' => true,
            'admin_email' => 'mentor@example.com',
        ])->post(route('community.replies.store', $thread), ['body' => 'Mentor reply'])
            ->assertRedirect();

        $this->assertDatabaseHas('community_replies', [
            'thread_id' => $thread->id,
            'is_admin' => true,
        ]);
    }

    public function test_students_cannot_edit_someone_elses_content_and_raw_html_is_stripped(): void
    {
        $owner = $this->paidUser();
        $other = $this->paidUser();
        $thread = $this->thread($owner, [
            'body' => '<script>alert("xss")</script>'."\n\n".'A safe **formatted** question with enough detail.',
        ]);

        $this->actingAs($other)
            ->get(route('community.threads.edit', $thread))
            ->assertForbidden();

        $this->actingAs($other)
            ->get(route('community.threads.show', $thread))
            ->assertOk()
            ->assertDontSee('alert("xss")', false)
            ->assertSee('<strong>formatted</strong>', false);
    }

    public function test_students_can_report_content_and_admin_can_resolve_it(): void
    {
        Mail::fake();
        config(['admin.emails' => ['mentor@example.com']]);
        $thread = $this->thread($this->paidUser());
        $reporter = $this->paidUser();

        $this->actingAs($reporter)
            ->post(route('community.threads.report', $thread), [
                'reason' => 'unsafe',
                'explanation' => 'This contains credentials.',
            ])
            ->assertRedirect();

        $report = CommunityReport::query()->firstOrFail();
        $this->withSession([
            'admin_authenticated' => true,
            'admin_email' => 'mentor@example.com',
        ])->patch(route('admin.community.reports.update', $report), ['status' => 'resolved'])
            ->assertRedirect();

        $this->assertSame('resolved', $report->fresh()->status);
        Mail::assertSent(CommunityActivityMail::class, 1);
    }

    public function test_admin_session_can_access_moderation_and_post_as_mentor(): void
    {
        $session = [
            'admin_authenticated' => true,
            'admin_email' => 'mentor@example.com',
        ];

        $this->withSession($session)->get(route('admin.community.index'))->assertOk();
        $this->withSession($session)
            ->post(route('community.threads.store'), [
                'category_id' => $this->category->id,
                'title' => 'Mentor office hours this week',
                'body' => 'Post your questions here and I will answer them during office hours.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('community_threads', [
            'title' => 'Mentor office hours this week',
            'is_admin' => true,
        ]);
    }

    private function paidUser(array $attributes = []): User
    {
        return User::factory()->create([
            'purchased_at' => now(),
            'first_name' => 'Student',
            'username' => fake()->unique()->userName(),
            ...$attributes,
        ]);
    }

    private function thread(User $author, array $attributes = []): CommunityThread
    {
        return CommunityThread::query()->create([
            'category_id' => $this->category->id,
            'user_id' => $author->id,
            'author_name' => $author->username,
            'is_admin' => false,
            'title' => 'How do I fix my Laravel deployment?',
            'slug' => 'how-do-i-fix-my-laravel-deployment-'.fake()->unique()->numberBetween(1, 999999),
            'body' => 'I need help understanding this deployment problem and the exact next steps.',
            'last_activity_at' => now(),
            ...$attributes,
        ]);
    }
}
