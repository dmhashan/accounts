<?php

namespace Tests\Feature\Api;

use App\Models\FormTemplate;
use App\Models\MemberBodyMeasurement;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

class MemberOnboardingApiTest extends ApiRouteTestCase
{
    public function testTemplateCanBeMarkedToShowAfterMemberCreate(): void
    {
        $this->actingAsUser(['forms.manage']);

        $this->postJson('/api/forms/templates', [
            'title' => 'Membership agreement',
            'is_active' => true,
            'show_after_member_create' => true,
            'onboarding_order' => 1,
            'fields' => [['type' => 'signature', 'label' => 'Signature', 'required' => true]],
        ])->assertCreated()
            ->assertJsonPath('data.show_after_member_create', true)
            ->assertJsonPath('data.onboarding_order', 1);

        $this->getJson('/api/forms/templates')
            ->assertOk()
            ->assertJsonPath('data.0.show_after_member_create', true);
    }

    public function testOnboardingListsOnlyActiveMarkedTemplatesInOrder(): void
    {
        $this->actingAsUser(['members.view', 'members.create']);
        $member = $this->createMember(null, ['name' => 'Kasun Perera']);

        $this->createTemplate(['title' => 'Second', 'show_after_member_create' => true, 'onboarding_order' => 2]);
        $this->createTemplate(['title' => 'First', 'show_after_member_create' => true, 'onboarding_order' => 1]);
        $this->createTemplate(['title' => 'Unordered', 'show_after_member_create' => true]);
        $this->createTemplate(['title' => 'Inactive', 'show_after_member_create' => true, 'is_active' => false]);
        $this->createTemplate(['title' => 'Not marked']);

        $this->getJson('/api/members/' . $member->id . '/onboarding')
            ->assertOk()
            ->assertJsonPath('data.member.first_name', 'Kasun')
            ->assertJsonCount(3, 'data.forms')
            ->assertJsonPath('data.forms.0.title', 'First')
            ->assertJsonPath('data.forms.1.title', 'Second')
            ->assertJsonPath('data.forms.2.title', 'Unordered')
            ->assertJsonPath('data.forms.0.signed', false)
            ->assertJsonPath('data.pending_forms', 3);
    }

    public function testCreateOnlyStaffCanSaveMeasurementAndSignForms(): void
    {
        Queue::fake();
        Storage::fake(config('filesystems.media_disk', 'public'));
        $this->actingAsUser(['members.view', 'members.create']);
        $member = $this->createMember();
        $template = $this->createTemplate(['show_after_member_create' => true]);

        $this->postJson('/api/members/' . $member->id . '/onboarding/measurement', ['weight' => 72.5, 'height' => 175])
            ->assertCreated()
            ->assertJsonPath('data.weight', 72.5);

        // Saving again the same day updates the same row.
        $this->postJson('/api/members/' . $member->id . '/onboarding/measurement', ['weight' => 73, 'height' => 175])
            ->assertCreated();
        $this->assertSame(1, MemberBodyMeasurement::where('member_id', $member->id)->count());

        $this->postJson('/api/members/' . $member->id . '/onboarding/forms/' . $template->id . '/submit', [
            'responses' => ['health-question' => 'Yes'],
            'language' => 'en',
        ])->assertCreated();

        $this->getJson('/api/members/' . $member->id . '/onboarding')
            ->assertOk()
            ->assertJsonPath('data.forms.0.signed', true)
            ->assertJsonPath('data.pending_forms', 0)
            ->assertJsonPath('data.measurement.weight', 73);
    }

    public function testMeasurementNeedsBothWeightAndHeight(): void
    {
        $this->actingAsUser(['members.view', 'members.create']);
        $member = $this->createMember();

        $this->postJson('/api/members/' . $member->id . '/onboarding/measurement', ['weight' => 70])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['height']);
    }

    public function testCreateOnlyStaffCannotOnboardOlderMembers(): void
    {
        $this->actingAsUser(['members.view', 'members.create']);
        $member = $this->createMember();
        $member->forceFill(['created_at' => now()->subDays(2)])->save();

        $this->getJson('/api/members/' . $member->id . '/onboarding')->assertForbidden();
    }

    public function testEditStaffCanOnboardOlderMembers(): void
    {
        $this->actingAsUser(['members.view', 'members.edit']);
        $member = $this->createMember();
        $member->forceFill(['created_at' => now()->subDays(30)])->save();

        $this->getJson('/api/members/' . $member->id . '/onboarding')->assertOk();
    }

    public function testUnmarkedTemplateCannotBeSignedThroughOnboarding(): void
    {
        $this->actingAsUser(['members.view', 'members.create']);
        $member = $this->createMember();
        $template = $this->createTemplate();

        $this->postJson('/api/members/' . $member->id . '/onboarding/forms/' . $template->id . '/submit', [
            'responses' => ['health-question' => 'Yes'],
        ])->assertNotFound();
    }

    public function testMemberShowReportsPendingForms(): void
    {
        $this->actingAsUser(['members.view']);
        $member = $this->createMember();
        $this->createTemplate(['show_after_member_create' => true]);

        $this->getJson('/api/members/' . $member->id)
            ->assertOk()
            ->assertJsonPath('onboarding.pending_forms', 1);
    }

    private function createTemplate(array $attributes = []): FormTemplate
    {
        return FormTemplate::create(array_merge([
            'title' => 'Health Form',
            'fields' => [[
                'id' => 'health-question',
                'type' => 'radio',
                'label' => 'Are you healthy?',
                'required' => true,
                'options' => ['Yes', 'No'],
                'order' => 0,
            ]],
            'is_active' => true,
        ], $attributes));
    }
}
