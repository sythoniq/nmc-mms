<?php

Route::middleware('auth.jwt')->group(function() {
	require __DIR__.'/machinery.php';	
	require __DIR__.'/maintenance.php';
});

require __DIR__.'/user.php';
