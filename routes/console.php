<?php

use App\Actions\ExpireOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('gelang:super-admin {email}', function (string $email) {
    $user = User::where('email', strtolower($email))->first();

    if (! $user) {
        $this->error('Akun tidak ditemukan. Daftar dulu lewat /register.');

        return 1;
    }

    $user->forceFill(['is_super_admin' => true])->save();
    $this->info("{$user->email} sekarang super admin.");
})->purpose('Jadikan sebuah akun super admin');

Schedule::call(function (ExpireOrder $expire) {
    Order::where('status', OrderStatus::Pending)->where('expires_at', '<=', now())
        ->eachById(fn (Order $order) => $expire->handle($order));
})->everyMinute()->name('expire-orders')->withoutOverlapping();
