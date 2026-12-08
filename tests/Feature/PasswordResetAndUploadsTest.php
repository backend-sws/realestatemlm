<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\KycStatus;
use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\Project;
use App\Models\SalePayment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PasswordResetAndUploadsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_and_complete_self_password_reset(): void
    {
        $this->seed(DatabaseSeeder::class);
        Notification::fake();

        $customer = User::query()->where('email', 'customer@realestatemlm.test')->firstOrFail();

        $this->get('/login')->assertOk()->assertSee('Forgot Password?');
        $this->get('/forgot-password')->assertOk()->assertSee('Send Password Reset Link');

        $this->post('/forgot-password', [
            'email' => $customer->email,
        ])->assertSessionHas('toast.type', 'success');

        $capturedToken = null;
        Notification::assertSentTo(
            $customer,
            ResetPassword::class,
            function (ResetPassword $notification) use (&$capturedToken): bool {
                $capturedToken = $notification->token;

                return true;
            }
        );

        $this->assertNotNull($capturedToken);

        $this->get("/reset-password/{$capturedToken}?email={$customer->email}")
            ->assertOk()
            ->assertSee('Create New Password');

        $this->post('/reset-password', [
            'token' => $capturedToken,
            'email' => $customer->email,
            'password' => 'NewSecret1234',
            'password_confirmation' => 'NewSecret1234',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'USER_PASSWORD_RESET',
            'entity_id' => $customer->id,
        ]);

        // Verify login works with the newly reset password
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'NewSecret1234',
        ])->assertRedirect(route('customer.dashboard'));
    }

    public function test_associate_self_kyc_upload_and_document_access_controls(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('user_id', $assocUser->id)->firstOrFail();
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();

        $this->actingAs($assocUser)->get('/associate/dashboard?tab=kyc')
            ->assertOk()
            ->assertSee('Submit / Update KYC');

        $panFile = UploadedFile::fake()->create('pan_card.pdf', 120, 'application/pdf');
        $bankFile = UploadedFile::fake()->image('cancelled_cheque.jpg');

        $this->actingAs($assocUser)->post('/associate/kyc', [
            'pan_number' => 'ABCDE1234F',
            'bank_account_number' => '112233445566',
            'ifsc_code' => 'SBIN0001234',
            'bank_name' => 'State Bank of India',
            'pan_document' => $panFile,
            'bank_proof' => $bankFile,
        ])->assertRedirect(route('associate.dashboard', ['tab' => 'kyc']));

        $freshAssoc = $associate->fresh();
        $this->assertSame(KycStatus::Pending, $freshAssoc->kyc_status);
        $this->assertNotNull($freshAssoc->pan_document_path);
        $this->assertNotNull($freshAssoc->bank_proof_path);
        Storage::disk('local')->assertExists($freshAssoc->pan_document_path);
        Storage::disk('local')->assertExists($freshAssoc->bank_proof_path);

        // Owning Associate and Finance Admin can download KYC docs; Sales Admin gets 403
        $this->actingAs($assocUser)->get("/associates/{$associate->id}/kyc-documents/pan")->assertOk();
        $this->actingAs($financeAdmin)->get("/associates/{$associate->id}/kyc-documents/bank")->assertOk();
        $this->actingAs($salesAdmin)->get("/associates/{$associate->id}/kyc-documents/pan")->assertStatus(403);
    }

    public function test_project_brochure_payment_slip_and_registry_document_uploads_and_downloads(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $projectManager = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();
        $customer = User::query()->where('email', 'customer@realestatemlm.test')->firstOrFail();
        $otherBuyer = User::query()->create([
            'name' => 'Other Customer',
            'email' => 'otherbuyer@example.com',
            'mobile' => '9899911122',
            'role' => UserRole::Customer,
            'status' => 'ACTIVE',
            'password' => bcrypt('Password@123'),
        ]);
        $associate = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-DOC',
            'name' => 'Document Greens',
            'location' => 'East Sector',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        // 1. Project Brochure PDF upload & download
        $brochure = UploadedFile::fake()->create('brochure.pdf', 200, 'application/pdf');
        $this->actingAs($projectManager)->post("/admin/projects/{$project->id}/documents", [
            'title' => 'Master Brochure 2026',
            'document' => $brochure,
        ])->assertRedirect(route('admin.projects.show', ['project' => $project->id, 'tab' => 'map']));

        $freshProject = $project->fresh();
        $this->assertCount(1, $freshProject->documents);
        Storage::disk('local')->assertExists($freshProject->documents[0]['path']);
        $this->get("/projects/{$project->id}/documents/0")->assertOk();

        // 2. Plot Booking -> Payment Slip upload -> Registry Paper upload
        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'D-101',
            'area' => 1200,
            'unit' => 'sq.ft',
            'base_price' => 1500000,
            'status' => PlotStatus::Available,
        ]);

        $lead = Lead::query()->create([
            'name' => $customer->name,
            'mobile' => $customer->mobile,
            'normalized_mobile' => $customer->mobile,
            'email' => $customer->email,
            'normalized_email' => $customer->email,
            'source' => 'DIRECT',
            'status' => 'CONVERTED',
            'consent_given' => true,
            'created_by' => $salesAdmin->id,
        ]);

        $this->actingAs($salesAdmin)->post('/admin/bookings', [
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'seller_associate_id' => $associate->id,
            'agreed_price' => 1500000,
            'token_amount' => 300000,
            'payment_mode' => 'BANK_TRANSFER',
        ])->assertRedirect(route('admin.bookings.index'));

        $booking = Booking::query()->where('plot_id', $plot->id)->firstOrFail();

        $slipFile = UploadedFile::fake()->image('utr_slip.png');
        $this->actingAs($salesAdmin)->post("/admin/bookings/{$booking->id}/payments", [
            'paid_amount' => 1200000,
            'payment_mode' => 'BANK_TRANSFER',
            'bank_reference' => 'UTR-SLIP-99',
            'payment_slip' => $slipFile,
        ])->assertRedirect(route('admin.bookings.index'));

        $payment = SalePayment::query()->where('booking_id', $booking->id)->where('bank_reference', 'UTR-SLIP-99')->firstOrFail();
        $this->assertNotNull($payment->payment_slip_path);
        Storage::disk('local')->assertExists($payment->payment_slip_path);

        $registryFile = UploadedFile::fake()->create('registry_deed.pdf', 350, 'application/pdf');
        $this->actingAs($salesAdmin)->patch("/admin/bookings/{$booking->id}/verify", [
            'registry_status' => 'VERIFIED',
            'verify_sale' => '1',
            'notes' => 'Signed sale deed uploaded',
            'registry_document' => $registryFile,
        ])->assertRedirect(route('admin.bookings.index'));

        $freshBooking = $booking->fresh();
        $this->assertNotNull($freshBooking->registry_document_path);
        Storage::disk('local')->assertExists($freshBooking->registry_document_path);

        // Owning customer sees & downloads their payment slip and registry deed; other customer gets 403
        $this->actingAs($customer)->get('/customer/dashboard?tab=bookings')
            ->assertOk()
            ->assertSee('Registry Paper');

        $this->actingAs($customer)->get("/payments/{$payment->id}/slip")->assertOk();
        $this->actingAs($customer)->get("/bookings/{$booking->id}/registry-document")->assertOk();

        $this->actingAs($otherBuyer)->get("/payments/{$payment->id}/slip")->assertStatus(403);
        $this->actingAs($otherBuyer)->get("/bookings/{$booking->id}/registry-document")->assertStatus(403);
    }
}
