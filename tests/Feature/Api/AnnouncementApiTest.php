<?php

namespace Tests\Feature\Api;

class AnnouncementApiTest extends ApiTestCase
{
    public function test_visitors_see_published_club_wide_announcements(): void
    {
        $rider = $this->rider();
        $clubWide = $this->announcement(['title_en' => 'Club']);
        $this->announcement(['title_en' => 'Draft', 'is_published' => false]);
        $this->announcement(['title_en' => 'Group', 'group_id' => $this->group($rider)->id]);

        $this->api('GET', 'announcements')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $clubWide->id)
            ->assertJsonPath('data.0.event_at', null);
    }

    public function test_riders_also_see_their_groups_and_upcoming_events_come_first(): void
    {
        $rider = $this->rider('pending');
        $old = $this->announcement(['title_en' => 'Old news']);
        $later = $this->announcement(['title_en' => 'Later', 'event_at' => now()->addDays(10)]);
        $soon = $this->announcement(['title_en' => 'Soon', 'event_at' => now()->addDay(), 'group_id' => $this->group($rider)->id]);
        $this->announcement(['title_en' => 'Not my group', 'group_id' => $this->group($this->rider())->id]);

        $ids = collect($this->api('GET', 'announcements', [], $rider)->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([$soon->id, $later->id, $old->id], $ids);
    }
}
