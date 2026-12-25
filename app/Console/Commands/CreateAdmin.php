<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
class CreateAdmin extends Command {
 protected $signature='app:create-admin {email} {name}'; protected $description='Create or promote the initial administrator account';
 public function handle(): int { $email=strtolower($this->argument('email')); $password=$this->secret('Administrator password (min 4 chars)'); if(mb_strlen((string)$password)<4){$this->error('Password must contain at least 4 characters.');return self::FAILURE;} $user=User::firstOrNew(['email'=>$email]);$user->name=$this->argument('name');$user->password=Hash::make($password);$user->is_admin=true;$user->is_blocked=false;$user->save();$this->info('Administrator account created.');return self::SUCCESS; }
}
