<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canManage();
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->canManage() && $invoice->isDraft();
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() && $invoice->isDraft();
    }

    public function issue(User $user, Invoice $invoice): bool
    {
        return $user->canManage() && $invoice->isDraft();
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $user->isAdmin() && $invoice->isIssued();
    }
}
