<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('legal2u:send-obligation-reminders')->dailyAt('08:00')->timezone('Asia/Kuala_Lumpur');
