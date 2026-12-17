<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Default per-tenant accounts that invoices and payments post to
 * (contracts/finance.md does not accept explicit account ids).
 */
enum SystemAccount: string
{
    case Cash = 'Cash';
    case AccountsReceivable = 'Accounts Receivable';
    case AccountsPayable = 'Accounts Payable';
    case SalesRevenue = 'Sales Revenue';
    case OperatingExpense = 'Operating Expense';

    public function type(): AccountType
    {
        return match ($this) {
            self::Cash, self::AccountsReceivable => AccountType::Asset,
            self::AccountsPayable => AccountType::Liability,
            self::SalesRevenue => AccountType::Revenue,
            self::OperatingExpense => AccountType::Expense,
        };
    }
}
