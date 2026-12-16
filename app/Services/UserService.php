<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserService
{
    public function create(array $data): User
    {
        $user = User::create($data);

        return $user->fresh();
    }

    public function searchByNameOrUsername(string $keyword, int $limit): Collection
    {
        return User::where('username', 'like', "%{$keyword}%")
            ->orWhere('name', 'like', "%{$keyword}%")
            ->distinct('username')
            ->limit($limit)
            ->get();
    }
}
