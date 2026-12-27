<?php

namespace App\Support;

use App\Models\ServiceAccount;
use App\Models\User;

final readonly class ApiPrincipal
{
    /**
     * @param  list<string>  $scopes
     */
    public function __construct(
        public User|ServiceAccount $account,
        public array $scopes = [],
    ) {}

    public function isUser(): bool
    {
        return $this->account instanceof User;
    }

    public function role(): string
    {
        return $this->account instanceof User
            ? $this->account->role
            : $this->account->kind;
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes, true);
    }
}
