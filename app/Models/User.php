<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class User extends Authenticatable {
 use \Laravel\Sanctum\HasApiTokens, HasFactory, Notifiable;
 /** member_id dan kolom keamanan sengaja tidak dapat diisi massal. */
 protected $fillable=['name','email','password','role','active','district_id','village_id'];
 protected $hidden=['password','remember_token','totp_secret'];
 protected function casts(): array {return ['email_verified_at'=>'datetime','password'=>'hashed','active'=>'boolean','must_change_password'=>'boolean','totp_enabled_at'=>'datetime','last_login_at'=>'datetime'];}
}
