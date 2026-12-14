<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
     * 入力された読書計画を新規登録し、一覧画面へリダイレクトする
     *
     * @param  ReadingPlanRequest  $request バリデーション済みの読書計画登録リクエスト
     * @return RedirectResponse 登録完了メッセージ付きの読書計画一覧画面へのリダイレクトレスポンス
     */
    public function store(ReadingPlanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['user_id'] = Auth::id();
        $validated['status']  = ReadingPlanStatus::InProgress;

        ReadingPlan::create($validated);

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を作成しました。');
    }
    /**
     * 指定された読書計画の編集画面を表示する
     *
     * @param  int $id 読書計画ID
     * @return View 読書計画と書籍情報を含む編集ビュー
     */
    public function edit(string $id): View
    {
        $readingPlan =ReadingPlan::with('book')->findOrFail($id);
        Gate::authorize('update', $readingPlan);

        return view('reading-plans.edit',compact('readingPlan'));
    }

    /**
     * 指定された読書計画を更新し、一覧画面へリダイレクトする
     *
     * @param  ReadingPlanRequest $request  バリデーション済みの読書計画更新リクエスト
     * @param  ReadingPlan $readingPlan 更新対象の読書計画モデル
     * @return RedirectResponse 更新完了メッセージ付きの読書計画一覧画面へのリダイレクトレスポンス
     */
    public function update(ReadingPlanRequest $request,ReadingPlan $readingPlan): RedirectResponse
    {
        Gate::authorize('update', $readingPlan);

        $readingPlan->update($request->validated());

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を更新しました。');
    }

    /**
     * 読書計画を削除し、一覧画面へリダイレクトする
     *
     * @param  ReadingPlan $readingPlan 読書計画モデル
     * @return RedirectResponse 削除完了メッセージ付きの読書計画一覧画面へのリダイレクトレスポンス
     */
    public function destroy(ReadingPlan $readingPlan): RedirectResponse
    {
        Gate::authorize('update', $readingPlan);

        $readingPlan->delete();

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を削除しました。');
    }

    public function complete(ReadingPlan $plan): RedirectResponse
    {
        Gate::authorize('update', $plan);
        
        $plan->update([
            'status' => ReadingPlanStatus::Completed,
            'completed_at' => now(),
        ]);

        return redirect()->route('reading-plans.index')
            ->with('success', '読書計画を完了しました。');
    }
}
