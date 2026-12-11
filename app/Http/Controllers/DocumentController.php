<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Project;
use App\Models\SalePayment;
use App\Models\User;
use App\Traits\NormalizesContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    use NormalizesContact;

    public function kycDocument(Request $request, Associate $associate, string $type): StreamedResponse
    {
        $viewer = $request->user();
        $isOwner = $viewer->id === $associate->user_id;
        $canViewAssociateDocs = $viewer->canAccessAdminPanel() && $viewer->canAccess('module.associates');

        if (! $isOwner && ! $canViewAssociateDocs) {
            throw new UnauthorizedActionException('You do not have permission to access another member\'s KYC documents.');
        }

        $path = match ($type) {
            'pan' => $associate->pan_document_path,
            'bank' => $associate->bank_proof_path,
            'aadhar' => $associate->aadhar_document_path,
            default => null,
        };

        abort_if(empty($path) || ! Storage::disk('local')->exists($path), 404, 'KYC document not uploaded.');

        AuditLog::query()->create([
            'actor_id' => $viewer->id,
            'action' => 'ASSOCIATE_KYC_DOC_VIEWED',
            'entity_type' => Associate::class,
            'entity_id' => $associate->id,
            'after_state' => ['document_type' => $type],
            'reason' => "KYC {$type} document accessed by {$viewer->email}",
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
        $filename = "{$associate->associate_code}_{$type}_document.{$ext}";

        return Storage::disk('local')->download($path, $filename);
    }

    public function projectDocument(Project $project, int $index): StreamedResponse
    {
        $docs = is_array($project->documents) ? $project->documents : [];
        $doc = $docs[$index] ?? null;

        abort_if(! is_array($doc) || empty($doc['path']) || ! Storage::disk('local')->exists((string) $doc['path']), 404, 'Project document not found.');

        $path = (string) $doc['path'];
        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
        $safeTitle = Str::slug((string) ($doc['title'] ?? 'document')) ?: 'document';

        return Storage::disk('local')->download($path, "{$project->project_code}_{$safeTitle}.{$ext}");
    }

    public function paymentSlip(Request $request, SalePayment $payment): StreamedResponse
    {
        $payment->loadMissing('booking.lead');
        $viewer = $request->user();

        if (! $this->canAccessBookingFiles($viewer, $payment->booking)) {
            throw new UnauthorizedActionException('You do not have permission to access this payment slip.');
        }

        $path = $payment->payment_slip_path;
        abort_if(empty($path) || ! Storage::disk('local')->exists($path), 404, 'Payment slip not uploaded.');

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
        $receipt = $payment->receipt_number ?: "PAYMENT-{$payment->id}";

        return Storage::disk('local')->download($path, "{$receipt}_slip.{$ext}");
    }

    public function registryDocument(Request $request, Booking $booking): StreamedResponse
    {
        $booking->loadMissing('lead');
        $viewer = $request->user();

        if (! $this->canAccessBookingFiles($viewer, $booking)) {
            throw new UnauthorizedActionException('You do not have permission to access this registry document.');
        }

        $path = $booking->registry_document_path;
        abort_if(empty($path) || ! Storage::disk('local')->exists($path), 404, 'Registry document not uploaded.');

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';

        return Storage::disk('local')->download($path, "{$booking->booking_number}_registry.{$ext}");
    }

    private function canAccessBookingFiles(User $viewer, ?Booking $booking): bool
    {
        if ($booking === null) {
            return false;
        }

        if ($viewer->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin, UserRole::FinanceAdmin, UserRole::Auditor)) {
            return true;
        }

        if ($viewer->role !== UserRole::Customer || ! $booking->lead instanceof Lead) {
            return false;
        }

        $mobile = $this->normalizeMobile((string) $viewer->mobile);
        $email = $this->normalizeEmail((string) $viewer->email);

        if ($mobile !== null && $booking->lead->normalized_mobile === $mobile) {
            return true;
        }

        return $email !== null && $booking->lead->normalized_email === $email;
    }

    public function profilePhoto(Request $request, User $user): BinaryFileResponse
    {
        $viewer = $request->user();
        abort_unless($viewer->id === $user->id || $viewer->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin, UserRole::FinanceAdmin, UserRole::Auditor), 403);

        $path = $user->profile_photo_path;
        abort_if(empty($path) || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
