<?php
namespace Tests\Feature;
use Tests\TestCase;
class ExampleTest extends TestCase {
 public function test_guest_redirected_to_login():void{$this->get('/laporan')->assertRedirect(route('login'));}
}
