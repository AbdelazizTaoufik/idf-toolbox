<?php

namespace App\Http\Controllers;

use App\Models\BookLoan;
use App\Models\User;
use App\Services\BookLoanPhotoStorage;
use App\Services\BookTitleOcrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class BookLoanController extends Controller
{
    public function __construct(
        private BookLoanPhotoStorage $photoStorage,
        private BookTitleOcrService $titleOcr,
    ) {
    }

    public function index()
    {
        $bookLoans = BookLoan::where('user_id', Auth::id())
            ->whereNull('returned_at')
            ->orderByDesc('loaned_at')
            ->get();

        return view('book-loans-index', compact('bookLoans'));
    }

    public function titleSuggestions(Request $request)
    {
        $search = trim((string) $request->input('q', ''));

        if ($search === '') {
            return response()->json([]);
        }

        $titles = BookLoan::where('title', 'like', '%' . $search . '%')
            ->orderBy('title')
            ->distinct()
            ->limit(8)
            ->pluck('title');

        return response()->json($titles);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'note' => 'nullable|string|max:1000',
            'photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
        ]);

        $message = 'Buch wurde erfolgreich als ausgeliehen vermerkt.';
        $lock = Cache::lock('book-loan-store:' . Auth::id(), 10);

        if (! $lock->get()) {
            // A previous submission from the same user is still being processed
            // (e.g. a double click) - treat this as a no-op instead of creating a duplicate loan.
            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => $message])
                : redirect()->route('book-loans.index')->with('success', $message);
        }

        try {
            $loan = BookLoan::create([
                'user_id' => Auth::id(),
                'title' => $validated['title'],
                'note' => $validated['note'] ?? null,
                'loan_photo_path' => $this->photoStorage->store($request->file('photo')),
                'loaned_at' => now(),
            ]);
        } finally {
            $lock->release();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'loan' => [
                    'id' => $loan->id,
                    'title' => $loan->title,
                    'note' => $loan->note,
                    'loaned_at' => $loan->loaned_at->format('d.m.Y H:i'),
                    'photo_url' => route('book-loans.photo', ['bookLoan' => $loan->id, 'type' => 'loan']),
                ],
                'card_html' => view('components.book-loan-card', ['loan' => $loan, 'index' => 0])->render(),
            ]);
        }

        return redirect()->route('book-loans.index')->with('success', $message);
    }

    public function recognizeTitle(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
        ]);

        return response()->json(['title' => $this->titleOcr->recognize($request->file('photo'))]);
    }

    public function returnBook(Request $request, BookLoan $bookLoan)
    {
        abort_if($bookLoan->user_id !== Auth::id(), 403);
        abort_if($bookLoan->isReturned(), 404);

        $validated = $request->validate([
            'return_photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
        ]);

        $message = 'Buch wurde erfolgreich zurückgegeben.';
        $lock = Cache::lock('book-loan-return:' . $bookLoan->id, 10);

        if (! $lock->get()) {
            // A previous submission for this loan is still being processed
            // (e.g. a double click) - treat this as a no-op instead of overwriting it again.
            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => $message, 'loan_id' => $bookLoan->id])
                : redirect()->route('book-loans.index')->with('success', $message);
        }

        try {
            $bookLoan->update([
                'return_photo_path' => $this->photoStorage->store($request->file('return_photo')),
                'returned_at' => now(),
            ]);
        } finally {
            $lock->release();
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'loan_id' => $bookLoan->id]);
        }

        return redirect()->route('book-loans.index')->with('success', $message);
    }

    public function photo(BookLoan $bookLoan, string $type)
    {
        abort_if($bookLoan->user_id !== Auth::id(), 403);
        abort_unless(in_array($type, ['loan', 'return'], true), 404);

        $path = $type === 'loan' ? $bookLoan->loan_photo_path : $bookLoan->return_photo_path;

        abort_if(!$path || !Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function adminIndex(Request $request)
    {
        $query = BookLoan::with('user')->whereNull('returned_at');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $openLoans = $query->orderBy('loaned_at')->get();

        $userGroups = $openLoans->groupBy('user_id')
            ->map(fn ($loans) => [
                'user' => $loans->first()->user,
                'loans' => $loans,
            ])
            ->sortBy(fn ($group) => $group['loans']->min('loaned_at'))
            ->values();

        $users = User::orderBy('name')->get();

        return view('admin.book-loans', compact('userGroups', 'users'));
    }

    public function adminHistory(Request $request)
    {
        $query = BookLoan::with('user')->whereNotNull('returned_at');

        if ($request->filled('user')) {
            $search = $request->input('user');
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('loaned_from')) {
            $query->whereDate('loaned_at', '>=', $request->input('loaned_from'));
        }

        if ($request->filled('loaned_to')) {
            $query->whereDate('loaned_at', '<=', $request->input('loaned_to'));
        }

        if ($request->filled('returned_from')) {
            $query->whereDate('returned_at', '>=', $request->input('returned_from'));
        }

        if ($request->filled('returned_to')) {
            $query->whereDate('returned_at', '<=', $request->input('returned_to'));
        }

        $bookLoans = $query->orderByDesc('returned_at')->paginate(10)->withQueryString();
        $users = User::orderBy('name')->get();

        return view('admin.book-loans-history', compact('bookLoans', 'users'));
    }

    public function adminPhoto(BookLoan $bookLoan, string $type)
    {
        abort_unless(in_array($type, ['loan', 'return'], true), 404);

        $path = $type === 'loan' ? $bookLoan->loan_photo_path : $bookLoan->return_photo_path;

        abort_if(!$path || !Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
