<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
class SilisdaAdmin extends Command {
 protected $signature='silisda:admin'; protected $description='Buat akun admin awal secara interaktif';
 public function handle():int {
  if(User::where('role','admin')->exists()){$this->error('Admin sudah ada; gunakan prosedur administrasi akun.');return 1;}
  $name=$this->ask('Nama administrator');$email=$this->ask('Email administrator');$password=$this->secret('Password minimal 14 karakter');$confirmation=$this->secret('Ulangi password');
  $v=Validator::make(compact('name','email','password')+['password_confirmation'=>$confirmation],['name'=>'required|string|max:150','email'=>'required|email|max:191|unique:users,email','password'=>'required|string|min:14|max:72|confirmed']);
  if($v->fails()){$this->error($v->errors()->first());return 1;}
  User::create(['name'=>$name,'email'=>strtolower($email),'password'=>$password,'role'=>'admin','active'=>true]);$this->info('Admin dibuat.');return 0;
 }
}
