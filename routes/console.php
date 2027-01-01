<?php
use Illuminate\Support\Facades\Schedule;
if(config('silisda_v3.automation_enabled'))Schedule::command('silisda:refresh-alerts')->dailyAt('07:00')->timezone('Asia/Makassar')->withoutOverlapping(30);
