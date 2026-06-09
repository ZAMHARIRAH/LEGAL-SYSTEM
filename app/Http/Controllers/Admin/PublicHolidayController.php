<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PublicHoliday;
use Illuminate\Http\Request;

class PublicHolidayController extends Controller
{
    public function index(Request $request)
    {
        $year = $request->integer('year') ?: now()->year;

        $holidays = PublicHoliday::query()
            ->whereYear('holiday_date', $year)
            ->orderBy('holiday_date')
            ->paginate(15)
            ->withQueryString();

        $years = PublicHoliday::query()
            ->selectRaw('YEAR(holiday_date) as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->filter()
            ->values();

        if (!$years->contains($year)) {
            $years->prepend($year);
        }

        return view('admin.settings.public-holidays.index', compact('holidays', 'year', 'years'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:public_holidays,holiday_date'],
            'name' => ['required', 'string', 'max:160'],
            'remark' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['created_by'] = auth()->id();
        PublicHoliday::create($data);

        return back()->with('success', 'Public holiday added. SLA calculation will skip this date.');
    }

    public function update(Request $request, PublicHoliday $publicHoliday)
    {
        $data = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:public_holidays,holiday_date,'.$publicHoliday->id],
            'name' => ['required', 'string', 'max:160'],
            'remark' => ['nullable', 'string', 'max:1000'],
        ]);

        $publicHoliday->update($data);

        return back()->with('success', 'Public holiday updated.');
    }

    public function destroy(PublicHoliday $publicHoliday)
    {
        $publicHoliday->delete();

        return back()->with('success', 'Public holiday deleted. SLA calculation will no longer skip this date.');
    }
}
