<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('legal2u:send-obligation-reminders')->dailyAt('08:00')->timezone('Asia/Kuala_Lumpur');

Schedule::command('legal2u:archive-contract-report')
    ->yearlyOn(12, 31, '23:59')
    ->timezone('Asia/Kuala_Lumpur')
    ->withoutOverlapping();

Schedule::command('legal2u:archive-advisory-report')
    ->yearlyOn(12, 31, '23:59')
    ->timezone('Asia/Kuala_Lumpur')
    ->withoutOverlapping();

Schedule::command('legal2u:archive-dispute-report')
    ->yearlyOn(12, 31, '23:59')
    ->timezone('Asia/Kuala_Lumpur')
    ->withoutOverlapping();
