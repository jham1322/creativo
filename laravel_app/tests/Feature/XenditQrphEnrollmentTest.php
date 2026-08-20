<?php

namespace Tests\Feature;

use App\Mail\CoursePaymentConfirmed;
use App\Models\Order;
use App\Models\User;
use App\Support\GoHighLevelClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class XenditQrphEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.xendit.secret_key', 'test-secret-key');
        config()->set('services.xendit.webhook_token', 'test-callback-token');
        config()->set('services.xendit.base_url', 'https://api.xendit.co');
        config()->set('admin.emails', []);

        $goHighLevel = Mockery::mock(GoHighLevelClient::class);
        $goHighLevel->shouldReceive('syncStudentContact')->zeroOrMoreTimes();
        $this->app->instance(GoHighLevelClient::class, $goHighLevel);
    }

    public function test_paid_qrph_callback_without_payer_email_grants_access_and_sends_login_email(): void
    {
        [$user, $order] = $this->createPendingOrder('QRPH');
        $this->fakePaidInvoice($order);
        Mail::fake();

        $response = $this->withHeader('x-callback-token', 'test-callback-token')
            ->postJson(route('webhooks.xendit.invoice'), [
                'external_id' => $order->xendit_reference,
                'status' => 'PAID',
                'paid_amount' => (float) $order->amount,
                'payment_method' => 'QRPH',
            ]);

        $response->assertOk()->assertJson([
            'received' => true,
            'access_granted' => true,
            'email_sent' => true,
        ]);

        $this->assertNotNull($user->fresh()->purchased_at);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);

        Mail::assertSent(CoursePaymentConfirmed::class, function (CoursePaymentConfirmed $mail) use ($user): bool {
            return $mail->hasTo($user->email)
                && $mail->mailData['dashboard_url'] === route('login');
        });
    }

    public function test_stale_email_dedupe_key_never_blocks_qrph_enrollment_or_confirmation(): void
    {
        [$user, $order] = $this->createPendingOrder('QRPH');
        $this->fakePaidInvoice($order);
        Mail::fake();

        Cache::store('file')->put(
            'xendit-course-paid-mail:'.$order->xendit_reference,
            true,
            now()->addDay(),
        );

        $response = $this->withHeader('x-callback-token', 'test-callback-token')
            ->postJson(route('webhooks.xendit.invoice'), [
                'external_id' => $order->xendit_reference,
                'status' => 'PAID',
                'paid_amount' => (float) $order->amount,
            ]);

        $response->assertOk()->assertJson([
            'access_granted' => true,
            'email_sent' => true,
            'duplicate' => false,
        ]);

        $this->assertNotNull($user->fresh()->purchased_at);
        $this->assertSame('paid', $order->fresh()->status);
        Mail::assertSent(CoursePaymentConfirmed::class, 1);
    }

    public function test_offline_gcash_callback_remains_pending_and_manual(): void
    {
        [$user, $order] = $this->createPendingOrder('OFFLINE_GCASH', 'offline_gcash');
        Http::preventStrayRequests();
        Mail::fake();

        $response = $this->withHeader('x-callback-token', 'test-callback-token')
            ->postJson(route('webhooks.xendit.invoice'), [
                'external_id' => $order->xendit_reference,
                'status' => 'PAID',
                'paid_amount' => (float) $order->amount,
            ]);

        $response->assertOk()->assertJson([
            'received' => true,
            'ignored' => 'offline_gcash',
        ]);

        $this->assertNull($user->fresh()->purchased_at);
        $this->assertSame('pending', $order->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_dashboard_reconciles_a_paid_qrph_order_when_the_webhook_was_delayed(): void
    {
        [$user, $order] = $this->createPendingOrder('QRPH');
        $this->fakePaidInvoice($order);
        Mail::fake();

        $response = $this->actingAs($user)->get(route('lms.dashboard'));

        $response->assertOk();
        $this->assertNotNull($user->fresh()->purchased_at);
        $this->assertSame('paid', $order->fresh()->status);
        Mail::assertSent(CoursePaymentConfirmed::class, 1);
    }

    private function createPendingOrder(string $paymentMethod, string $source = 'xendit'): array
    {
        $reference = strtolower($paymentMethod).'-'.fake()->uuid();
        $email = fake()->unique()->safeEmail();

        $user = User::query()->create([
            'name' => 'QRPH Student',
            'first_name' => 'QRPH',
            'last_name' => 'Student',
            'username' => 'student_'.fake()->unique()->numerify('######'),
            'email' => $email,
            'password' => 'safe-test-password',
            'xendit_reference' => $reference,
            'course_slug' => 'build-real-full-stack-web-apps-using-ai-and-codex',
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'course_slug' => 'build-real-full-stack-web-apps-using-ai-and-codex',
            'course_name' => 'Build Real Full-Stack Web Apps using AI and Codex',
            'amount' => 599.00,
            'currency' => 'PHP',
            'status' => 'pending',
            'payment_method' => $paymentMethod,
            'xendit_reference' => $reference,
            'invoice_url' => $source === 'xendit' ? 'https://checkout.xendit.co/test' : null,
            'first_name' => 'QRPH',
            'last_name' => 'Student',
            'email' => $email,
            'username' => $user->username,
            'source' => $source,
        ]);

        Cache::store('file')->forget('xendit-course-paid-mail:'.$reference);
        Cache::store('file')->put('xendit-order:'.$reference, [
            'order_id' => $order->id,
            'user_id' => $user->id,
            'name' => 'QRPH Student',
            'email' => $email,
            'username' => $user->username,
            'payment_method' => $paymentMethod,
        ], now()->addDay());

        return [$user, $order];
    }

    private function fakePaidInvoice(Order $order): void
    {
        Http::fake([
            'https://api.xendit.co/v2/invoices*' => Http::response([[
                'external_id' => $order->xendit_reference,
                'status' => 'PAID',
                'amount' => (float) $order->amount,
                'paid_amount' => (float) $order->amount,
                'payment_method' => 'QRPH',
                'invoice_url' => $order->invoice_url,
            ]], 200),
        ]);
    }
}
