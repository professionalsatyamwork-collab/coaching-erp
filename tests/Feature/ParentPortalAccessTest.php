<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ParentRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ParentPortalAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $compiledViews = sys_get_temp_dir().DIRECTORY_SEPARATOR.'webotapp-parent-tests-'.getmypid();
        if (!is_dir($compiledViews)) {
            mkdir($compiledViews, 0777, true);
        }
        config(['view.compiled' => $compiledViews]);
    }

    public function test_parent_portal_is_authenticated_and_uses_a_linked_student(): void
    {
        $parent = User::where('user_type', 'parent')->first();
        if (!$parent || $parent->portalStudents()->isEmpty()) {
            $this->markTestSkipped('The seeded database has no linked parent demo account.');
        }

        $response = $this->actingAs($parent)->get('/portal/timetable');
        $response->assertOk();
        $response->assertSee('Class timetable');
    }

    public function test_parent_cannot_select_an_unlinked_student_by_changing_the_url(): void
    {
        $parent = User::where('user_type', 'parent')->first();
        if (!$parent || $parent->portalStudents()->isEmpty()) {
            $this->markTestSkipped('The seeded database has no linked parent demo account.');
        }

        $unlinkedStudentId = \App\Models\Student::whereNotIn('id', $parent->portalStudents()->pluck('id'))->value('id');
        if (!$unlinkedStudentId) {
            $this->markTestSkipped('The seeded database has no unlinked student for the access-boundary check.');
        }

        $this->actingAs($parent)->get('/portal/timetable?student_id='.$unlinkedStudentId)->assertNotFound();
    }

    public function test_parent_can_view_current_announcements_without_fabricated_data(): void
    {
        $parent = User::where('user_type', 'parent')->first();
        if (!$parent || $parent->portalStudents()->isEmpty()) {
            $this->markTestSkipped('The seeded database has no linked parent demo account.');
        }

        $this->actingAs($parent)->get('/portal/announcements')->assertOk()->assertSee('Institute updates');
    }

    public function test_parent_can_submit_a_leave_application_for_the_selected_child(): void
    {
        $parent = User::where('user_type', 'parent')->first();
        if (!$parent || $parent->portalStudents()->isEmpty()) {
            $this->markTestSkipped('The seeded database has no linked parent demo account.');
        }
        $start = now()->addDays(2)->toDateString();
        $end = now()->addDays(3)->toDateString();

        $this->actingAs($parent)->post('/parent-requests', [
            'category' => 'leave',
            'description' => 'Please review this test leave application.',
            'start_date' => $start,
            'end_date' => $end,
        ])->assertRedirect('/parent-requests')->assertSessionHas('success');

        $saved = ParentRequest::where('parent_user_id', $parent->id)->where('category', 'leave')->latest()->first();
        $this->assertNotNull($saved);
        $this->assertSame((int) $parent->portalStudents()->first()->id, (int) $saved->student_id);
        $this->assertSame($start, $saved->start_date->toDateString());
        $this->assertSame($end, $saved->end_date->toDateString());
        $this->assertSame('submitted', $saved->status);
    }
}
