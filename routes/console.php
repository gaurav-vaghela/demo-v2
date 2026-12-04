<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
Artisan::command('demo:token {email}', function () {
    if (! app()->environment('local')) { $this->error('Local development only.'); return 1; }
    $user = User::where('email', $this->argument('email'))->first();
    if (! $user) { $this->error('User not found. Run demo:seed first.'); return 1; }
    $this->line($user->createToken('local-demo')->plainTextToken);
    return 0;
});
Artisan::command('demo:seed', function () {
    if (! app()->environment('local')) { $this->error('Local development only.'); return 1; }
    $user = User::firstOrCreate(['email' => 'demo@example.test'], ['name' => 'Demo', 'password' => bin2hex(random_bytes(32))]);
    $user->products()->firstOrCreate(['name' => 'Laptop'], ['description' => 'Demo product', 'price' => '499.00']);
    $this->info('Demo records ready.');
    return 0;
});
