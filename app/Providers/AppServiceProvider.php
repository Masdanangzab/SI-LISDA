<?php
namespace App\Providers;
use App\Models\User;
use App\Support\Scope;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
 public function register():void{}
 public function boot():void {
  $valid=fn(User $u)=>$u->active&&Scope::valid($u->role,$u->district_id===null?null:(int)$u->district_id,$u->village_id===null?null:(int)$u->village_id);
  Gate::define('use-silisda',$valid);
  Gate::define('manage-silisda',fn(User $u)=>$valid($u)&&$u->role==='admin');
  Gate::define('edit-silisda',fn(User $u)=>$valid($u)&&Scope::write($u->role));
  Gate::define('view-ipm',fn(User $u)=>$valid($u)&&Scope::county($u->role));
  Gate::define('edit-ipm',fn(User $u)=>$valid($u)&&in_array($u->role,['admin','kabupaten'],true));
  Gate::define('verify-ipm',fn(User $u)=>$valid($u)&&$u->role==='verifikator');
 }
}
