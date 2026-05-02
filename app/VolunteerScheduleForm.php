<?php

namespace App;

use App\Models\Campaign;
use App\Models\VolunteerSchedule;
use Livewire\Component;
use Carbon\Carbon;

class VolunteerScheduleForm extends Component
{
    public Campaign $campaign;
    public string $selectedDate = '';
    public int $hours = 1;
    public string $description = '';
    public array $bookedDates = [];
    public bool $showConflict = false;
    public string $conflictMessage = '';

    public function mount(Campaign $campaign)
    {
        $this->campaign = $campaign;
        $this->selectedDate = now()->addDay()->format('Y-m-d');
        $this->loadBookedDates();
    }

    public function loadBookedDates()
    {
        $this->bookedDates = VolunteerSchedule::where('campaign_id', $this->campaign->id)
            ->where('date', '>=', now()->toDateString())
            ->pluck('date')
            ->map(fn($date) => Carbon::parse($date)->format('Y-m-d'))
            ->toArray();
    }

    public function updatedSelectedDate($value)
    {
        $this->selectedDate = $value;
        $this->showConflict = false;
    }

    public function checkForConflict()
    {
        $selectedDateCarbon = Carbon::parse($this->selectedDate);

        if ($selectedDateCarbon->isPast()) {
            $this->showConflict = true;
            $this->conflictMessage = 'Cannot schedule for past dates';
            return;
        }

        $conflictingSchedules = VolunteerSchedule::where('campaign_id', $this->campaign->id)
            ->where('date', $this->selectedDate)
            ->where('user_id', auth()->id())
            ->exists();

        if ($conflictingSchedules) {
            $this->showConflict = true;
            $this->conflictMessage = 'You already have a schedule on this date';
        } else {
            $this->showConflict = false;
        }
    }

    public function submit()
    {
        $this->checkForConflict();

        if ($this->showConflict) {
            return;
        }

        $volunteer = \App\Models\Volunteer::firstOrCreate(
            [
                'user_id' => auth()->id(),
                'campaign_id' => $this->campaign->id,
            ],
            [
                'skills' => '',
                'availability' => '',
            ]
        );

        VolunteerSchedule::create([
            'volunteer_id' => $volunteer->id,
            'campaign_id' => $this->campaign->id,
            'user_id' => auth()->id(),
            'date' => $this->selectedDate,
            'hours' => $this->hours,
            'description' => $this->description,
            'status' => 'scheduled',
        ]);

        session()->flash('success', 'Schedule created successfully!');
        $this->reset();
        $this->loadBookedDates();
    }

    public function render()
    {
        return view('livewire.volunteer-schedule-form');
    }
}
