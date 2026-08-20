<?php

namespace App\Http\Controllers;

use App\Mail\AdminOrderFailedNotification;
use App\Mail\AdminStudentAccessNotification;
use App\Mail\CoursePaymentConfirmed;
use App\Models\Order;
use App\Models\User;
use App\Support\GoHighLevelClient;
use App\Support\XenditCoursePricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class XenditWebhookController extends Controller
{
    public function invoice(Request $request): JsonResponse
    {
        $configuredToken = (string) config('services.xendit.webhook_token', '');
        $incomingToken = (string) $request->header('x-callback-token', '');

        if ($configuredToken !== '' && ! hash_equals($configuredToken, $incomingToken)) {
            return response()->json(['message' => 'Invalid callback token.'], 403);
        }

        $payload = $request->all();
        $status = strtoupper((string) ($payload['status'] ?? ''));
        $externalId = (string) ($payload['external_id'] ?? '');
        $email = $this->resolveEmail($payload);

        Log::info('Xendit invoice webhook received.', [
            'external_id' => $externalId,
            'status' => $status,
            'email' => $email,
        ]);

        if ($status !== 'PAID') {
            if ($externalId !== '' && in_array($status, ['EXPIRED', 'FAILED', 'VOIDED'], true)) {
                $this->notifyAdminOfFailedInvoice($payload, $externalId, $status);
            }

            return response()->json(['received' => true]);
        }

        if ($externalId === '') {
            return response()->json(['received' => true]);
        }

        $order = Cache::store('file')->get('xendit-order:'.$externalId, []);
        $orderModel = Order::query()
            ->where('xendit_reference', $externalId)
            ->latest()
            ->first();

        if (! $orderModel instanceof Order && isset($order['order_id'])) {
            $orderModel = Order::query()->find($order['order_id']);
        }

        if (! $orderModel instanceof Order) {
            Log::warning('Paid Xendit callback arrived before its local order was available.', [
                'external_id' => $externalId,
            ]);

            return response()->json(['message' => 'Local order is not ready.'], 503);
        }

        if ($orderModel->payment_method === 'OFFLINE_GCASH' || $orderModel->source === 'offline_gcash') {
            return response()->json(['received' => true, 'ignored' => 'offline_gcash']);
        }

        $verifiedInvoice = $this->fetchVerifiedPaidInvoice($externalId);

        if ($verifiedInvoice === null) {
            return response()->json(['message' => 'Paid invoice could not be verified.'], 503);
        }

        $verifiedAmount = (float) ($verifiedInvoice['paid_amount'] ?? $verifiedInvoice['amount'] ?? 0);

        if ($verifiedAmount <= 0 || abs($verifiedAmount - (float) $orderModel->amount) > 0.01) {
            Log::warning('Verified Xendit invoice amount did not match the local order.', [
                'external_id' => $externalId,
                'order_id' => $orderModel->id,
            ]);

            return response()->json(['message' => 'Invoice amount mismatch.'], 409);
        }

        $user = User::query()
            ->where(function ($query) use ($externalId, $orderModel): void {
                $query->where('xendit_reference', $externalId);

                if ($orderModel->user_id !== null) {
                    $query->orWhere('id', $orderModel->user_id);
                }
            })
            ->first();

        $email = $this->resolveEmail($verifiedInvoice)
            ?? $email
            ?? (is_string($order['email'] ?? null) ? $order['email'] : null)
            ?? ($orderModel->email ?: null)
            ?? ($user?->email ?: null);

        if (! $user instanceof User && $email !== null) {
            $user = User::query()->where('email', $email)->first();
        }

        if (! $user instanceof User || $email === null) {
            Log::warning('Verified paid Xendit invoice could not be matched to a local student.', [
                'external_id' => $externalId,
                'order_id' => $orderModel->id,
            ]);

            return response()->json(['message' => 'Local student is not ready.'], 503);
        }

        $accessWasAlreadyGranted = $user->purchased_at !== null
            && in_array($orderModel->status, ['paid', 'approved'], true);

        DB::transaction(function () use ($externalId, $order, $orderModel, $payload, $user, $verifiedInvoice): void {
            $user->forceFill([
                'xendit_reference' => $externalId,
                'course_slug' => 'build-real-full-stack-web-apps-using-ai-and-codex',
                'purchased_at' => $user->purchased_at ?? now(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            $orderModel->forceFill([
                'user_id' => $user->id,
                'status' => $orderModel->status === 'approved' ? 'approved' : 'paid',
                'payment_method' => (string) ($order['payment_method'] ?? strtoupper((string) ($verifiedInvoice['payment_method'] ?? $payload['payment_method'] ?? data_get($verifiedInvoice, 'metadata.payment_method', data_get($payload, 'metadata.payment_method', $orderModel->payment_method ?? 'Xendit'))))),
                'paid_at' => $orderModel->paid_at ?? now(),
                'invoice_url' => $orderModel->invoice_url ?: (string) ($verifiedInvoice['invoice_url'] ?? ''),
            ])->save();
        });

        try {
            app(GoHighLevelClient::class)->syncStudentContact($user, $orderModel);
        } catch (\Throwable $exception) {
            Log::warning('GoHighLevel sync failed after paid course access was granted.', [
                'external_id' => $externalId,
                'message' => $exception->getMessage(),
            ]);
        }

        Cache::store('file')->put(
            'meta-purchase-track-ready:'.$externalId,
            true,
            now()->addDay(),
        );

        $this->cleanupResolvedPendingOrders($user, $externalId);

        $resolvedName = $user?->first_name
            ?: ($order['name'] ?? $this->resolveName($verifiedInvoice + $payload));

        $paymentMethod = (string) ($order['payment_method'] ?? strtoupper((string) ($verifiedInvoice['payment_method'] ?? $payload['payment_method'] ?? data_get($verifiedInvoice, 'metadata.payment_method', data_get($payload, 'metadata.payment_method', 'Xendit')))));
        $amount = number_format($verifiedAmount, 2);
        $mailCacheKey = 'xendit-course-paid-mail:'.$externalId;
        $emailSent = false;

        $shouldSendEmail = Cache::store('file')->add($mailCacheKey, true, now()->addDays(30));

        if (! $shouldSendEmail && ! $accessWasAlreadyGranted) {
            Cache::store('file')->forget($mailCacheKey);
            $shouldSendEmail = Cache::store('file')->add($mailCacheKey, true, now()->addDays(30));
        }

        if ($shouldSendEmail) {
            try {
                Mail::to($email)->send(new CoursePaymentConfirmed([
                    'name' => $resolvedName,
                    'email' => $email,
                    'amount' => $amount,
                    'reference' => $externalId,
                    'payment_method' => $paymentMethod,
                    'course_name' => 'Build Real Full-Stack Web Apps using AI and Codex',
                    'dashboard_url' => route('login'),
                ]));
                $emailSent = true;
            } catch (\Throwable $exception) {
                Cache::store('file')->forget($mailCacheKey);
                Log::warning('Paid course confirmation email could not be sent.', [
                    'external_id' => $externalId,
                    'message' => $exception->getMessage(),
                ]);

                return response()->json([
                    'message' => 'Access was granted, but confirmation email delivery should be retried.',
                    'access_granted' => true,
                ], 503);
            }
        }

        $this->notifyAdminsOfStudentAccess(
            name: $resolvedName,
            email: $email,
            amount: $amount,
            reference: $externalId,
            paymentMethod: $paymentMethod,
            dedupeKey: $externalId,
        );

        return response()->json([
            'received' => true,
            'access_granted' => true,
            'email_sent' => $emailSent,
            'duplicate' => ! $emailSent,
        ]);
    }

    private function fetchVerifiedPaidInvoice(string $externalId): ?array
    {
        $secretKey = (string) config('services.xendit.secret_key');

        if ($secretKey === '') {
            Log::error('Xendit paid callback could not be verified because the secret key is missing.');

            return null;
        }

        try {
            $response = Http::withBasicAuth($secretKey, '')
                ->acceptJson()
                ->timeout(15)
                ->get(rtrim((string) config('services.xendit.base_url', 'https://api.xendit.co'), '/').'/v2/invoices', [
                    'external_id' => $externalId,
                ]);
        } catch (\Throwable $exception) {
            Log::warning('Xendit paid callback verification request failed.', [
                'external_id' => $externalId,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if ($response->failed()) {
            Log::warning('Xendit paid callback verification returned an error.', [
                'external_id' => $externalId,
                'status' => $response->status(),
            ]);

            return null;
        }

        $invoice = collect($response->json())->firstWhere('external_id', $externalId);

        if (! is_array($invoice) || strtoupper((string) ($invoice['status'] ?? '')) !== 'PAID') {
            return null;
        }

        return $invoice;
    }

    private function notifyAdminsOfStudentAccess(
        string $name,
        string $email,
        string $amount,
        string $reference,
        string $paymentMethod,
        string $dedupeKey,
    ): void {
        $adminEmails = collect(config('admin.emails', []))
            ->filter(fn ($adminEmail) => is_string($adminEmail) && $adminEmail !== '')
            ->values();

        if ($adminEmails->isEmpty()) {
            return;
        }

        $cacheKey = 'admin-student-access-mail:'.$dedupeKey;

        if (! Cache::store('file')->add($cacheKey, true, now()->addDays(30))) {
            return;
        }

        try {
            Mail::to($adminEmails->all())->send(new AdminStudentAccessNotification([
                'name' => $name,
                'email' => $email,
                'amount' => $amount,
                'reference' => $reference,
                'payment_method' => $paymentMethod,
                'admin_url' => route('admin.login'),
            ]));
        } catch (\Throwable $exception) {
            Log::warning('Admin student access notification could not be sent.', [
                'email' => $email,
                'reference' => $reference,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function notifyAdminOfFailedInvoice(array $payload, string $externalId, string $status): void
    {
        $order = Order::query()
            ->where('xendit_reference', $externalId)
            ->latest()
            ->first();

        $cachedOrder = Cache::store('file')->get('xendit-order:'.$externalId, []);
        $email = $this->resolveEmail($payload) ?: (string) ($cachedOrder['email'] ?? $order?->email ?? '');
        $name = (string) ($cachedOrder['name'] ?? $order?->display_name ?? $this->resolveName($payload));
        $paymentMethod = (string) ($cachedOrder['payment_method'] ?? $order?->payment_method ?? data_get($payload, 'metadata.payment_method', 'Xendit'));
        $amount = (float) ($payload['amount'] ?? $order?->amount ?? XenditCoursePricing::paymentPrice());
        $invoiceUrl = (string) ($payload['invoice_url'] ?? $order?->invoice_url ?? '');

        if ($order instanceof Order) {
            $order->forceFill([
                'notes' => trim(($order->notes ? $order->notes.' ' : '').'Xendit reported invoice status: '.$status.'.'),
                'invoice_url' => $order->invoice_url ?: $invoiceUrl,
            ])->save();

            app(GoHighLevelClient::class)->syncFailedOrderContact($order);
        }

        $cacheKey = 'admin-order-failed-mail:'.$externalId.':'.$status;

        if (! Cache::store('file')->add($cacheKey, true, now()->addDays(14))) {
            return;
        }

        try {
            Mail::to('jham1322@gmail.com')->send(new AdminOrderFailedNotification([
                'name' => trim($name) !== '' ? trim($name) : 'Unknown student',
                'email' => $email !== '' ? $email : 'No email captured',
                'amount' => number_format($amount, 2),
                'reference' => $externalId,
                'payment_method' => strtoupper($paymentMethod),
                'reason' => 'Xendit invoice '.strtolower($status),
                'invoice_url' => $invoiceUrl,
                'admin_url' => route('admin.login'),
            ]));
        } catch (\Throwable $exception) {
            Log::warning('Admin failed invoice notification could not be sent.', [
                'external_id' => $externalId,
                'status' => $status,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function resolveEmail(array $payload): ?string
    {
        $candidates = [
            $payload['payer_email'] ?? null,
            $payload['customer']['email'] ?? null,
            $payload['customer_email'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return $candidate;
            }
        }

        return null;
    }

    private function resolveName(array $payload): string
    {
        $given = trim((string) ($payload['customer']['given_names'] ?? ''));
        $surname = trim((string) ($payload['customer']['surname'] ?? ''));
        $fullName = trim($given.' '.$surname);

        if ($fullName !== '') {
            return $fullName;
        }

        $email = $this->resolveEmail($payload);

        return $email !== null ? strtok($email, '@') : 'Student';
    }

    private function cleanupResolvedPendingOrders(User $user, string $keepReference): void
    {
        Order::query()
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->where('xendit_reference', '!=', $keepReference)
            ->update([
                'status' => 'deleted',
                'deleted_at' => now(),
                'notes' => 'Automatically cleaned up after payment was completed on another checkout.',
            ]);
    }

    private function cleanupResolvedPendingOrdersByEmail(string $email, string $keepReference): void
    {
        Order::query()
            ->where('email', $email)
            ->where('status', 'pending')
            ->where('xendit_reference', '!=', $keepReference)
            ->update([
                'status' => 'deleted',
                'deleted_at' => now(),
                'notes' => 'Automatically cleaned up after payment was completed on another checkout.',
            ]);
    }
}
