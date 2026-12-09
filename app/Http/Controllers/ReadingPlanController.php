<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Enums\ReadingPlanStatus;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use App\Models\ReadingPlan;
use App\Models\Book;
use App\Http\Requests\ReadingPlanRequest;

class ReadingPlanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        ReadingPlan::where('user_id', Auth::id())->where('status', ReadingPlanStatus::InProgress)
            ->whereDate('target_date', '<', today())->update(['status' => ReadingPlanStatus::Overdue]);

        $currentStatus = $request->query('status');

        $query = ReadingPlan::with('book')
            ->where('user_id', Auth::id());

        if ($currentStatus && ReadingPlanStatus::tryFrom($currentStatus)) {
            $query->where('status', $currentStatus);
        }
        $readingPlans = $query->latest()->paginate(10)->withQueryString();
        return view('reading-plans.index', compact('readingPlans', 'currentStatus'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $books = Book::all();
        return view('reading-plans.create',compact('books'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ReadingPlanRequest $request): RedirectResponse
{
    $validated = $request->validated();
    $validated['user_id'] = Auth::id();
    $validated['status']  = ReadingPlanStatus::InProgress;

    ReadingPlan::create($validated);

    return redirect()
        ->route('reading-plans.index')
        ->with('success', '読書計画を作成しました。');
}

    /**
     * Display the specified resource.
     */


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $readingPlan =ReadingPlan::with('book')->findOrFail($id);
        return view('reading-plans.edit',compact('readingPlan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ReadingPlanRequest $request,ReadingPlan $readingPlan): RedirectResponse
    {
        $readingPlan->update($request->validated());

        return redirect()
            ->route('reading-plans.index')
            ->with('success', '読書計画を更新しました。');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ReadingPlan $readingPlan)
    {
        $readingPlan->delete();

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を削除しました。');
    }

    public function complete(ReadingPlan $plan)
    {
        $plan->update([
            'status' => ReadingPlanStatus::Completed,
            'completed_at' => now(),
        ]);

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を完了しました。');
    }
}
