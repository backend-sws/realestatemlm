<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\KycStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\RankSlab;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssociateOnboardingAndKycProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_onboards_full_associate_and_verifies_kyc_with_tree_line(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        // 1. Admin creates Associate with full extended profile & nominee fields
        $this->actingAs($superAdmin)->post(route('admin.associates.store'), [
            'sponsor_code' => 'SPON-ROOT',
            'name' => 'Indrajit Kumar',
            'mobile' => '9876501234',
            'email' => 'indrajit@example.com',
            'father_husband_name' => 'Mahesh Prasad',
            'gender' => 'Male',
            'address' => 'Station Road',
            'country' => 'India',
            'state' => 'Bihar',
            'district' => 'Nalanda',
            'city' => 'Bihar Sharif',
            'landmark' => 'Near Bus Stand',
            'pincode' => '803101',
            'date_of_birth' => '1992-05-10',
            'pan_number' => 'BXHPK3743H',
            'aadhar_number' => '123456789012',
            'nominee_name' => 'Sunita Devi',
            'nominee_relation' => 'Spouse',
            'password' => 'Secret1234',
        ])->assertRedirect(route('admin.associates.index'));

        $associateUser = User::query()->where('email', 'indrajit@example.com')->firstOrFail();
        $associate = Associate::query()->where('user_id', $associateUser->id)->firstOrFail();
        $this->assertSame('Mahesh Prasad', $associate->father_husband_name);
        $this->assertSame('Sunita Devi', $associate->nominee_name);
        $this->assertSame('Nalanda', $associate->district);

        // 2. Associate submits bank details & KYC documents
        $this->actingAs($associateUser)->post(route('associate.kyc.submit'), [
            'account_holder_name' => 'Indrajit Kumar',
            'bank_account_number' => '23760200000071',
            'bank_name' => 'IOB',
            'branch_name' => 'Bihar Sharif',
            'ifsc_code' => 'IOBA0002376',
            'account_type' => 'Current',
            'pan_number' => 'BXHPK3743H',
            'pan_document' => UploadedFile::fake()->image('pan.jpg'),
            'aadhar_document' => UploadedFile::fake()->image('aadhar.jpg'),
            'bank_proof' => UploadedFile::fake()->image('cheque.jpg'),
        ])->assertRedirect(route('associate.dashboard', ['tab' => 'kyc']));

        $associate->refresh();
        $this->assertSame('Current', $associate->account_type);
        $this->assertNotNull($associate->pan_document_path);
        $this->assertNotNull($associate->aadhar_document_path);
        $this->assertNotNull($associate->bank_proof_path);

        // 3. Admin rejects KYC with reason, sees rejection reason on profile & tree line
        $this->actingAs($superAdmin)->put(route('admin.associates.kyc.update', $associate), [
            'kyc_status' => KycStatus::Rejected->value,
            'status' => 'ACTIVE',
            'reason' => 'Cheque image is blurred, please re-upload.',
        ])->assertRedirect(route('admin.associates.show', ['associate' => $associate->id]));

        $this->actingAs($superAdmin)->get(route('admin.associates.show', $associate))
            ->assertOk()
            ->assertSee('Mahesh Prasad')
            ->assertSee('Sunita Devi')
            ->assertSee('BXHPK3743H')
            ->assertSee('23760200000071')
            ->assertSee('Cheque image is blurred, please re-upload.')
            ->assertSee('Upline Sponsor Chain')
            ->assertSee('Downline Tree Line');

        // 4. Admin approves KYC
        $this->actingAs($superAdmin)->put(route('admin.associates.kyc.update', $associate), [
            'kyc_status' => KycStatus::Verified->value,
            'status' => 'ACTIVE',
            'reason' => 'All KYC & bank documents verified.',
        ])->assertRedirect(route('admin.associates.show', ['associate' => $associate->id]));

        $this->assertSame(KycStatus::Verified, $associate->fresh()->kyc_status);
        $this->assertNull($associate->fresh()->kyc_rejection_reason);

        // 5. Associate Management pages: Add Associate, KYC Report + Quick Decision, Downline, Business, Edit Rank
        $this->actingAs($superAdmin)->get(route('admin.associates.create'))->assertOk()->assertSee('Add Associate');
        $this->actingAs($superAdmin)->get(route('admin.associates.kyc-report', ['docs_only' => 1]))
            ->assertOk()
            ->assertSee($associate->associate_code)
            ->assertSee('PAN ↓')
            ->assertSee('Aadhaar ↓')
            ->assertSee('Bank ↓');

        $this->actingAs($superAdmin)->patch(route('admin.associates.kyc-decision', $associate), [
            'kyc_status' => 'REJECTED',
            'reason' => 'Re-check bank passbook photo.',
        ])->assertRedirect(route('admin.associates.kyc-report'));
        $this->assertSame('Re-check bank passbook photo.', $associate->fresh()->kyc_rejection_reason);

        $this->actingAs($superAdmin)->get(route('admin.associates.downline-report'))->assertOk()->assertSee('Downline Report');
        $this->actingAs($superAdmin)->get(route('admin.associates.login-report', ['associate_id' => $associate->associate_code]))
            ->assertOk()
            ->assertSee('Associate Login Report')
            ->assertSee('Search Criteria')
            ->assertSee($associate->associate_code);
        $this->actingAs($superAdmin)->get(route('admin.associates.direct-downline', ['associate_id' => $associate->sponsor_id]))
            ->assertOk()
            ->assertSee('Direct Downline Report')
            ->assertSee($associate->associate_code);
        $this->actingAs($superAdmin)->get(route('admin.associates.business-report'))->assertOk()->assertSee('Business Report');

        $slab = RankSlab::query()->firstOrFail();
        $this->actingAs($superAdmin)->get(route('admin.associates.edit-rank'))->assertOk();
        $this->actingAs($superAdmin)->put(route('admin.associates.edit-rank.update'), [
            'associate_id' => $associate->id,
            'rank_slab_id' => $slab->id,
            'reason' => 'Initial rank assignment',
        ])->assertRedirect(route('admin.associates.edit-rank', ['associate_id' => $associate->id]));
        $this->assertSame($slab->id, $associate->fresh()->rank_slab_id);

        // Associate can log in using their Associate ID
        auth()->logout();
        $this->post(route('login.submit'), [
            'email' => strtolower($associate->associate_code),
            'password' => 'Secret1234',
        ])->assertRedirect(route('associate.dashboard'));
        $this->assertAuthenticatedAs($associate->user);

        // Project Manager with sub.associates.add.create sees + Onboard Associate button
        $pm = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();
        $this->actingAs($superAdmin)->put(route('admin.roles-permissions.update'), [
            'role' => UserRole::ProjectManager->value,
            'permissions' => [
                'module.associates',
                'sub.associates.report',
                'sub.associates.add',
                'sub.associates.add.create',
            ],
        ])->assertRedirect();

        $this->actingAs($pm)->get(route('admin.associates.index'))
            ->assertOk()
            ->assertSee('+ Onboard Associate');
    }

    public function test_admin_can_create_associate_without_email_when_pan_and_district_provided(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->post(route('admin.associates.store'), [
            'sponsor_code' => 'SPON-ROOT',
            'name' => 'Ramesh Kumar',
            'mobile' => '9876509988',
            'email' => '',
            'state' => 'Bihar',
            'district' => 'Patna',
            'religion' => 'Hindu',
            'caste' => 'General',
            'pan_number' => 'ABCDE1234F',
            'password' => 'RE@123456',
        ])->assertRedirect(route('admin.associates.index'));

        $associate = Associate::query()
            ->whereHas('user', fn ($q) => $q->where('mobile', '9876509988'))
            ->firstOrFail();

        $this->assertSame('Bihar', $associate->state);
        $this->assertSame('Patna', $associate->district);
        $this->assertSame('Hindu', $associate->religion);
        $this->assertSame('General', $associate->caste);
        $this->assertStringEndsWith('@associate.local', $associate->user->email);

        auth()->logout();
        $this->post(route('login.submit'), [
            'email' => $associate->associate_code,
            'password' => 'RE@123456',
        ])->assertRedirect(route('associate.dashboard'));
        $this->assertAuthenticatedAs($associate->user);
    }

    public function test_admin_can_change_associate_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $this->actingAs($superAdmin)->put(route('admin.associates.password.update', $associate), [
            'password' => 'RE@998877',
            'password_confirmation' => 'RE@998877',
            'reason' => 'Associate forgot password',
        ])->assertRedirect(route('admin.associates.index'));

        auth()->logout();
        $this->post(route('login.submit'), [
            'email' => $associate->associate_code,
            'password' => 'RE@998877',
        ])->assertRedirect(route('associate.dashboard'));
        $this->assertAuthenticatedAs($associate->user);
    }

    public function test_admin_can_change_associate_sponsor_and_soft_delete_associate(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $rootAssoc = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();
        $companyAssoc = Associate::query()->where('associate_code', 'COMP-1000')->firstOrFail();

        $this->actingAs($superAdmin)->post(route('admin.associates.store'), [
            'sponsor_code' => 'RE-1001',
            'name' => 'Wrong Sponsor Member',
            'mobile' => '9876509999',
            'pan_number' => 'WXYZP1234K',
            'state' => 'Bihar',
            'district' => 'Patna',
            'password' => 'Password@123',
        ])->assertRedirect(route('admin.associates.index'));

        $memberUser = User::query()->where('mobile', '9876509999')->firstOrFail();
        $member = Associate::query()->where('user_id', $memberUser->id)->firstOrFail();
        $this->assertSame($rootAssoc->id, $member->sponsor_id);

        // 1. Admin edits sponsor from RE-1001 to COMP-1000
        $this->actingAs($superAdmin)->put(route('admin.associates.update', $member), [
            'name' => 'Wrong Sponsor Member',
            'mobile' => '9876509999',
            'status' => 'ACTIVE',
            'sponsor_id' => $companyAssoc->id,
            'reason' => 'Corrected wrong sponsor placement',
        ])->assertRedirect(route('admin.associates.index'));

        $this->assertSame($companyAssoc->id, $member->fresh()->sponsor_id);
        $this->assertDatabaseHas('associate_sponsor_histories', [
            'associate_id' => $member->id,
            'previous_sponsor_id' => $rootAssoc->id,
            'new_sponsor_id' => $companyAssoc->id,
        ]);

        // 2. Admin soft-deletes mistakenly added associate
        $this->actingAs($superAdmin)->delete(route('admin.associates.destroy', $member))
            ->assertRedirect(route('admin.associates.index'));

        $this->assertSoftDeleted('associates', ['id' => $member->id]);
        $this->assertSame('INACTIVE', $memberUser->fresh()->status);
    }

    public function test_admin_edit_associate_can_upload_pan_aadhar_and_bank_cheque_documents(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $panDoc = UploadedFile::fake()->image('pan-edit.jpg', 600, 400);
        $aadharDoc = UploadedFile::fake()->image('aadhar-edit.png', 600, 400);
        $chequeDoc = UploadedFile::fake()->image('cancelled-cheque.jpg', 600, 400);

        $this->actingAs($superAdmin)->put(route('admin.associates.update', $associate), [
            'name' => $associate->user->name,
            'mobile' => $associate->user->mobile,
            'status' => 'ACTIVE',
            'pan_number' => 'ABCDE1234F',
            'aadhar_number' => '987654321012',
            'bank_account_number' => '112233445566',
            'ifsc_code' => 'SBIN0001234',
            'bank_name' => 'State Bank of India',
            'pan_document' => $panDoc,
            'aadhar_document' => $aadharDoc,
            'bank_proof' => $chequeDoc,
            'reason' => 'Uploaded PAN, Aadhar, and cancelled bank cheque in Edit modal',
        ])->assertRedirect(route('admin.associates.index'));

        $fresh = $associate->fresh();
        $this->assertNotNull($fresh->pan_document_path);
        $this->assertNotNull($fresh->aadhar_document_path);
        $this->assertNotNull($fresh->bank_proof_path);

        Storage::disk('local')->assertExists($fresh->pan_document_path);
        Storage::disk('local')->assertExists($fresh->aadhar_document_path);
        Storage::disk('local')->assertExists($fresh->bank_proof_path);

        $this->actingAs($superAdmin)->get(route('documents.kyc', ['associate' => $fresh, 'type' => 'pan']))->assertOk();
        $this->actingAs($superAdmin)->get(route('documents.kyc', ['associate' => $fresh, 'type' => 'aadhar']))->assertOk();
        $this->actingAs($superAdmin)->get(route('documents.kyc', ['associate' => $fresh, 'type' => 'bank']))->assertOk();
    }
}
