<?php

namespace App\Http\Controllers;

use App\Models\Revenue;
use App\Models\User;
use App\Models\UserPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminController extends Controller
{
    private const USERS_PER_PAGE = 50;

    public function __invoke(Request $request)
    {
        $search = $request->query('search');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';

        return Inertia::render('Admin/Users', [
            'users' => fn () => $this->users($search),
            'search' => $search,
            'stats' => fn () => [
                'totalUsers' => User::count(),
                'newThisWeek' => User::where('created_at', '>=', now()->subWeek())->count(),
                'totalPages' => UserPage::count(),
                'totalRevenue' => (float) Revenue::sum('amount'),
            ],
        ]);
    }

    /**
     * Card 7618: one page of users, and only the fields the table shows.
     *
     * @return array<string, mixed>
     */
    private function users(string $search): array
    {
        $users = User::query()
            ->when($search !== '', fn (Builder $query) => $this->matching($query, $search))
            ->with('userPage:id,user_id,slug,title')
            ->withCount('projects')
            ->withSum('revenues', 'amount')
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::USERS_PER_PAGE)
            ->withQueryString();

        return [
            'data' => $users->getCollection()->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'google' => $user->google_id !== null,
                'page' => $user->userPage ? [
                    'slug' => $user->userPage->slug,
                    'title' => $user->userPage->title,
                ] : null,
                'projectsCount' => $user->projects_count,
                'totalRevenue' => (float) ($user->revenues_sum_amount ?? 0),
                'createdAt' => $user->created_at,
            ]),
            'total' => $users->total(),
            'currentPage' => $users->currentPage(),
            'lastPage' => $users->lastPage(),
            'previousUrl' => $users->previousPageUrl(),
            'nextUrl' => $users->nextPageUrl(),
        ];
    }

    /**
     * The name, email address, or page address or title contains the text.
     */
    private function matching(Builder $query, string $search): void
    {
        // "%" and "_" are ordinary characters here. SQLite has no escape character by itself.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $query->where(fn (Builder $query) => $query
            ->whereRaw("users.name LIKE ? ESCAPE '!'", [$like])
            ->orWhereRaw("users.email LIKE ? ESCAPE '!'", [$like])
            ->orWhereHas('userPage', fn (Builder $page) => $page
                ->where(fn (Builder $page) => $page
                    ->whereRaw("user_pages.slug LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("user_pages.title LIKE ? ESCAPE '!'", [$like]))));
    }
}
