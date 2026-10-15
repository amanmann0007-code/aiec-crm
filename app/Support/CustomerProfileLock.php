<?php

namespace App\Support;

use App\Models\Customer;

class CustomerProfileLock
{
    public static function assertEditable(Customer $customer): void
    {
        if ($customer->certificate_issued_at || $customer->certificate()->exists()) {
            abort(423, 'This candidate profile is locked because a certificate has been issued.');
        }
    }
}
