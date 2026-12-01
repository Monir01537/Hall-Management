<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use App\Models\Meal;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MealController extends Controller
{
    public const TYPES = ['breakfast', 'lunch', 'dinner'];

    /** Weekly menu of one hall: 7 days x 3 meals, with booked / served counts. */
    public function index(Request $request): View
    {
        $request->validate(['hall' => ['nullable', 'integer'], 'from' => ['nullable', 'date']]);

        $halls = Hall::orderBy('name')->get(['id', 'name']);
        $hall = $halls->firstWhere('id', $request->integer('hall')) ?? $halls->first();
        $from = Carbon::parse($request->input('from', today()))->startOfDay();
        $to = $from->copy()->addDays(6);

        $meals = collect();
        if ($hall) {
            // This hall's meals for the 7 days, with token counts from the view v_meal_headcount (04_views.sql)
            $meals = collect(DB::select('
                SELECT meal_id, meal_date, meal_type, menu, price, booked, served
                  FROM v_meal_headcount
                 WHERE hall_id = ?
                   AND meal_date BETWEEN ? AND ?
            ', [$hall->id, $from->toDateString(), $to->toDateString()]))
                ->keyBy(fn ($m) => $m->meal_date.'|'.$m->meal_type);   // grid lookup: "2026-12-02|lunch"
        }

        return view('admin.meals.index', compact('halls', 'hall', 'from', 'to', 'meals'));
    }

    /** Publish up to three meals (breakfast / lunch / dinner) for one hall and day. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hall_id' => ['required', 'integer', 'exists:halls,id'],
            'meal_date' => ['required', 'date', 'after:today'],
            'meals' => ['required', 'array:'.implode(',', self::TYPES)],
            'meals.*.menu' => ['nullable', 'string', 'max:255'],
            'meals.*.price' => ['nullable', 'required_with:meals.*.menu', 'numeric', 'min:1', 'max:9999'],
        ], ['meal_date.after' => 'Meals can be published from tomorrow onwards.']);

        $rows = collect($data['meals'])->filter(fn ($m) => filled($m['menu'] ?? null));
        if ($rows->isEmpty()) {
            return back()->withInput()->withErrors(['general' => 'Enter the menu for at least one meal.']);
        }

        // Booking closes at 22:00 the day before the meal.
        // shortcut: one fixed cutoff rule for every meal; add a per-meal field if a hall needs other times
        $cutoff = Carbon::parse($data['meal_date'])->subDay()->setTime(22, 0);
        if ($cutoff->isPast()) {
            return back()->withInput()->withErrors(['general' => 'Booking for that day has already closed (22:00 the day before). Choose a later date.']);
        }

        try {
            // all meals of the day are published together, or none (e.g. if one already exists)
            DB::transaction(function () use ($rows, $data, $cutoff) {
                foreach ($rows as $type => $meal) {
                    Meal::create([
                        'hall_id' => $data['hall_id'],
                        'meal_date' => $data['meal_date'],
                        'meal_type' => $type,
                        'menu' => $meal['menu'],
                        'price' => $meal['price'],
                        'cutoff_at' => $cutoff,
                    ]);
                }
            });
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['general' => $this->dbMessage($e)]);
        }

        return redirect()->route('admin.meals.index', ['hall' => $data['hall_id'], 'from' => $data['meal_date']])
            ->with('status', $rows->count().' meal(s) published for '.Carbon::parse($data['meal_date'])->format('d M Y').'.');
    }

    public function destroy(Meal $meal): RedirectResponse
    {
        try {
            $meal->delete();   // fk_tokens_meal (RESTRICT) blocks this once a token exists
        } catch (QueryException $e) {
            return back()->withErrors(['general' => $this->dbMessage($e)]);
        }

        return back()->with('status', ucfirst($meal->meal_type).' on '.$meal->meal_date->format('d M Y').' removed.');
    }
}
